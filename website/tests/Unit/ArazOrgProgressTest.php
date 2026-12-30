<?php

namespace Tests\Unit;

use App\Services\ArazOrg\{Board,Desk};
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ArazOrgProgressTest extends TestCase
{
    private function panel(array $s): string
    {
        return view('admin.araz-chat',['desk'=>Desk::panel($s),'fragment'=>true])->render();
    }

    public function test_private_chat_shows_only_reviewed_reports_and_the_current_stage(): void
    {
        Http::preventStrayRequests();
        $s=['active'=>true,'jobs'=>[],'requests'=>[]];
        $uuid=(string)Str::uuid();
        $id=Desk::chat($s,['brief'=>'طرح و متن برای بازبینی','request_id'=>$uuid,'mention'=>'media']);
        $media=$s['requests'][$id.'-media'];
        $social=Board::enqueue($s,'social','نمونه','other',$id);
        $s['jobs'][$media]=['state'=>'running','attempts'=>2,'answer'=>'UNREVIEWED','review'=>'PRIOR-NOTE',
            'finished'=>now()->timestamp-1,'inflight'=>['actor'=>'media','upstream_request_id'=>'PROVIDER-ID']]+$s['jobs'][$media];
        $s['jobs'][$social]=['state'=>'accepted','answer'=>'پیشنهاد نیلا <em>متن</em>']+$s['jobs'][$social];
        $view=$this->panel($s);
        self::assertStringContainsString('در حال اصلاح پیش‌نویس',$view);
        self::assertStringContainsString('ac-short ac-preview',$view);
        self::assertStringContainsString('پیشنهاد نیلا &lt;em&gt;متن&lt;/em&gt;',$view);
        self::assertStringContainsString('data-receipt="'.hash('sha256','chat-'.$uuid).'"',$view);
        foreach ([$uuid,'UNREVIEWED','PRIOR-NOTE','PROVIDER-ID','<em>متن</em>','name="request_id"','data-ack'] as $private) {
            self::assertStringNotContainsString($private,$view);
        }
        $s['jobs'][$media]['inflight']['actor']='araz';
        self::assertStringContainsString('در حال بازبینی توسط آراز',$this->panel($s));
        $s['jobs'][$media]['state']='accepted';
        $s['jobs'][$media]['answer']='گزارش بازبینی‌شده';
        unset($s['jobs'][$media]['inflight']);
        self::assertStringContainsString('گزارش‌ها آمادهٔ جمع‌بندی‌اند',$this->panel($s));
        $s['jobs'][$id]['attempts']=2;
        $s['jobs'][$id]['state']='running';
        self::assertStringContainsString('در حال جمع‌بندی گزارش‌ها',$this->panel($s));
        $s['jobs'][$id]['state']='accepted';
        $s['jobs'][$id]['answer']='جمع‌بندی نهایی';
        $final=$this->panel($s);
        self::assertStringContainsString('جمع‌بندی نهایی',$final);
        self::assertStringContainsString('data-ack',$final);
        self::assertStringNotContainsString('ac-short ac-preview',$final);
        Http::assertNothingSent();
    }

    public function test_priority_banner_comes_from_a_fresh_local_snapshot_only(): void
    {
        Http::preventStrayRequests();
        $s=['active'=>true,'jobs'=>[],'requests'=>[]];
        $s['desk']['support']=['at'=>now()->timestamp,'cards'=>[],'metrics'=>[
            'open'=>1,'awaiting_team'=>1,'staff_last'=>0,'follow_up_6h'=>0,'unknown_last'=>0,
            'urgent_waiting'=>1,'investigation_required'=>1,'delivery_uncertain'=>1,
        ]];
        $fresh=$this->panel($s);
        self::assertStringContainsString('تیکت با اولویت بالا یا فوری منتظر تیم است',$fresh);
        self::assertStringContainsString('تیکت نیاز به بررسی فنی دارد',$fresh);
        self::assertStringContainsString('پیش از ارسال مجدد بررسی کنید',$fresh);
        $s['desk']['support']['at']-=200;
        $stale=$this->panel($s);
        self::assertStringNotContainsString('تیکت با اولویت بالا یا فوری منتظر تیم است',$stale);
        self::assertStringNotContainsString('تیکت نیاز به بررسی فنی دارد',$stale);
        self::assertStringNotContainsString('پیش از ارسال مجدد بررسی کنید',$stale);
        Http::assertNothingSent();
    }
}
