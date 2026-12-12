package gpugateway

import (
    "bytes"
    "context"
    "crypto/ed25519"
    "crypto/rand"
    "io"
    "net"
    "net/netip"
    "sync/atomic"
    "testing"
    "time"

    "golang.org/x/crypto/ssh"
)

func key(t *testing.T) ssh.Signer {
    t.Helper()
    _,k,err:=ed25519.GenerateKey(rand.Reader)
    if err!=nil {t.Fatal(err)}
    signer,err:=ssh.NewSignerFromKey(k)
    if err!=nil {t.Fatal(err)}
    return signer
}

// Only loopback TCP is used. No provider, customer or real filesystem.
func pair(t *testing.T)(net.Conn,net.Conn){
    t.Helper()
    l,err:=net.Listen("tcp4","127.0.0.1:0")
    if err!=nil{t.Fatal(err)}
    defer l.Close()
    left,err:=net.DialTimeout("tcp4",l.Addr().String(),time.Second)
    if err!=nil{t.Fatal(err)}
    right,err:=l.Accept()
    if err!=nil{t.Fatal(err)}
    t.Cleanup(func(){left.Close();right.Close()})
    return left,right
}

func container(c net.Conn, host, user ssh.Signer, attempts *atomic.Int32) {
    defer c.Close()
    cfg:=&ssh.ServerConfig{PublicKeyCallback:func(m ssh.ConnMetadata,k ssh.PublicKey)(*ssh.Permissions,error){
        attempts.Add(1)
        if m.User()=="root" && bytes.Equal(user.PublicKey().Marshal(),k.Marshal()){return nil,nil}
        return nil,denied
    }}
    cfg.AddHostKey(host)
    s,chans,global,err:=ssh.NewServerConn(c,cfg)
    if err!=nil{return}
    defer s.Close()
    go ssh.DiscardRequests(global)
    ch,ok:=<-chans
    if !ok{return}
    session,reqs,err:=ch.Accept()
    if err!=nil{return}
    defer session.Close()
    for r:=range reqs {
        switch r.Type{
        case "shell":
            r.Reply(true,nil)
            session.Write([]byte("fixture-shell\n"))
        case "subsystem":
            r.Reply(true,nil)
            buf:=make([]byte,9)
            if _,err:=io.ReadFull(session,buf);err!=nil || !bytes.Equal(buf,[]byte{0,0,0,5,1,0,0,0,3}){return}
            session.Write([]byte{0,0,0,5,2,0,0,0,3})
        default:
            r.Reply(false,nil)
            continue
        }
        session.SendRequest("exit-status",false,[]byte{0,0,0,0})
        return
    }
}

func TestIsolatedSession(t *testing.T){
    for _,scenario:=range []string{"shell","sftp","other-key","other-service","expired","reallocated","wrong-pin","forward","revoked","unexpected-subsystem","exec"}{
        t.Run(scenario,func(t *testing.T){
            ctx,cancel:=context.WithTimeout(context.Background(),4*time.Second)
            defer cancel()
            tenant,host,operator,node:=key(t),key(t),key(t),key(t)
            customer,gate:=pair(t)
            upstream,peer:=pair(t)
            var dials,proofs,checks atomic.Int32
            grant:=Grant{Service:"gpu-42",CustomerKey:ssh.FingerprintSHA256(tenant.PublicKey()),Instance:"a",
                Address:netip.MustParseAddrPort("192.0.2.1:22998"),HostKey:ssh.FingerprintSHA256(node.PublicKey()),Until:time.Now().Add(40*time.Second)}
            if scenario=="expired"{grant.Until=time.Now().Add(-1*time.Second)}
            if scenario=="wrong-pin"{grant.HostKey=ssh.FingerprintSHA256(host.PublicKey())}
            broker:=Broker{Host:host,Provider:operator,Resolve:func(_ context.Context,_,_ string)(Grant,error){
                n:=checks.Add(1)
                g:=grant
                if n>1 && scenario=="revoked"{return Grant{},denied}
                if n>1 && scenario=="reallocated"{g.Instance="b"}
                return g,nil
            },Dial:func(_ context.Context,addr netip.AddrPort)(net.Conn,error){
                dials.Add(1)
                if addr!=grant.Address{return nil,denied}
                go container(peer,node,operator,&proofs)
                return upstream,nil
            }}
            go broker.ServeConn(ctx,gate)
            user:="gpu-42"
            if scenario=="other-key"{tenant=key(t)}
            if scenario=="other-service"{user="gpu-43"}
            customer.SetDeadline(time.Now().Add(3*time.Second))
            conn,channels,reqs,err:=ssh.NewClientConn(customer,"127.0.0.1:2222",&ssh.ClientConfig{
                User:user, Auth:[]ssh.AuthMethod{ssh.PublicKeys(tenant)},HostKeyCallback:ssh.FixedHostKey(host.PublicKey()),
            })
            if scenario=="other-key" || scenario=="other-service" || scenario=="expired"{
                if err==nil || dials.Load()!=0 {t.Fatal("unbound identity accepted")}
                return
            }
            if err!=nil{t.Fatal(err)}
            client:=ssh.NewClient(conn,channels,reqs)
            defer client.Close()
            if scenario=="forward"{
                if _,_,err:=client.OpenChannel("direct-tcpip",nil);err==nil || dials.Load()!=0{t.Fatal("forwarding allowed")}
                return
            }
            ch,requests,err:=client.OpenChannel("session",nil)
            if scenario=="reallocated" || scenario=="revoked" || scenario=="wrong-pin"{
                if err==nil || proofs.Load()!=0 {t.Fatal("upstream authentication reached")}
                if scenario!="wrong-pin" && dials.Load()!=0{t.Fatal("stale grant was dialed")}
                if scenario=="wrong-pin" && dials.Load()!=1{t.Fatal("did not test host key check")}
                return
            }
            if err!=nil{t.Fatal(err)}
            defer ch.Close()
            go ssh.DiscardRequests(requests)
            if scenario=="unexpected-subsystem" || scenario=="exec"{
                kind:="subsystem"
                if scenario=="exec"{kind="exec"}
                ok,err:=ch.SendRequest(kind,true,ssh.Marshal(struct{S string}{"unavailable"}))
                if err!=nil || ok{t.Fatal("unsupported session request accepted")}
                return
            }
            if scenario=="sftp"{
                ok,err:=ch.SendRequest("subsystem",true,ssh.Marshal(struct{S string}{"sftp"}))
                if err!=nil || !ok{t.Fatal("sftp rejected")}
                ch.Write([]byte{0,0,0,5,1,0,0,0,3})
                buf:=make([]byte,9)
                if _,err:=io.ReadFull(ch,buf);err!=nil || !bytes.Equal(buf,[]byte{0,0,0,5,2,0,0,0,3}){t.Fatal("SFTP handshake failed")}
                return
            }
            if ok,err:=ch.SendRequest("shell",true,nil);err!=nil || !ok{t.Fatal("shell rejected")}
            body,err:=io.ReadAll(ch)
            if err!=nil || string(body)!="fixture-shell\n"{t.Fatalf("shell output %q, err=%v",body,err)}
        })
    }
}
