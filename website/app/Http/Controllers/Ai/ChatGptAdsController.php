<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Controller;
use App\Services\Studio\ChatGptAds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ChatGptAdsController extends Controller
{
    private function service(Request $request): ChatGptAds
    {
        abort_if($request->session()->has('impersonator_id'), 403);
        return ChatGptAds::forCustomer($request->user('customer')) ?? abort(404);
    }

    public function index(Request $request, ?string $key = null): Response
    {
        $ads = $this->service($request);
        try {
            $recent = $ads->recent();
            $report = $key !== null ? $ads->report($key) : null;
        } catch (Throwable) {
            if ($key === null) abort(503);
            return response()->view('panel.studio.chatgpt-ads', AccountController::shell('ai') + [
                'options'=>$ads->options(), 'binding'=>$ads->binding(), 'recent'=>$recent ?? [],
                'report'=>null, 'unavailable'=>true,
            ], 503, ['Cache-Control'=>'private, no-store']);
        }
        return response()->view('panel.studio.chatgpt-ads', AccountController::shell('ai') + [
            'options'=>$ads->options(), 'binding'=>$ads->binding(), 'recent'=>$recent,
            'report'=>$report, 'unavailable'=>false,
        ], 200, ['Cache-Control'=>'private, no-store']);
    }

    public function submit(Request $request): RedirectResponse
    {
        $ads = $this->service($request);
        $home = lroute('account.studio.chatgpt-ads');
        try {
            $receipt = $ads->submit($request->all());
            return redirect()->to($home)->with('ads_result', $receipt['phase'] === 'sent' ? 'sent' : 'hold');
        } catch (ValidationException $e) {
            return redirect()->to($home)->withErrors($e->errors(), 'ads')
                ->withInput(array_filter($request->only(['name','title','body','country','budget','hints','url','image']), 'is_string'));
        } catch (Throwable) {
            return redirect()->to($home)->with('ads_result', 'hold');
        }
    }
}
