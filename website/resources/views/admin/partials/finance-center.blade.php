@php
    $fcText = fn ($key) => __('finance_center.'.$key);
    $fcNum = fn ($n) => fa_num(number_format((int) $n));
    $fcMoney = fn ($rial) => $fcNum(intdiv($rial, 10)).($rial % 10 ? '٫'.fa_num(abs($rial % 10)) : '');
    $z = $fc['z'];
    $rc = $fc['receipts'];
    $fcUrl = fn ($tab, $args = []) => route('admin.'.$tab, $args + $fc['dates']);
    $fcSheet = fn ($name) => $fcUrl('finance.export', ['sheet' => $name]);
    $fcChecks = $z['fee_review'] + $z['link_review'];
    $fcDate = fn ($which) => \App\Support\FinanceDates::display($fc['dates'][$which] ?? '') ?: $fcText($which);
@endphp
<section class="fc" aria-labelledby="fc-heading" data-finance-center>
    <div class="fc-heading">
        <div>
            <h2 id="fc-heading">{{ $fcText('home') }}</h2>
            <p>{{ $fcDate('from') }} — {{ $fcDate('to') }} · {{ $fcText('scope') }}</p>
        </div>
        <div class="fc-actions">
            <a href="#fc-zarin">{{ $fcText('zarinpal') }}</a>
            <a href="#fc-fx">{{ $fcText('fx') }}</a>
            <a href="#fc-tax-review" data-tax-jump>{{ $fcText('tax') }} · {{ $fcText('compare') }}</a>
            <a href="#ledger">{{ $fcText('ledger') }}</a>
        </div>
    </div>
    <div class="fc-kpis">
        @foreach(['external', 'advances', 'wallet', 'refunds'] as $key)
            <div><span>{{ $fcText($key) }}</span>
                <strong dir="ltr">{{ $key === 'refunds' ? $fcNum($rc[$key]) : $fcMoney($rc[$key]) }}</strong>
                <small>{{ $fcText($key.'_note') }}</small>
            </div>
        @endforeach
    </div>
    <div class="fc-tasks">
        <b>{{ $fcText('current') }}</b>
        @foreach(['bank'=>'bank_transfers', 'refunds'=>'wallet-refunds', 'snapp'=>'snapppay', 'undated'=>'transactions'] as $key => $tab)
            <a class="{{ $fc['queues'][$key] ? 'fc-warn' : '' }}" href="{{ route('admin.'.$tab) }}">{{ $fcText('queue_'.$key) }} <b>{{ $fcNum($fc['queues'][$key]) }}</b></a>
        @endforeach
    </div>
    <details class="fc-panel">
        <summary>{{ $fcText('channels') }}</summary>
        <div class="fc-scroll"><table>
            <thead><tr><th>{{ $fcText('channel') }}</th><th>{{ $fcText('count') }}</th><th>{{ $fcText('gross_native') }}</th><th>{{ $fcText('advance_native') }}</th></tr></thead>
            <tbody>
            @foreach($rc['groups'] as $group)
                <tr>
                    <td><a href="{{ $fcUrl('transactions', ['gateway'=>$group->gateway,'status'=>'paid']) }}">{{ $group->gateway }}</a></td>
                    <td>{{ $fcNum($group->n) }}</td>
                    @foreach(['gross', 'advances'] as $col)
                    <td><bdi dir="ltr">{{ \App\Services\Finance\AccountingMoney::display((int)$group->$col, $group->currency_code) }}</bdi></td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <p>{{ $fcText('snapp_help') }}</p>
        <div class="fc-tasks">
            @foreach(['settled','canceled','reductions','pending'] as $field)
                <span>{{ $fcText('snapp_'.$field) }} <b>{{ $fcNum($rc['snapp']->$field) }}</b></span>
            @endforeach
        </div>
    </details>
    <article id="fc-zarin" class="fc-panel">
        <div class="fc-heading">
            <h3>{{ $fcText('zarinpal') }} · {{ $fcNum($z['count']) }} {{ $fcText('paid') }}</h3>
            <div class="fc-actions">
                <a href="{{ $fcUrl('transactions', ['gateway'=>'zarinpal','status'=>'paid']) }}">{{ $fcText('payments') }}</a>
                <a href="{{ route('admin.bank-reconciliation') }}">{{ $fcText('import') }}</a>
                <a href="{{ $fcSheet('zarinpal') }}">{{ $fcText('list') }} CSV</a>
            </div>
        </div>
        <div class="fc-kpis fc-rail">
            @foreach(['gross','fees','expected','allocated'] as $key)
                <div><span>{{ $fcText('z_'.$key) }}</span><strong dir="ltr">{{ $key === 'allocated' && ! $z['statement_rows'] ? '—' : $fcMoney($z[$key]) }}</strong></div>
            @endforeach
        </div>
        @unless($z['statement_rows'])
            <p class="fc-warn">{{ $fcText('no_bank') }}</p>
        @else
            <p>{{ $fcText('linked') }} <b>{{ $fcNum($z['matched']) }}</b> · {{ $fcText('partial') }} <b>{{ $fcNum($z['partial']) }}</b> · {{ $fcText('open') }} <b>{{ $fcMoney($z['open']) }}</b></p>
        @endunless
        @if($fcChecks)
        <details class="fc-alert">
            <summary>{{ $fcText('fee_check') }} <b>{{ $fcNum($z['fee_review']) }}</b> · {{ $fcText('link_check') }} <b>{{ $fcNum($z['link_review']) }}</b> · {{ $fcText('review_gross') }} <b>{{ $fcMoney($z['review_gross']) }}</b></summary>
            <p>{{ $fcText('fee_help') }}</p>
            <div class="fc-actions">
            @foreach($z['samples'] as $row)
                <a href="{{ $fcUrl('transactions', ['gateway'=>'zarinpal','status'=>'paid','q'=>$row['payment_id']]) }}">#{{ $row['payment_id'] }}</a>
            @endforeach
            </div>
        </details>
        @endif
        <p>{{ $fcText('net_note') }}</p>
        @include('admin.partials.finance-compare', ['mode'=>'zarinpal'])
    </article>
    <div class="fc-columns">
        <article class="fc-panel" id="fc-fx">
            <h3>{{ $fcText('fx') }}</h3>
            <p>{{ $fcText('supplier_note') }}</p>
            <div class="fc-actions">
                <a href="{{ $fcUrl('accounting') }}#new_voucher">{{ $fcText('record') }}</a>
                <a href="{{ $fcUrl('accounting') }}#supplier_debit">{{ $fcText('link_cost') }}</a>
                <a href="{{ $fcSheet('suppliers') }}">{{ $fcText('sources') }} CSV</a>
            </div>
            @if($fc['costs']['buckets'])
            <div class="fc-scroll"><table>
                <thead><tr><th>{{ $fcText('kind') }}</th><th>{{ $fcText('source') }}</th><th>{{ $fcText('original') }}</th><th>{{ $fcText('historical') }}</th></tr></thead>
                <tbody>
                @foreach($fc['costs']['buckets'] as $line)
                <tr>
                    <td>{{ __('finance.'.$line['type']) }}</td><td>{{ __('finance.'.$line['source']) }}</td>
                    <td><bdi dir="ltr">{{ \App\Services\Finance\AccountingMoney::display($line['original'], $line['currency']) }}</bdi></td>
                    <td>{{ $fcNum($line['irt']) }}</td>
                </tr>
                @endforeach
                </tbody>
            </table></div>
            <p>{{ $fcText('amount_note') }}</p>
            @else
            <p class="fc-warn">{{ $fcText('no_costs') }}</p>
            @endif
            @if($fc['costs']['gaps'])
                <p class="fc-warn">{{ $fcText('proof') }} {{ $fcNum($fc['costs']['gaps']) }}
                @foreach($fc['costs']['proof'] as $voucher)
                    <a href="{{ route('admin.accounting.voucher', $voucher) }}">#{{ $voucher }}</a>
                @endforeach</p>
            @endif
            <h4>{{ $fcText('unlinked') }} · {{ $fcNum($fc['costs']['missing']->sum('n')) }}</h4>
            @foreach($fc['costs']['missing'] as $gap)
                <a class="fc-row" href="{{ $fcUrl('finance', ['category'=>$gap->category,'currency'=>$gap->currency_code,'kind'=>'expense']) }}#ledger">
                    <span>{{ \App\Services\Finance\BusinessLedger::categoryLabel($gap->category) }} · {{ $fcNum($gap->n) }}</span>
                    <bdi dir="ltr">{{ \App\Services\Finance\AccountingMoney::display((int) $gap->amount, $gap->currency_code) }}</bdi>
                </a>
            @endforeach
        </article>
        <article class="fc-panel" id="fc-tax">
            <h3>{{ $fcText('tax') }}</h3>
            <p class="{{ $fc['profile'] ? '' : 'fc-warn' }}">{{ $fcText($fc['profile'] ? 'profile' : 'no_profile') }}</p>
            <p>{{ $fcText('tax_note') }}</p>
            <div class="fc-actions">
                <a href="{{ $fcUrl('accounting') }}#tax">{{ $fcText('check_tax') }}</a>
                <a href="{{ $fcSheet('invoices') }}">{{ $fcText('invoice_csv') }} CSV</a>
                <a href="{{ $fcUrl('accounting.bundle') }}">{{ $fcText('evidence') }}</a>
            </div>
            <p>{{ $fcText('issued_note') }}</p>
            @include('admin.partials.finance-compare', ['mode'=>'invoices'])
            <hr>
            <h4>{{ $fcText('trial') }}</h4>
            <p>{{ $fcText('trial_note') }}</p>
            <p class="{{ $fc['broken'] ? 'fc-warn' : '' }}">{{ $fcText('broken') }} <b>{{ $fcNum($fc['broken']) }}</b></p>
            <div class="fc-actions"><a href="{{ $fcSheet('trial') }}">{{ $fcText('trial') }} CSV</a></div>
        </article>
    </div>
    <article id="fc-tax-review" class="fc-panel" data-tax-room
        data-pay="{{ $fcUrl('finance.export',['sheet'=>'zarinpal','preview'=>1]) }}"
        data-bills="{{ $fcUrl('finance.export',['sheet'=>'invoices','preview'=>1]) }}"
        data-period="{{ $fcDate('from') }} — {{ $fcDate('to') }}"
        data-today="{{ now('Asia/Tehran')->toDateString() }}"
        data-run="{{ $fcText('compare') }}" data-error="{{ $fcText('invalid') }}" data-busy="{{ $fcText('busy') }}">
        <h3>{{ $fcText('tax') }} · {{ $fcText('compare') }}</h3>
        <div class="fc-actions"><a href="#fc-tax">{{ $fcText('check_tax') }}</a>
            <a href="{{ $fcUrl('bank-reconciliation') }}">{{ $fcText('bank') }}</a>
            <a href="https://tp.tax.gov.ir/" target="_blank" rel="noopener noreferrer">tp.tax.gov.ir</a>
        </div>
    </article>
</section>
<script src="{{ asset_ver('assets/js/finance-tax-review.js') }}" defer></script>
<script src="{{ asset_ver('assets/js/finance-center.js') }}" defer></script>
