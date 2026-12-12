<?php
use App\Services\Messaging\{VerifyBilling,NotifyGateway,VerifyNotify,VerifyRates};
use App\Services\Finance\Wallet;
use Illuminate\Support\Facades\DB;
use App\Models\CustomerApiToken;

if(PHP_SAPI!=='cli')exit(1);
$stage=getenv('VERIFY_STAGE');
if(!$stage)chdir(dirname(__DIR__,2));
require 'vendor/autoload.php';
if($stage)foreach(['model','wallet','ledger','token','adapter','gateway','price','billing','otp'] as $k)require "$stage/$k";
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.connections.vtest'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
    'cache.default'=>'array','queue.default'=>'sync','managed_verify'=>require ($stage?"$stage/config":'config/managed_verify.php')]);
DB::setDefaultConnection('vtest');
function ok($x,$name){if(!$x)throw new RuntimeException($name);echo "OK $name\n";}
function denied($f,$reason){try{$f();}catch(DomainException $e){ok($e->getMessage()===$reason,$reason);return;}throw new RuntimeException($reason);}
ok(DB::connection()->getDatabaseName()===':memory:','isolated');
(require ($stage?"$stage/migration":'database/migrations/2026_12_12_085000_create_verify_challenges_table.php'))->up();
DB::statement("create table customers (id integer primary key, status text, deleted_at datetime)");
DB::statement("insert into customers (id,status) values (1,'active'),(2,'active')");
DB::statement("create table credit_ledger (id integer primary key, customer_id integer, currency_code text, amount integer, reason text, balance_after integer, source_type text, source_id integer, note text, created_at datetime, updated_at datetime)");
DB::statement("insert into credit_ledger (customer_id,currency_code,amount) values(1,'IRT',100000)");
config(['managed_verify.key'=>null,'managed_verify.secret'=>null,'managed_verify.review_after'=>'2099-01-01','managed_verify.markup_bps'=>2500]);
$app->instance(App\Services\ExchangeRate::class,new class extends App\Services\ExchangeRate{
    public function current(string $currency='USD'):?array{return ['at'=>gmdate('c'),'rate_toman'=>$currency==='USD'?298170:320370];}
});
$gateway=new class extends NotifyGateway {
    public $n=0;
    public $fail=false;
    public function route(string $tenant,string $country,string $channel):array{return ['daily'=>10];}
    public function transport(string $tenant,string $country,string $channel):VerifyNotify{
        return new VerifyNotify(function($op,$args){
            if($this->fail)throw new RuntimeException;
            if($op==='sendNotifyCodeVerification'){
                $this->n++;
                return ['messageId'=>'fake','verificationId'=>'fake'];
            }
            return ['status'=>$args['code']==='123456'?'VALID':'INVALID'];
        },[$channel=>['origin'=>'fake','policy'=>'fake']],$tenant,str_repeat('x',32));
    }
};
$wallet=app(Wallet::class);
$rates=app(VerifyRates::class);
$billing=new VerifyBilling($wallet,$gateway,$rates);
$phone='+4915123456789';
$token=new CustomerApiToken;
$token->abilities=['*'];
ok(!$token->can('verify:execute'),'wildcard excluded');
$token->abilities=['verify:execute'];
ok($token->can('verify:execute'),'explicit scope');
ok(!(new NotifyGateway)->useInternal('sms',$phone,'login'),'disabled routing');
denied(fn()=>$rates->country('+989123456789'),'destination_unsupported');
$amount=$rates->rate('DE','SMS')['amount'];
ok($amount===(int)ceil(.15219*298170*1.25),'price');
$send=fn($id,$key,$max=100000)=>$billing->send($id,$phone,'SMS',$key,$max);
denied(fn()=>$send(2,'a'),'insufficient_credit');
denied(fn()=>$send(1,'a',1),'price_changed');
$a=$send(1,'a');
ok($a['held']===$amount && $wallet->availableOf(1)===100000-$amount && $wallet->balanceOf(1)===100000,'hold only');
ok($send(1,'a')===$a && $gateway->n===1,'idempotent send');
denied(fn()=>$send(1,'b'),'limit');
$check=fn($id,$code)=>$billing->check($id,$a['id'],$phone,$code);
denied(fn()=>$check(2,'123456'),'not_found');
ok($check(1,'000000')['charged']===0,'no charge on invalid');
ok($check(1,'123456')['charged']===$amount,'successful capture');
denied(fn()=>$check(1,'123456'),'not_pending');
ok($wallet->balanceOf(1)===100000-$amount && !$wallet->reservedOf(1),'single debit');
$second=$billing->send(1,'+447700900111','SMS','b',100000);
ok($wallet->reservedOf(1)>0,'second hold');
Illuminate\Support\Carbon::setTestNow(now()->addMinutes(4));
ok(!$wallet->reservedOf(1),'expiry release');
$gateway->fail=true;
ok($billing->send(1,'+447700900222','SMS','c',100000)['status']==='unconfirmed' && !$wallet->reservedOf(1),'uncertain delivery');
ok(DB::table('credit_ledger')->count()===2,'no extra postings');
DB::statement("create table otp_challenges (id integer primary key, channel text, destination text, purpose text, code_hash text, attempts integer, resends integer, ip text, expires_at datetime, verified_at datetime, created_at datetime, updated_at datetime)");
$gateway->fail=false;
$app->instance(NotifyGateway::class,$gateway);
$otp=app(App\Services\Otp\OtpService::class);
foreach(['login','register'] as $purpose){
    ok($otp->issue('sms',$phone,$purpose,null)->ok,'managed '.$purpose);
    ok(str_starts_with(DB::table('otp_challenges')->where('purpose',$purpose)->value('code_hash'),'vn:'),'managed code marker');
    ok(!$otp->verify('sms',$phone,$purpose,'000000')->ok,'reject incorrect');
    ok($otp->verify('sms',$phone,$purpose,'123456')->ok,'validated by transport');
    ok(!$otp->verify('sms',$phone,$purpose,'123456')->ok,'replay denied');
}
ok(DB::table('credit_ledger')->count()===2,'first party is free');
