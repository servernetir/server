@if($edgeRow->usable())
  <span class="ed-tag">{{ $edgeRow->sku==='cdn'?'آمادهٔ اتصال دامنه':'فعال' }}</span>
@elseif(in_array($edgeRow->state,['cancelled','refunded_review'],true))
  <span class="ed-tag ed-warn">وجه به کیف پول برگشت</span>
@elseif(in_array($edgeRow->state,['queued','creating'],true))
  <span class="ed-tag ed-warn">در حال آماده‌سازی</span>
@else
  <span class="ed-tag ed-warn">پایان دوره</span>
@endif
