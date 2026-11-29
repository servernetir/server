@foreach($messages as $m)
  <div class="tk-msg {{ $m->fromStaff() ? 'staff' : 'me' }}" data-message-id="{{ $m->id }}">
    <div class="tk-msg-h">
      @php
        // Localized staff name; fall back to the public staff label.
        $staffName = $m->fromStaff() ? $m->staffDisplayName() : null;
      @endphp
      <span class="tk-msg-who">{{ $m->fromStaff() ? ($staffName ? $staffName.' · '.__('ui.tk_staff') : __('ui.tk_staff')) : __('ui.tk_you') }}</span>
      <span class="tk-msg-t">{{ stime($m->created_at) }}</span>
    </div>
    <div class="tk-msg-b">{!! nl2br(e($m->body)) !!}</div>
    @if($m->relationLoaded('attachments') && $m->attachments->isNotEmpty())
      <div class="tk-atts">
        @foreach($m->attachments as $att)
          @php $url = lroute('account.ticket.attachment', [$ticket, $att]); @endphp
          @if($att->isImage())
            <a class="tk-att-img" href="{{ $url }}" target="_blank" title="{{ $att->original_name }}">
              <img src="{{ $url }}" alt="{{ $att->original_name }}" loading="lazy">
            </a>
          @else
            <a class="tk-att" href="{{ $url }}" target="_blank">
              <svg class="icon"><use href="#i-file"/></svg>
              <span>{{ $att->original_name }}</span><i>{{ $att->humanSize() }}</i>
            </a>
          @endif
        @endforeach
      </div>
    @endif
  </div>
@endforeach
