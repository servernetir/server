<?php

namespace App\Http\Controllers\Admin;

use App\Models\CalendarEvent;
use App\Models\Customer;
use App\Models\User;
use App\Services\Hermes\RelationshipHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class RelationshipController
{
    private const TOPICS = ['callback'=>'تماس مجدد','support'=>'پیگیری درخواست','billing'=>'بررسی مالی','sales'=>'پیگیری خرید'];

    public function show(Request $request, Customer $customer, RelationshipHistory $history)
    {
        abort_unless($request->user('web')?->isAdmin(),403);
        return response()->view('admin.relationship', $history->read($customer)+[
            'customer'=>$customer, 'staff'=>User::where('role','admin')->orderBy('name')->get(['name','id']),
            'topics'=>self::TOPICS,
        ])->header('Cache-Control','private, no-store');
    }

    public function task(Request $request, Customer $customer)
    {
        abort_unless($request->user('web')?->isAdmin(),403);
        $data=$request->validate([
            'day'=>['required','date_format:Y-m-d','after_or_equal:'.now('Asia/Tehran')->toDateString()],
            'owner'=>['required','integer',Rule::exists('users','id')->where('role','admin')],
            'topic'=>['required','string',Rule::in(array_keys(self::TOPICS))],
        ]);
        $created=DB::transaction(function () use ($customer,$data,$request) {
            Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $owner=User::where('role','admin')->whereKey($data['owner'])->firstOrFail();
            $title=self::TOPICS[$data['topic']].' · مشتری '.fa_num($customer->id);
            if (CalendarEvent::where('type','task')->where('meta->relationship_id',(int)$customer->id)
                ->where('status','pending')->where('title',$title)->whereDate('event_date',$data['day'])->exists()) return false;
            CalendarEvent::create([
                'type'=>'task','event_date'=>$data['day'],'title'=>$title,'repeat'=>'none','status'=>'pending',
                'user_id'=>$owner->id,'description'=>url('/admin/customers/'.$customer->id.'/history'),
                'meta'=>['relationship_id'=>(int)$customer->id,'created_by_name'=>$request->user('web')->name],
            ]);
            return true;
        });
        return redirect('/admin/customers/'.$customer->id.'/history')->with('ok',$created
            ? 'پیگیری در تقویم داخلی ثبت شد.' : 'این پیگیری از قبل برای همان روز ثبت شده است.');
    }
}
