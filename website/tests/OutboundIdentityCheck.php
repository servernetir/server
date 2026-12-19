<?php
// Isolated smoke suite: no framework, credentials, DNS, HTTP or customer state.
require dirname(__DIR__).'/app/Services/OutboundIdentity.php';

final class FakeOutbound extends App\Services\OutboundIdentity
{
    public array $responses = [];
    public array $writes = [];
    public array $records = [];

    protected function request(string $verb, string $path, array $data = []): ?array
    {
        if ($verb === 'GET') {
            return array_shift($this->responses);
        }
        $this->writes[] = [$verb,$path,$data];
        return [];
    }

    protected function dns(string $name, string $type): array
    {
        return $this->records[$type.' '.$name] ?? [];
    }
}

$n = 0;
function expectMail(bool $ok): void {
    global $n;
    if (!$ok) throw new RuntimeException('check failed at '.($n+1));
    $n++;
}
$f = new FakeOutbound([]);
$d = 'example.org';
$key = str_repeat('f',64);
$id = [
    'Tags'=>[['Key'=>'sn-mail','Value'=>$key]],
    'IdentityType'=>'DOMAIN','VerificationStatus'=>'PENDING','VerifiedForSendingStatus'=>false,
    'DkimAttributes'=>['SigningEnabled'=>true,'Status'=>'PENDING','Tokens'=>array_map(fn($x)=>str_repeat($x,32), ['a','b','c'])],
];
$f->records['A bounce.'.$d] = ['192.0.2.1'];
$f->responses = [null,$id];
$m = $f->inspect($d,$key,[]);
expectMail(count($f->writes)===1 && $f->writes[0][0]==='POST' && $m['phase']==='dns');
expectMail($m['bounce']==='sn-bounce.example.org' && count($m['records'])===5);
$f->writes = [];
$f->responses = [$id];
expectMail($f->inspect($d,'unrelated',[])['phase']==='review' && !$f->writes);
$f->responses = [$id];
expectMail($f->inspect($d,$key,[])['phase']==='dns' && !$f->writes);
foreach ($m['records'] as [$type,$name,$value]) $f->records["$type $name"] = [$value];
$f->responses = [$id];
$m = $f->inspect($d,$key,$m);
expectMail($m['phase']==='verifying' && count($f->writes)===1 && $f->writes[0][0]==='PUT');
$f->writes = [];
$f->responses = [$id];
$f->inspect($d,$key,$m);
expectMail(!$f->writes);
$id['MailFromAttributes'] = ['MailFromDomain'=>$m['bounce'],'MailFromDomainStatus'=>'SUCCESS'];
$id['DkimAttributes']['Status'] = 'FAILED';
$f->responses = [$id];
$m = $f->inspect($d,$key,$m);
expectMail($m['phase']==='verifying' && $f->writes[0][2]['Action']==='VerifyDomainDkim');
$f->writes = [];
$f->responses = [$id];
$f->inspect($d,$key,$m);
expectMail(!$f->writes);
$id['DkimAttributes']['Status'] = $id['VerificationStatus'] = 'SUCCESS';
$f->responses = [$id];
expectMail($f->inspect($d,$key,$m)['phase']==='verifying');
$id['VerifiedForSendingStatus'] = true;
$f->responses = [$id];
$m = $f->inspect($d,$key,$m);
expectMail($m['phase']==='verified' && $m['until']>time() && !$f->writes);
$f->records['MX '.$m['bounce']][] = '20 other.example.org';
$f->responses = [$id];
expectMail($f->inspect($d,$key,$m)['phase']==='dns');
$f->responses = [null];
expectMail($f->inspect($d,$key,$m)['phase']==='review' && !$f->writes);
$f->records["TXT _dmarc.$d"] = ['v=DMARC1; p=reject;'];
expectMail($f->checkRecords([['TXT',"_dmarc.$d",'v=DMARC1; p=none;']]) === [true]);
$f->records['MX '.$m['bounce']] = ['10 feedback-smtp.us-east-1.amazonses.com'];
$id['DkimAttributes']['SigningEnabled'] = false;
$f->responses = [$id];
expectMail($f->inspect($d,$key,$m)['phase']==='verifying');
$id['DkimAttributes']['SigningEnabled'] = true;
$id['MailFromAttributes']['MailFromDomain'] = 'another.example.org';
$f->responses = [$id];
expectMail($f->inspect($d,$key,$m)['phase']==='review' && !$f->writes);
echo "Passed $n outbound checks\n";
