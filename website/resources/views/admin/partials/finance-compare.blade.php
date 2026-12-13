<details class="fc-compare" data-mode="{{ $mode }}" data-feed="{{ $fcUrl('finance.export', ['sheet'=>$mode,'preview'=>1]) }}"
    @if($mode==='zarinpal') data-bank="{{ route('admin.finance.export', ['sheet'=>'bank','preview'=>1]) }}" @endif
    data-fail="{{ $fcText('invalid') }}" data-ready="{{ $fcText('same') }}" data-review="{{ $fcText('different') }}"
    data-extra="{{ $fcText('extra') }}" data-busy="{{ $fcText('busy') }}">
    <summary>{{ $fcText('compare_'.$mode) }}</summary>
    <p>{{ $fcText('help_'.$mode) }}</p>
    <label>{{ $fcText('paste') }}
        <code dir="ltr">{{ $mode==='zarinpal' ? 'ref_id,bank_reference,gross_irr,fee_irr' : 'invoice,tax_id,gross_irr,tax_irr' }}</code>
        <textarea class="ad-input" dir="ltr" spellcheck="false" autocomplete="off" rows="4" maxlength="1000000"></textarea>
    </label>
    <div class="fc-actions"><button type="button" class="ad-btn">{{ $fcText('compare') }}</button></div>
    <pre aria-live="polite" dir="auto"></pre>
</details>
