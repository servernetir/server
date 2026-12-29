@php
    $fa = app()->getLocale() === 'fa';
    $num = static fn ($value) => $fa ? fa_num(number_format($value)) : number_format($value);
    $tax = $fa ? \App\Http\Controllers\Account\CloudStoreController::taxPercent() : 0;
    $profiles = \App\Services\Cloud\TradingProfiles::all();
@endphp
@push('head')
<link rel="stylesheet" href="/assets/css/trading-vps.css">
@endpush
<section class="trv" data-trading-catalog>
  <div class="container">
    <header class="trv-head">
      <span class="trv-kicker" dir="ltr">WINDOWS SERVER 2022 &nbsp; / &nbsp; MT5</span>
      <h1>{{ $tr['title'] }}</h1>
      <p>{{ $tr['description'] }}</p>
      <a class="btn btn-primary" href="#pricing">{{ $tr['compare'] }}</a>
    </header>
    <section id="pricing" aria-labelledby="trv-choice">
      <h2 id="trv-choice">{{ $tr['question'] }}</h2>
      <div class="trv-plans">
        @foreach($profiles as $name => $spec)
          <article class="plan trv-plan" data-profile="{{ $name }}">
            <header><h3 dir="ltr">{{ $name }}</h3>
            @if($name === 'TR-2')<small>{{ $tr['badge'] }}</small>@endif</header>
            <div class="trv-number"><b>{{ $num($spec['terminals']) }}</b><span>{{ $tr['terminals'] }}</span></div>
            <dl dir="ltr">
              @foreach(['vCPU' => $spec['cores'], 'RAM' => $spec['ram'].' GB', 'SSD' => $spec['disk'].' GB'] as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
              @endforeach
            </dl>
            <div class="trv-tools" dir="ltr">Windows Server 2022 · MT5 · RDP · Exit</div>
            @if($fa)
              <div class="trv-price" data-irt="{{ $spec['irt'] }}"><strong>{{ $num($spec['irt']) }}</strong> {{ $tr['period'] }}</div>
              <div>{{ $tr['inclusive'] }} <b>{{ $num($spec['irt'] + round($spec['irt'] * $tax / 100)) }}</b> تومان</div>
            @endif
          </article>
        @endforeach
      </div>
      <div class="trv-notice" data-ordering="closed">
        <div><strong>{{ $tr['stage'] }}</strong><p>{{ $tr['waiting'] }} {{ $tr['terms'] }}</p></div>
        <a class="btn btn-glass" href="tel:{{ $contact['phone_link'] }}" data-growth-cta="consultation" data-growth-placement="plans">{{ $tr['contact'] }}</a>
      </div>
    </section>
    <section id="faq">
      <h2>{{ $tr['guide'] }}</h2>
      @foreach([1, 2] as $n)
        <details><summary>{{ $tr['q'.$n] }}</summary><p>{{ $tr['a'.$n] }}</p></details>
      @endforeach
    </section>
  </div>
</section>
