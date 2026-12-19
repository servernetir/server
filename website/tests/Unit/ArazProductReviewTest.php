<?php
namespace Tests\Unit;

use App\Models\Ticket;
use App\Services\Hermes\{ArazContext,ArazReview};
use Tests\TestCase;

final class ArazProductReviewTest extends TestCase
{
    public function test_unpersisted_ticket_has_no_authority(): void
    {
        $t=new Ticket();
        $t->customer_id=99;
        $context=new ArazContext();
        self::assertSame(0,$context->resolve($t,'sn-svc-42',42));
        self::assertSame([],$context->facts($t,42));
    }

    public function test_finance_status_and_promise_are_not_drafts(): void
    {
        foreach(['Persian'=>'درخواست برداشت قبلی شما همچنان در مرحله تطبیق مالی است.',
            'English'=>'Your withdrawal request is currently being processed.'] as $language=>$text){
            self::assertSame('claim',ArazReview::check(compact('language','text')+['finish'=>'stop']));
        }
    }
}
