// One connection accepted by a systemd socket with connection and source limits.
package main

import (
	"bytes"
	"context"
	"crypto/ed25519"
	"net"
	"net/netip"
	"os"
	"os/signal"
	"path/filepath"
	"strings"
	"syscall"
	"time"

	"golang.org/x/crypto/ssh"
	gateway "servernet.cloud/internal/gpugateway"
)

func readCredential(name string) ed25519.PrivateKey {
	dir := os.Getenv("CREDENTIALS_DIRECTORY")
	if !filepath.IsAbs(dir) {
		return nil
	}
	b, err := os.ReadFile(filepath.Join(dir, name))
	if err != nil {
		return nil
	}
	defer clear(b)
	key, err := ssh.ParseRawPrivateKey(b)
	if err != nil {
		return nil
	}
	k, ok := key.(*ed25519.PrivateKey)
	if !ok || k == nil || len(*k) != ed25519.PrivateKeySize {
		return nil
	}
	cloned := ed25519.NewKeyFromSeed((*k).Seed())
	if !bytes.Equal(cloned, *k) {
		return nil
	}
	return cloned
}

func run() bool {
	host := readCredential("host")
	node := readCredential("provider")
	signer := readCredential("request")
	if host == nil || node == nil || signer == nil || bytes.Equal(host, node) ||
		bytes.Equal(host, signer) || bytes.Equal(node, signer) {
		return false
	}
	defer clear(host)
	defer clear(node)
	defer clear(signer)
	h, err := ssh.NewSignerFromKey(host)
	if err != nil {
		return false
	}
	p, err := ssh.NewSignerFromKey(node)
	if err != nil {
		return false
	}
	var excluded []netip.Prefix
	for _, s := range strings.Split(os.Getenv("OPERATOR_CIDRS"), ",") {
		ip, err := netip.ParsePrefix(s)
		if err != nil || !ip.Addr().Is4() {
			return false
		}
		excluded = append(excluded, ip)
	}
	ctx, stop := signal.NotifyContext(context.Background(), syscall.SIGTERM, syscall.SIGINT)
	defer stop()
	conn, err := net.FileConn(os.Stdin)
	if err != nil {
		return false
	}
	defer conn.Close()
	if _, ok := conn.(*net.TCPConn); !ok {
		return false
	}
	ctx, cancel := context.WithTimeout(ctx, time.Hour)
	defer cancel()
	b := gateway.Broker{Host: h, Provider: p, Resolve: gateway.NewResolver(signer), Dial: gateway.RestrictedDialer(excluded)}
	return b.ServeConn(ctx, conn) == nil
}

func main() {
	if !run() {
		os.Exit(1)
	}
}
