package gpugateway

import (
	"bytes"
	"context"
	"crypto/ed25519"
	"crypto/rand"
	"encoding/pem"
	"io"
	"net"
	"net/netip"
	"os"
	"os/exec"
	"path/filepath"
	"strconv"
	"strings"
	"testing"
	"time"

	"golang.org/x/crypto/ssh"
)

// A real client and SFTP subsystem, two local SSH handshakes and a disposable
// multi-packet file. No host identities or user config are involved.
func TestLocalSFTPTransfer(t *testing.T) {
	const subsystem = "/usr/lib/openssh/sftp-server"
	if _, err := os.Stat(subsystem); err != nil {
		t.Skip("local openssh-sftp-server unavailable")
	}
	if _, err := exec.LookPath("sftp"); err != nil {
		t.Skip("local OpenSSH client unavailable")
	}
	client, storage := t.TempDir(), t.TempDir()
	data := make([]byte, 137913)
	if _, err := rand.Read(data); err != nil {
		t.Fatal(err)
	}
	write := func(name string, body []byte) {
		if err := os.WriteFile(filepath.Join(client, name), body, 0600); err != nil {
			t.Fatal(err)
		}
	}
	write("input.bin", data)
	pub, raw, _ := ed25519.GenerateKey(rand.Reader)
	tenant, _ := ssh.NewPublicKey(pub)
	userKey, _ := ssh.MarshalPrivateKey(raw, "one-use fixture")
	write("id", pem.EncodeToMemory(userKey))
	operator, host, node := key(t), key(t), key(t)
	server, err := net.Listen("tcp4", "127.0.0.1:0")
	if err != nil {
		t.Fatal(err)
	}
	defer server.Close()
	port := strconv.Itoa(server.Addr().(*net.TCPAddr).Port)
	write("known", []byte("[127.0.0.1]:"+port+" "+string(ssh.MarshalAuthorizedKey(host.PublicKey()))))
	ctx, cancel := context.WithTimeout(context.Background(), 12*time.Second)
	defer cancel()
	up, peer := pair(t)
	go func() {
		defer peer.Close()
		cfg := &ssh.ServerConfig{PublicKeyCallback: func(m ssh.ConnMetadata, k ssh.PublicKey) (*ssh.Permissions, error) {
			if m.User() == "root" && bytes.Equal(k.Marshal(), operator.PublicKey().Marshal()) {
				return nil, nil
			}
			return nil, denied
		}}
		cfg.AddHostKey(node)
		conn, channels, globals, err := ssh.NewServerConn(peer, cfg)
		if err != nil {
			return
		}
		defer conn.Close()
		go ssh.DiscardRequests(globals)
		ch, ok := <-channels
		if !ok || ch.ChannelType() != "session" {
			return
		}
		session, reqs, err := ch.Accept()
		if err != nil {
			return
		}
		defer session.Close()
		for req := range reqs {
			var system struct{ Name string }
			if req.Type != "subsystem" || ssh.Unmarshal(req.Payload, &system) != nil || system.Name != "sftp" {
				req.Reply(false, nil)
				continue
			}
			req.Reply(true, nil)
			cmd := exec.CommandContext(ctx, subsystem)
			cmd.Dir, cmd.Stdin, cmd.Stdout, cmd.Stderr = storage, session, session, io.Discard
			if cmd.Run() == nil {
				session.SendRequest("exit-status", false, []byte{0, 0, 0, 0})
			}
			return
		}
	}()
	b := Broker{Host: host, Provider: operator, Resolve: func(context.Context, string, string) (Grant, error) {
		return Grant{Instance: "fixture", CustomerKey: ssh.FingerprintSHA256(tenant), Service: "gpu-42",
			Address: netip.MustParseAddrPort("8.8.8.8:20000"), HostKey: ssh.FingerprintSHA256(node.PublicKey()),
			Until: time.Now().Add(25 * time.Second)}, nil
	}, Dial: func(context.Context, netip.AddrPort) (net.Conn, error) { return up, nil }}
	go func() {
		c, err := server.Accept()
		if err == nil {
			b.ServeConn(ctx, c)
		}
	}()
	cmd := exec.CommandContext(ctx, "sftp", "-F", "/dev/null", "-q", "-b", "-", "-i", filepath.Join(client, "id"),
		"-oIdentitiesOnly=yes", "-oIdentityAgent=none", "-oStrictHostKeyChecking=yes", "-oGlobalKnownHostsFile=/dev/null",
		"-oUserKnownHostsFile="+filepath.Join(client, "known"), "-P", port, "gpu-42@127.0.0.1")
	cmd.Dir = client
	cmd.Stdin = strings.NewReader("put input.bin fixture.bin\nget fixture.bin output.bin\nbye\n")
	if out, err := cmd.CombinedOutput(); err != nil {
		t.Fatalf("local SFTP: %v %s", err, out)
	}
	for _, path := range []string{filepath.Join(client, "output.bin"), filepath.Join(storage, "fixture.bin")} {
		body, err := os.ReadFile(path)
		if err != nil || !bytes.Equal(data, body) {
			t.Fatal("round-trip file differs")
		}
	}
}
