// Package gpugateway bridges one authenticated customer session to one pinned container.
// There is deliberately no public listener, network configuration or default credential.
package gpugateway

import (
	"context"
	"errors"
	"io"
	"net"
	"net/netip"
	"regexp"
	"time"

	"golang.org/x/crypto/ssh"
)

var (
	denied      = errors.New("GPU session unavailable")
	serviceName = regexp.MustCompile("^gpu-[1-9][0-9]{0,17}$")
	digest      = regexp.MustCompile("^SHA256:[A-Za-z0-9+/]{43}$")
)

// A trusted resolver must check ownership, key binding, payment, ready state
// and current allocation. Customer input never supplies a network address.
type Grant struct {
	Service, CustomerKey, Instance, HostKey string
	ID                                      string
	Address                                 netip.AddrPort
	Until                                   time.Time
}

type Resolve func(ctx context.Context, service, keyFingerprint string) (Grant, error)

type Broker struct {
	Host, Provider ssh.Signer
	Resolve        Resolve
	Dial           func(context.Context, netip.AddrPort) (net.Conn, error)
}

func (b Broker) check(ctx context.Context, user, key string) (Grant, error) {
	bounded, cancel := context.WithTimeout(ctx, 5*time.Second)
	defer cancel()
	g, err := b.Resolve(bounded, user, key)
	ip := g.Address.Addr()
	now := time.Now()
	if err != nil || bounded.Err() != nil || !serviceName.MatchString(user) || g.Service != user ||
		!digest.MatchString(key) || g.CustomerKey != key || g.Instance == "" || !digest.MatchString(g.HostKey) ||
		!publicNode(ip) || g.Address.Port() == 0 ||
		!g.Until.After(now) || g.Until.After(now.Add(time.Minute)) {
		return Grant{}, denied
	}
	return g, nil
}

// Enforce a second address check independently of the control plane. The
// production dialer must additionally exclude the operator's own public ranges.
func publicNode(ip netip.Addr) bool {
	if !ip.Is4() || !ip.IsGlobalUnicast() || ip.IsPrivate() {
		return false
	}
	for _, reserved := range []string{
		"0.0.0.0/8", "100.64.0.0/10", "192.0.0.0/24", "192.0.2.0/24", "192.88.99.0/24",
		"198.18.0.0/15", "198.51.100.0/24", "203.0.113.0/24", "240.0.0.0/4",
	} {
		if netip.MustParsePrefix(reserved).Contains(ip) {
			return false
		}
	}
	return true
}

func (g Grant) same(other Grant) bool {
	return g.ID == other.ID && g.Instance == other.Instance && g.Address == other.Address && g.HostKey == other.HostKey &&
		g.Service == other.Service && g.CustomerKey == other.CustomerKey
}

// ServeConn accepts a single connection from a rate-limited listener. Only a
// proof of the customer's private key can cause a resolver lookup or upstream dial.
func (b Broker) ServeConn(ctx context.Context, conn net.Conn) error {
	defer conn.Close()
	if b.Host == nil || b.Provider == nil || b.Resolve == nil || b.Dial == nil ||
		ssh.FingerprintSHA256(b.Host.PublicKey()) == ssh.FingerprintSHA256(b.Provider.PublicKey()) {
		return denied
	}
	stop := context.AfterFunc(ctx, func() { conn.Close() })
	defer stop()
	var grant Grant
	cfg := &ssh.ServerConfig{
		MaxAuthTries: 3,
		PublicKeyCallback: func(c ssh.ConnMetadata, k ssh.PublicKey) (*ssh.Permissions, error) {
			if !serviceName.MatchString(c.User()) || k.Type() != ssh.KeyAlgoED25519 {
				return nil, denied
			}
			return nil, nil
		},
		VerifiedPublicKeyCallback: func(c ssh.ConnMetadata, k ssh.PublicKey, _ *ssh.Permissions, _ string) (*ssh.Permissions, error) {
			g, err := b.check(ctx, c.User(), ssh.FingerprintSHA256(k))
			if err != nil {
				return nil, denied
			}
			grant = g
			return &ssh.Permissions{}, nil
		},
	}
	cfg.AddHostKey(b.Host)
	if conn.SetDeadline(time.Now().Add(15*time.Second)) != nil {
		return denied
	}
	customer, channels, globals, err := ssh.NewServerConn(conn, cfg)
	if err != nil {
		return denied
	}
	defer customer.Close()
	go ssh.DiscardRequests(globals)
	if !grant.Until.After(time.Now()) || conn.SetDeadline(grant.Until) != nil {
		return denied
	}
	// Never open a provider connection for TCP forwarding, agent, X11 or global requests.
	for ch := range channels {
		if ch.ChannelType() != "session" || len(ch.ExtraData()) != 0 {
			ch.Reject(ssh.Prohibited, "Only a session is supported")
			continue
		}
		go func() {
			for c := range channels {
				c.Reject(ssh.Prohibited, "One session per connection")
			}
		}()
		live, err := b.check(ctx, grant.Service, grant.CustomerKey)
		if err != nil || !grant.same(live) || !grant.Until.After(time.Now()) {
			return denied
		}
		return b.proxy(ctx, conn, ch, live)
	}
	return denied
}

func (b Broker) proxy(ctx context.Context, down net.Conn, request ssh.NewChannel, grant Grant) error {
	dialCtx, cancel := context.WithTimeout(ctx, 6*time.Second)
	raw, err := b.Dial(dialCtx, grant.Address)
	cancel()
	if err != nil {
		return denied
	}
	defer raw.Close()
	stop := context.AfterFunc(ctx, func() { raw.Close() })
	defer stop()
	if raw.SetDeadline(minTime(grant.Until, time.Now().Add(10*time.Second))) != nil {
		return denied
	}
	// Authentication is attempted only after the actual remote host key is verified.
	upstream, channels, requests, err := ssh.NewClientConn(raw, grant.Address.String(), &ssh.ClientConfig{
		User: "root", Auth: []ssh.AuthMethod{ssh.PublicKeys(b.Provider)},
		HostKeyAlgorithms: []string{ssh.KeyAlgoED25519},
		HostKeyCallback: func(_ string, _ net.Addr, key ssh.PublicKey) error {
			if ssh.FingerprintSHA256(key) != grant.HostKey {
				return denied
			}
			return nil
		},
	})
	if err != nil {
		return denied
	}
	defer upstream.Close()
	go ssh.DiscardRequests(requests)
	go func() {
		for c := range channels {
			c.Reject(ssh.Prohibited, "No reverse channels")
		}
	}()
	remote, replies, err := upstream.OpenChannel("session", nil)
	if err != nil {
		return denied
	}
	defer remote.Close()
	if !grant.Until.After(time.Now()) || raw.SetDeadline(grant.Until) != nil || down.SetDeadline(grant.Until) != nil {
		return denied
	}
	local, commands, err := request.Accept()
	if err != nil {
		return denied
	}
	defer local.Close()
	child, done := context.WithCancel(ctx)
	defer done()
	go b.watch(child, grant, raw, down)
	go func() { io.Copy(remote, local); remote.CloseWrite() }()
	go func() { io.Copy(local.Stderr(), remote.Stderr()) }()
	go forwardRequests(commands, remote)
	exit := make(chan struct{})
	go func() {
		defer close(exit)
		for r := range replies {
			if r.Type == "exit-status" || r.Type == "exit-signal" {
				local.SendRequest(r.Type, false, r.Payload)
			}
			if r.WantReply {
				r.Reply(false, nil)
			}
		}
	}()
	_, err = io.Copy(local, remote)
	local.CloseWrite()
	select {
	case <-exit:
	case <-ctx.Done():
	case <-time.After(2 * time.Second):
	}
	return err
}

func minTime(a, b time.Time) time.Time {
	if a.Before(b) {
		return a
	}
	return b
}

func (b Broker) watch(ctx context.Context, g Grant, up, down net.Conn) {
	ticker := time.NewTicker(10 * time.Second)
	defer ticker.Stop()
	for {
		select {
		case <-ctx.Done():
			return
		case <-ticker.C:
			next, err := b.check(ctx, g.Service, g.CustomerKey)
			if err != nil || !g.same(next) || !time.Now().Before(g.Until) ||
				up.SetDeadline(next.Until) != nil || down.SetDeadline(next.Until) != nil {
				up.Close()
				down.Close()
				return
			}
			g = next
		}
	}
}

func forwardRequests(in <-chan *ssh.Request, out ssh.Channel) {
	started := false
	for r := range in {
		ok := false
		allowed := r.Type == "window-change" || (!started && r.Type == "pty-req")
		start := !started && r.Type == "shell" && len(r.Payload) == 0
		if !started && r.Type == "subsystem" {
			var s struct{ Name string }
			start = ssh.Unmarshal(r.Payload, &s) == nil && s.Name == "sftp"
		}
		if allowed || start {
			accepted, err := out.SendRequest(r.Type, r.WantReply, r.Payload)
			ok = err == nil && (accepted || !r.WantReply)
			if ok && start {
				started = true
			}
		}
		if r.WantReply {
			r.Reply(ok, nil)
		}
	}
}
