package gpugateway

import (
	"context"
	"crypto/ed25519"
	"crypto/rand"
	"encoding/base64"
	"encoding/json"
	"io"
	"net/http"
	"net/netip"
	"strings"
	"testing"
	"time"
)

type fakeTransport func(*http.Request) (*http.Response, error)

func (f fakeTransport) RoundTrip(r *http.Request) (*http.Response, error) {
	return f(r)
}

func TestSignedResolver(t *testing.T) {
	pub, signer, _ := ed25519.GenerateKey(rand.Reader)
	fingerprint := "SHA256:" + strings.Repeat("A", 43)
	for _, fault := range []string{"none", "wrong-nonce", "stale", "wrong-key", "grant", "address", "redirect", "forbidden"} {
		t.Run(fault, func(t *testing.T) {
			client := &http.Client{Transport: fakeTransport(func(req *http.Request) (*http.Response, error) {
				raw, _ := io.ReadAll(req.Body)
				sig, _ := base64.StdEncoding.DecodeString(req.Header.Get("X-Broker-Signature"))
				lines := strings.Split(string(raw), "\n")
				if req.URL.String() != endpoint || req.Method != "POST" || !ed25519.Verify(pub, raw, sig) ||
					len(lines) != 5 || lines[0] != "gpu-ssh-v1" || !grantID.MatchString(lines[2]) ||
					lines[3] != "gpu-12" || lines[4] != fingerprint {
					t.Fatal("invalid challenge")
				}
				status := 200
				res := map[string]any{
					"nonce": lines[2], "key": fingerprint, "service": lines[3], "until": time.Now().Unix() + 29,
					"host_key": fingerprint, "instance": "1cd96d07-ffc1-4c36-a55a-93bd76bb54d4",
					"grant": strings.Repeat("a", 32), "address": "8.8.8.8:20000",
				}
				switch fault {
				case "wrong-nonce":
					res["nonce"] = "previous"
				case "stale":
					res["until"] = time.Now().Unix() - 3
				case "wrong-key":
					res["key"] = "other"
				case "grant":
					delete(res, "grant")
				case "address":
					res["address"] = "127.0.0.1:1024"
				case "redirect":
					status = 302
				case "forbidden":
					status = 403
				}
				data, _ := json.Marshal(res)
				return &http.Response{StatusCode: status, Request: req, Body: io.NopCloser(strings.NewReader(string(data)))}, nil
			})}
			g, err := resolver(signer, client)(context.Background(), "gpu-12", fingerprint)
			if (err == nil) != (fault == "none") {
				t.Fatalf("unexpected result %v", err)
			}
			if fault == "none" {
				next := g
				next.ID = strings.Repeat("b", 32)
				if g.same(next) {
					t.Fatal("replaced grant kept the session alive")
				}
			}
		})
	}
}

func TestManagementAndReservedDestinationsNeverDialed(t *testing.T) {
	ctx, cancel := context.WithCancel(context.Background())
	cancel()
	dial := RestrictedDialer([]netip.Prefix{netip.MustParsePrefix("8.8.8.0/24")})
	for _, addr := range []string{"8.8.8.8:29090", "127.0.0.1:29090", "100.64.5.1:29090", "9.9.9.9:22"} {
		if _, err := dial(ctx, netip.MustParseAddrPort(addr)); err != denied {
			t.Fatal("unexpected dial")
		}
	}
}
