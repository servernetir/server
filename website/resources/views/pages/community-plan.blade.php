@php
    $ramGb = (int) $plan['ram'];
    $tierTitle = $ramGb >= 8 ? __('community_page.tier_forum') : ($ramGb >= 4 ? __('community_page.tier_group') : __('community_page.tier_start'));
    $tierDescription = $ramGb >= 8 ? __('community_page.tier_forum_desc') : ($ramGb >= 4 ? __('community_page.tier_group_desc') : __('community_page.tier_start_desc'));
    // Preserve the model's capacity, precision and disk technology. Unknown labels stay escaped.
    $capacity = static function (string $label): string {
        if (! preg_match('/^([0-9]+(?:\.[0-9]+)?) (GB|MB)(?: ([A-Za-z0-9_-]+))?$/D', rtrim($label), $parts)) {
            return $label;
        }
        $size = fa_num($parts[1]);
        $amount = $parts[2] === 'GB'
            ? __('community_page.capacity_gb', ['size' => $size])
            : __('community_page.capacity_mb', ['size' => $size]);

        return isset($parts[3]) ? $amount.' '.$parts[3] : $amount;
    };
@endphp
<article class="community-plan{{ $ramGb === 4 ? ' community-plan-balanced' : '' }}{{ $single ? ' community-plan-banner' : '' }}" aria-labelledby="community-plan-title-{{ $index }}">
  @if($single)
    <div class="community-plan-banner-art" aria-hidden="true">
      <img class="community-plan-art-main" src="{{ asset_ver('assets/images/community/community-chat.webp') }}" alt="" loading="lazy" decoding="async">
      <img class="community-plan-art-channels" src="{{ asset_ver('assets/images/community/community-channels.webp') }}" alt="" loading="lazy" decoding="async">
      <img class="community-plan-art-roles" src="{{ asset_ver('assets/images/community/community-roles.webp') }}" alt="" loading="lazy" decoding="async">
      <span>{{ __('community_page.banner_label') }}</span>
    </div>
  @endif
  <div class="community-plan-content">
    <div class="community-plan-top"><span class="community-plan-location"><span aria-hidden="true"></span>{{ __('community_page.location_iran') }}</span>@if($ramGb === 4)<span class="community-plan-tag">{{ __('community_page.balanced') }}</span>@endif</div>
    <h3 id="community-plan-title-{{ $index }}">{{ $tierTitle }}</h3>
    <p class="community-plan-description">{{ $tierDescription }}</p>
    <p class="community-plan-code"><bdi>{{ $plan['name'] }}</bdi></p>
    <dl class="community-plan-specs">
      <div><dt>{{ __('community_page.ram_label') }}</dt><dd><bdi>{{ $capacity($plan['ram']) }}</bdi></dd></div>
      <div><dt>{{ __('community_page.cpu_label') }}</dt><dd>{{ __('community_page.cpu_value', ['count' => fa_num($plan['cpu'])]) }}</dd></div>
      <div><dt>{{ __('community_page.storage_label') }}</dt><dd><bdi>{{ $capacity($plan['disk']) }}</bdi></dd></div>
    </dl>
    <div class="community-plan-price">@if($plan['monthly'] > 0)<strong>{{ cloud_price($plan['monthly']) }}</strong> <span>{{ __('community_page.per_month') }}</span>@else<strong>{{ __('community_page.not_monthly') }}</strong>@endif</div>
    <p class="community-plan-term">{{ __('community_page.term') }}</p>
    <a class="btn {{ $ramGb === 4 ? 'btn-primary' : 'btn-glass' }}" href="{{ $planHref }}">{{ __('community_page.choose_plan', ['title' => $tierTitle]) }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    <p class="community-plan-included"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>{{ __('community_page.included') }}</p>
  </div>
</article>
