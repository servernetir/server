package gpugateway

import (
	"bytes"
	"context"
	"crypto/ed25519"
	"crypto/rand"
	"crypto/tls"
	"encoding/base64"
	"encoding/hex"
	"encoding/json"
	"fmt"
	"io"
	"net"
	"net/http"
	"net/netip"
	"regexp"
	"time"
)

const endpoint = "https://console.servernet.cloud/system/gpu-ssh-lease"

var grantID = regexp.MustCompile("^[0-9a-f]{32}$")
var instanceID = regexp.MustCompile("^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$")

// NewResolver accepts a dedicated lease signer, distinct from both SSH signers.
// Neither the provider nor a customer supplies a URL or network address.
func NewResolver(identity ed25519.PrivateKey) Resolve {
	client := &http.Client{
		Transport: &http.Transport{
			TLSClientConfig:       &tls.Config{MinVersion: tls.VersionTLS12},
			MaxIdleConnsPerHost:   1,
			IdleConnTimeout:       20 * time.Second,
			ResponseHeaderTimeout: 4 * time.Second,
			DisableCompression:    true,
		},
		Timeout:       5 * time.Second,
		CheckRedirect: func(*http.Request, []*http.Request) error { return http.ErrUseLastResponse },
	}
	return resolver(identity, client)
}

func resolver(identity ed25519.PrivateKey, client *http.Client) Resolve {
	return func(ctx context.Context, service, key string) (Grant, error) {
		if len(identity) != ed25519.PrivateKeySize || !serviceName.MatchString(service) || !digest.MatchString(key) {
			return Grant{}, denied
		}
		var challenge [16]byte
		if _, err := rand.Read(challenge[:]); err != nil {
			return Grant{}, denied
		}
		nonce := hex.EncodeToString(challenge[:])
		body := []byte(fmt.Sprintf("gpu-ssh-v1\n%d\n%s\n%s\n%s", time.Now().Unix(), nonce, service, key))
		req, err := http.NewRequestWithContext(ctx, http.MethodPost, endpoint, bytes.NewReader(body))
		if err != nil {
			return Grant{}, denied
		}
		req.Header.Set("Accept", "application/json")
		req.Header.Set("Content-Type", "text/plain")
		req.Header.Set("Cache-Control", "no-store")
		req.Header.Set("X-Broker-Signature", base64.StdEncoding.EncodeToString(ed25519.Sign(identity, body)))
		res, err := client.Do(req)
		if err != nil {
			return Grant{}, denied
		}
		defer res.Body.Close()
		if res.StatusCode != 200 || res.Request == nil || res.Request.URL.String() != endpoint {
			return Grant{}, denied
		}
		var data struct {
			Nonce, Service, Key, Instance, Address, Grant string
			HostKey                                       string `json:"host_key"`
			Until                                         int64
		}
		buf, err := io.ReadAll(io.LimitReader(res.Body, 2049))
		if err != nil || len(buf) > 2048 || json.Unmarshal(buf, &data) != nil ||
			data.Nonce != nonce || data.Service != service || data.Key != key || !grantID.MatchString(data.Grant) ||
			!instanceID.MatchString(data.Instance) || !digest.MatchString(data.HostKey) {
			return Grant{}, denied
		}
		addr, err := netip.ParseAddrPort(data.Address)
		expiry := time.Unix(data.Until, 0)
		if err != nil || !publicNode(addr.Addr()) || addr.Port() == 0 ||
			!expiry.After(time.Now()) || expiry.After(time.Now().Add(60*time.Second)) {
			return Grant{}, denied
		}
		return Grant{ID: data.Grant, Service: service, CustomerKey: key, Instance: data.Instance,
			HostKey: data.HostKey, Address: addr, Until: expiry}, nil
	}
}

// RestrictedDialer excludes operator and administrative networks in addition
// to the built-in reserved network checks. No DNS resolution on the SSH leg.
func RestrictedDialer(exclude []netip.Prefix) func(context.Context, netip.AddrPort) (net.Conn, error) {
	return func(ctx context.Context, addr netip.AddrPort) (net.Conn, error) {
		if len(exclude) == 0 || !publicNode(addr.Addr()) || addr.Port() < 1024 {
			return nil, denied
		}
		for _, prefix := range exclude {
			if !prefix.IsValid() || !prefix.Addr().Is4() || prefix.Contains(addr.Addr()) {
				return nil, denied
			}
		}
		return (&net.Dialer{Timeout: 5 * time.Second}).DialContext(ctx, "tcp4", addr.String())
	}
}
