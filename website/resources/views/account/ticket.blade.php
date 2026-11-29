@extends('panel.layout')
@section('title', $ticket->number.' — ServerNet')

@section('panel')

@php $ticketLive = \App\Services\Notify\BrowserPush\BrowserPushConfig::show(request()); @endphp
<div class="pnl-head">
  <div>
    <h1 class="dash-h">{{ $ticket->subject }}</h1>
    <p>
      <span dir="ltr">{{ $ticket->number }}</span> ·
      {{ __('ui.tk_dep_'.$ticket->department) }} ·
      @if($ticket->status === 'answered')<span class="pnl-pill ok" data-ticket-status>{{ __('ui.tk_st_answered') }}</span>
      @elseif($ticket->status === 'closed')<span class="pnl-pill mute" data-ticket-status>{{ __('ui.tk_st_closed') }}</span>
      @else<span class="pnl-pill warn" data-ticket-status>{{ __('ui.tk_st_open') }}</span>@endif
    </p>
  </div>
  <div class="pnl-acts">
    <a class="pnl-btn" href="{{ lroute('account.tickets') }}"><svg class="icon"><use href="#i-arrow"/></svg>{{ __('ui.auth_back') }}</a>
    @if($ticket->isOpen() || $ticketLive)
      <form method="POST" action="{{ lroute('account.ticket.close', $ticket) }}" data-ticket-close @if($ticket->isClosed()) hidden @endif>
        @csrf
        <button type="submit" class="pnl-btn"><svg class="icon"><use href="#i-x"/></svg>{{ __('ui.tk_close') }}</button>
      </form>
    @endif
  </div>
</div>

@if(session('ok'))
  <div class="pnl-sec" style="border-color:var(--ok-line)">
    <div class="pnl-sec-b" style="color:var(--ok);font-size:13.5px">{{ \App\Support\PanelText::text(session('ok')) }}</div>
  </div>
@endif

@if($ticketLive && session('browser_push_offer'))
  @include('account.partials.browser-push', ['pushMode' => 'offer'])
@endif

@if($ticketLive)
  <p class="sn-ticket-live" data-ticket-live-status role="status" aria-live="polite" hidden>{{ __('browser-push.live_reply') }}</p>
@endif
{{-- ══ رشتهٔ گفتگو ══ --}}
<div class="tk-thread" @if($ticketLive) data-ticket-thread
     data-updates-url="{{ lroute('account.ticket.updates', $ticket) }}"
     data-last-id="{{ $messages->last()?->id ?? 0 }}"
     data-ticket-path="{{ route((\App\Providers\AppServiceProvider::LOCALES[app()->getLocale()] ?? '').'account.ticket', $ticket, false) }}" @endif>
  @include('account.partials.ticket-messages')
</div>

{{-- ══ پاسخ ══ --}}
@if($errors->any())
  <div class="pnl-sec" style="border-color:var(--danger-line)">
    <div class="pnl-sec-b" style="color:var(--danger);font-size:13.5px">{{ \App\Support\PanelText::text($errors->first()) }}</div>
  </div>
@endif

@if($ticket->isClosed() || $ticketLive)
  <div class="pnl-sec" style="border-color:var(--line)" data-ticket-closed-note @if(!$ticket->isClosed()) hidden @endif>
    <div class="pnl-sec-b" style="font-size:13px;color:var(--muted);line-height:2">{{ __('ui.tk_closed_note') }}</div>
  </div>
@endif

<section class="pnl-sec">
  <div class="pnl-sec-b">
    <form method="POST" action="{{ lroute('account.ticket.reply', $ticket) }}" class="tk-form" enctype="multipart/form-data">
      @csrf
      <div class="tk-field">
        <textarea name="body" rows="5" maxlength="5000" required
                  placeholder="{{ __('ui.tk_reply_ph') }}">{{ old('body') }}</textarea>
        @if($ticket->isClosed() || $ticketLive)<small style="color:var(--dim)" data-ticket-reopen-hint @if(!$ticket->isClosed()) hidden @endif>{{ __('ui.tk_reopen_hint') }}</small>@endif
      </div>
      <label class="tk-file">
        <svg class="icon"><use href="#i-paperclip"/></svg>
        <span>{{ __('ui.tk_attach') }}</span>
        <input type="file" name="attachments[]" multiple accept="image/*,application/pdf" onchange="tkFiles(this)">
      </label>
      <div class="tk-file-list" id="tk-file-list"></div>
      <button type="submit" class="pnl-btn primary" style="justify-content:center;align-self:flex-start">
        <svg class="icon"><use href="#i-send"/></svg>{{ __('ui.tk_reply') }}
      </button>
    </form>
    <script>
      function tkFiles(inp){
        var box = document.getElementById('tk-file-list'); box.innerHTML='';
        for (var i=0;i<inp.files.length;i++){
          var s=document.createElement('span'); s.className='tk-file-chip';
          s.textContent=inp.files[i].name; box.appendChild(s);
        }
      }
    </script>
  </div>
</section>

@include('account.ticket-styles')

@if($ticketLive)
<script src="{{ asset_ver('assets/js/ticket-live.js') }}" defer></script>
@endif

@endsection
