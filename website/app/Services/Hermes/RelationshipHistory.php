<?php

namespace App\Services\Hermes;

use App\Http\Controllers\Admin\CallHistoryController;
use App\Models\CalendarEvent;
use App\Models\Customer;
use App\Models\PhoneCall;
use App\Models\Ticket;
use App\Services\CloudPhone\CallTranscript;
use App\Services\CloudPhone\CustomerMatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RelationshipHistory
{
    /** No private prose crosses the ticket assistant boundary. These are unverified hints. */
    public function hints(string $text): array
    {
        $signals = [];
        foreach ([
            'possible_complaint'=>'ناراضی|شکایت|اعتراض|پیگیری کردم|هنوز حل نشده|complaint|şikayet',
            'callback_requested'=>'تماس بگیر|تماس بگیرید|تماس بگیرند|زنگ بزن|تماس مجدد|call back|callback|geri ara',
            'billing_question'=>'پرداخت|تمدید|فاکتور|وجه|invoice|refund|ödeme',
            'service_problem'=>'قطعی|وصل نمی|ارور|خطا|کار نمی|timeout|offline|error',
            'purchase_question'=>'خرید|قیمت|پیش فاکتور|استعلام|pricing|price|fiyat',
        ] as $key=>$pattern) {
            if (preg_match('~'.$pattern.'~iu',$text)) $signals[$key]=true;
        }
        return $signals;
    }

    private function calls(Customer $customer, int $days, int $limit): array
    {
        if (!Schema::hasTable('phone_calls') || !Schema::hasTable('reception_call_notes')) return [];
        $calls=PhoneCall::where('customer_id',$customer->id)->where('direction','incoming')
            ->whereIn('callee_extension',CallHistoryController::lines())
            ->where('match_confidence',PhoneCall::MATCH_EXACT)->where('started_at','>=',now()->subDays($days))
            ->latest('started_at')->limit($limit)->get();
        $notes=\App\Models\ReceptionCallNote::whereIn('call_reference_id',$calls->pluck('call_reference_id'))
            ->get()->pluck('summary','call_reference_id');
        $events=[];
        $matches=[];
        foreach ($calls as $call) {
            $number=(string)$call->caller_number;
            if ($number==='' || !$call->isConfidentMatch()) continue;
            $match=$matches[$number] ??= app(CustomerMatcher::class)->match($number);
            if ($match['confidence']!==PhoneCall::MATCH_EXACT || (int)$match['customer_id']!==(int)$customer->id) continue;
            $note=(string)($notes[$call->call_reference_id] ?? '');
            $copy=app(CallTranscript::class)->read($call);
            $text=($copy['done'] ?? false) ? (string)$copy['text'] : '';
            $events[]=['at'=>$call->started_at,'kind'=>'call','title'=>$call->answered?'تماس پاسخ داده شد':'تماس ورودی',
                'summary'=>$note,'transcript'=>$text,'url'=>'/admin/calls?customer='.$customer->id.'#call-'.$call->id,
                'signals'=>$this->hints($note."\n".$text)];
        }
        return $events;
    }

    public function ticketHints(Ticket $ticket): array
    {
        if (!$ticket->exists || !$ticket->customer_id) return [];
        try {
            $customer=Customer::find($ticket->customer_id);
            if (!$customer) return [];
            $signals=[];
            foreach ($this->calls($customer,7,5) as $call) $signals += $call['signals'];
            return $signals ? ['unverified_recent_call_signals'=>$signals] : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /** Internal timeline. Do not fetch message bodies, staff-only ticket replies or attachments. */
    public function read(Customer $customer): array
    {
        $since=now()->subDays(90);
        $events=$this->calls($customer,90,50);
        foreach (Ticket::where('customer_id',$customer->id)->where('updated_at','>=',$since)
            ->latest('updated_at')->limit(50)->get() as $ticket) {
            $events[]=['at'=>$ticket->last_reply_at ?? $ticket->updated_at,'kind'=>'ticket',
                'title'=>$ticket->subject,'summary'=>'تیکت '.fa_num($ticket->number).' · '.$ticket->status,
                'url'=>'/admin/tickets/'.$ticket->id,'signals'=>$this->hints($ticket->subject)];
        }
        $email=$customer->email;
        $mailReady=$email && $customer->email_verified_at && Schema::hasTable('mailbox_messages')
            && Customer::where('email',$email)->count()===1;
        if ($mailReady) {
            foreach (DB::table('mailbox_messages')->where('from_email',$email)->where('is_system',false)
                ->where('received_at','>=',$since)->latest('received_at')->limit(50)
                ->get(['received_at','subject','needs_reply','handled_at']) as $row) {
                $events[]=['at'=>Carbon::parse($row->received_at),'kind'=>'mail','title'=>$row->subject ?: 'بدون موضوع',
                    'summary'=>$row->needs_reply && !$row->handled_at ? 'نیازمند پاسخ' : 'ایمیل دریافتی',
                    'url'=>'/admin/mail','signals'=>$this->hints((string)$row->subject)];
            }
        }
        $events=collect($events)->sortByDesc(fn($e)=>Carbon::parse($e['at'])->timestamp)->values();
        $signals=$events->filter(fn($e)=>Carbon::parse($e['at'])->gte(now()->subDays(7)))
            ->flatMap(fn ($e)=>array_keys($e['signals']))->unique()->values();
        $tasks=CalendarEvent::where('type','task')->where('meta->relationship_id',(int)$customer->id)
            ->where('status','pending')->orderBy('event_date')->limit(30)->with('user:id,name')->get();
        return compact('events','signals','tasks','mailReady');
    }
}
