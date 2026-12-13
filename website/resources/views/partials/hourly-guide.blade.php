<section class="section hv-sec" id="buying-guide" aria-labelledby="hourly-guide-title">
  <div class="container">
    <div class="hv-sec-h">
      <h2 id="hourly-guide-title">{{ $hvUx['guide_title'] }}</h2>
      <p>{{ $hvUx['guide_intro'] }}</p>
    </div>
    <div class="hv-guide-grid">
      @foreach($hvUx['checks'] as $i => $check)
        <article>
          <span class="hv-guide-n">{{ app()->getLocale() === 'ar'
            ? strtr((string) ($i + 1), ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩'])
            : fa_num($i + 1) }}</span>
          <h3>{{ $check['title'] }}</h3>
          <p>{{ $check['text'] }}</p>
        </article>
      @endforeach
    </div>
  </div>
</section>
