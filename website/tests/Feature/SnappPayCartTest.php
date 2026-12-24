<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Services\Payment\SnappPay\SnappPayCart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * سبدِ خریدِ اسنپ‌پی باید **دقیقاً** همان فاکتور را توصیف کند.
 *
 * ═══ چرا این فایل وجود دارد ═══
 *
 * دو خطای این‌جا بی‌صدا پول می‌برند:
 *
 * ۱) **واحد.** تمامِ APIهای اسنپ‌پی ریال می‌گیرند و پولِ ما تومان است. یک
 *    فراموشیِ ضربدر ۱۰ یعنی مشتری یک‌دهم می‌پردازد.
 *
 * ۲) **جمع.** فرمولِ اسنپ‌پی صریح است و اگر جمعِ سبد با فاکتور نخوانَد،
 *    یا درخواست رد می‌شود یا — بدتر — پذیرفته می‌شود و مبلغی غیر از فاکتور
 *    از مشتری می‌گیرد.
 */
class SnappPayCartTest extends TestCase
{
    use RefreshDatabase;

    private function cart(): SnappPayCart
    {
        return app(SnappPayCart::class);
    }

    private function customer(): Customer
    {
        return Customer::create([
            'code'     => 'SN-'.random_int(100000, 999999),
            'email'    => 'sp'.random_int(1, 99999).'@example.com',
            'password' => bcrypt('secret-pass-123'),
            'status'   => 'active',
            'phone'    => '0912'.random_int(1000000, 9999999),
        ]);
    }

    /** @param array<int,array{qty:int,unit:int,discount?:int}> $lines */
    private function invoice(array $lines, int $taxRateBp = 0, int $invoiceDiscount = 0): Invoice
    {
        $inv = Invoice::create([
            'customer_id'   => $this->customer()->id,
            'currency_code' => 'IRT',
            'subtotal'      => 0, 'tax' => 0, 'total' => 0, 'paid' => 0,
            'status'        => 'unpaid', 'issued_at' => now(),
        ]);

        foreach ($lines as $i => $l) {
            $line = $l['qty'] * $l['unit'];
            $disc = $l['discount'] ?? 0;

            InvoiceItem::create([
                'invoice_id'  => $inv->id,
                'title'       => 'ردیف '.($i + 1),
                'quantity'    => $l['qty'],
                'unit_price'  => $l['unit'],
                'line_total'  => $line,
                'discount'    => $disc,
                'tax_rate_bp' => $taxRateBp,
                'tax_amount'  => intdiv(($line - $disc) * $taxRateBp, 10000),
            ]);
        }

        if ($invoiceDiscount > 0) {
            $inv->discount = $invoiceDiscount;
        }

        $inv->recalculateTotals();
        $inv->save();

        return $inv->fresh(['items']);
    }

    private function payment(Invoice $inv): Payment
    {
        return Payment::create([
            'invoice_id'    => $inv->id,
            'customer_id'   => $inv->customer_id,
            'gateway'       => 'snapppay',
            'currency_code' => 'IRT',
            'amount'        => $inv->total,
            'status'        => 'pending',
        ]);
    }

    private function body(Invoice $inv): array
    {
        return $this->cart()->forToken($inv, $this->payment($inv), '09121110000', 'https://servernet.cloud/x');
    }

    // ───────────────────────────── واحد ─────────────────────────────

    public function test_every_amount_is_sent_in_rial_not_toman(): void
    {
        $inv = $this->invoice([['qty' => 1, 'unit' => 1_000_000]], taxRateBp: 1000);
        $body = $this->body($inv);

        // ۱٬۰۰۰٬۰۰۰ تومان = ۱۰٬۰۰۰٬۰۰۰ ریال
        // مالیات داخلِ مبلغِ ردیف: ۱٬۱۰۰٬۰۰۰ تومان = ۱۱٬۰۰۰٬۰۰۰ ریال
        $this->assertSame(11_000_000, $body['cartList'][0]['cartItems'][0]['amount']);
        $this->assertArrayNotHasKey('taxAmount', $body['cartList'][0]);
        $this->assertSame(11_000_000, $body['cartList'][0]['totalAmount']);
        $this->assertSame(11_000_000, $body['amount']);
        $this->assertSame(1_100_000, $inv->total, 'و فاکتور تومانی دست‌نخورده می‌مانَد');
    }

    // ─────────────────────────── فرمولِ اسنپ‌پی ───────────────────────────

    public function test_the_cart_total_is_the_sum_of_tax_inclusive_items(): void
    {
        $inv = $this->invoice([
            ['qty' => 2, 'unit' => 300_000],
            ['qty' => 1, 'unit' => 400_000],
        ], taxRateBp: 1000);

        $body = $this->body($inv);
        $cart = $body['cartList'][0];

        $items = 0;
        foreach ($cart['cartItems'] as $it) {
            $items += $it['count'] * $it['amount'];
        }

        $this->assertSame($items, $cart['totalAmount']);
        $this->assertArrayNotHasKey('taxAmount', $cart);
        $this->assertTrue($cart['isTaxIncluded'], 'اسنپ‌پی: همیشه true');
        $this->assertTrue($cart['isShipmentIncluded'], 'حمل‌ونقل نداریم');
        $this->assertSame(0, $cart['shippingAmount']);
    }

    public function test_a_product_markdown_is_in_the_unit_price_not_a_cart_coupon(): void
    {
        $inv = $this->invoice([['qty' => 1, 'unit' => 1_000_000, 'discount' => 200_000]], taxRateBp: 1000);
        $body = $this->body($inv);

        // ۲۰۰٬۰۰۰ تخفیف + ۲۰٬۰۰۰ سهمِ مالیاتش = ۲۲۰٬۰۰۰ تومان
        $this->assertSame(0, $body['discountAmount']);
        $this->assertSame(8_800_000, $body['cartList'][0]['cartItems'][0]['amount']);
        $this->assertSame(8_800_000, $body['amount']);
        $this->assertSame(
            $body['cartList'][0]['totalAmount'] - $body['discountAmount'],
            $body['amount'],
            'amount = totalAmount − discount − externalSource',
        );
        $this->assertSame(0, $body['externalSourceAmount']);
    }

    /** سبدِ سناریوی تستِ اسنپ‌پی: ۲×۳۷٬۰۰۰ + ۱×۱۸٬۰۰۰ با ۳٬۰۰۰ تخفیف و ۱۰٪ مالیات. */
    public function test_the_certification_demo_cart(): void
    {
        $inv = $this->invoice([
            ['qty' => 2, 'unit' => 37_000],
            ['qty' => 1, 'unit' => 18_000, 'discount' => 3_000],
        ], taxRateBp: 1000);
        $body = $this->body($inv);
        $cart = $body['cartList'][0];

        $this->assertSame(97_900, $inv->total);
        $this->assertSame(979_000, $body['amount']);
        $this->assertSame([407_000, 165_000], array_column($cart['cartItems'], 'amount'));
        $this->assertSame(979_000, $cart['totalAmount']);
        $this->assertSame(0, $body['discountAmount']);
        $this->assertArrayNotHasKey('taxAmount', $cart);
        $this->assertSame(8_900, $inv->tax);
        $this->assertTrue($cart['isShipmentIncluded']);
        $this->assertTrue($cart['isTaxIncluded']);
        $this->assertSame('سرور و میزبانی ابری', $cart['cartItems'][0]['category']);
    }

    public function test_header_coupon_keeps_vat_rounded_up_on_each_invoice_line(): void
    {
        $invoice = $this->invoice(
            array_fill(0, 3, ['qty' => 1, 'unit' => 100_006]),
            taxRateBp: 1000,
            invoiceDiscount: 1,
        );
        // Billing rounded 10,000.6 to 10,001 toman on each of the three lines.
        foreach ($invoice->items as $item) {
            $item->tax_amount = 10_001;
            $item->save();
        }
        $invoice->recalculateTotals();
        $invoice->save();

        $this->assertSame(330_020, $invoice->total);
        $token = $this->body($invoice);
        $update = $this->cart()->forUpdate($invoice, 'test-token');

        foreach ([$token, $update] as $body) {
            $cart = $body['cartList'][0];
            $this->assertSame([1_100_070, 1_100_070, 1_100_070], array_column($cart['cartItems'], 'amount'));
            $this->assertSame(3_300_210, $cart['totalAmount']);
            $this->assertSame(10, $body['discountAmount']);
            $this->assertSame(3_300_200, $body['amount']);
            $this->assertArrayNotHasKey('taxAmount', $cart);
        }
    }

    /** 🔴 مبلغِ نهایی باید مو‌به‌مو با فاکتور یکی باشد. */
    public function test_the_order_amount_equals_the_invoice_total(): void
    {
        foreach ([
            [[['qty' => 1, 'unit' => 500_000]], 0, 0],
            [[['qty' => 3, 'unit' => 250_000]], 1000, 0],
            [[['qty' => 2, 'unit' => 400_000, 'discount' => 100_000]], 1000, 0],
            [[['qty' => 1, 'unit' => 900_000]], 900, 150_000],
        ] as [$lines, $rate, $invDiscount]) {
            $inv = $this->invoice($lines, taxRateBp: $rate, invoiceDiscount: $invDiscount);
            $body = $this->body($inv);

            $this->assertSame(
                $inv->total * 10,
                $body['amount'],
                'فاکتور '.$inv->number.' — مبلغِ سبد باید ریالِ همان total باشد',
            );
        }
    }

    // ───────────────────────────── گاردها ─────────────────────────────

    /**
     * ⚠️ اگر صادرکننده‌ای `line_total` را چیزی جز `qty × unit` بگذارد، سبد
     * فاکتور را غلط توصیف می‌کند حتی اگر جمعِ کل تصادفاً درست دربیاید.
     */
    public function test_it_refuses_a_cart_whose_lines_do_not_add_up(): void
    {
        $inv = $this->invoice([['qty' => 1, 'unit' => 100_000]]);

        // line_total دستکاری می‌شود بدونِ آنکه unit_price عوض شود
        $inv->items()->first()->forceFill(['line_total' => 250_000])->save();
        $inv->refresh();
        $inv->recalculateTotals();
        $inv->save();

        $this->expectException(\RuntimeException::class);
        $this->body($inv->fresh(['items']));
    }

    public function test_it_refuses_a_cart_that_does_not_match_the_invoice_total(): void
    {
        $inv = $this->invoice([['qty' => 1, 'unit' => 100_000]]);

        // total دستی خراب می‌شود — چیزی که هیچ مسیرِ سالمی نمی‌سازد
        $inv->forceFill(['total' => 999_999])->save();

        $this->expectException(\RuntimeException::class);
        $this->body($inv->fresh(['items']));
    }

    public function test_it_refuses_an_invoice_with_no_lines(): void
    {
        $inv = Invoice::create([
            'customer_id'   => $this->customer()->id,
            'currency_code' => 'IRT',
            'subtotal'      => 0, 'tax' => 0, 'total' => 0, 'paid' => 0,
            'status'        => 'unpaid', 'issued_at' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->body($inv);
    }

    // ─────────────────────────── شناسهٔ تراکنش ───────────────────────────

    /** مستندات: بین ۵ تا ۱۰ کاراکتر، و برای بیش از ۱۰ رقم حتماً یک حرف. */
    public function test_the_transaction_id_fits_snapppays_format(): void
    {
        $inv = $this->invoice([['qty' => 1, 'unit' => 100_000]]);

        foreach ([1, 42, 999_999, 2_000_000_000] as $id) {
            $p = $this->payment($inv);
            $p->forceFill(['id' => $id])->save();

            $tid = $this->cart()->transactionId($p);

            $this->assertGreaterThanOrEqual(5, strlen($tid), "شناسهٔ «{$tid}» کوتاه است");
            $this->assertLessThanOrEqual(10, strlen($tid), "شناسهٔ «{$tid}» بلند است");
            $this->assertMatchesRegularExpression('/[A-Z]/', $tid, 'باید حرف داشته باشد');
        }
    }

    public function test_two_payments_never_share_a_transaction_id(): void
    {
        $inv = $this->invoice([['qty' => 1, 'unit' => 100_000]]);

        $a = $this->cart()->transactionId($this->payment($inv));
        $b = $this->cart()->transactionId($this->payment($inv));

        $this->assertNotSame($a, $b, 'هر تلاشِ پرداخت شناسهٔ خودش را می‌گیرد');
    }

    // ───────────────────────────── موبایل ─────────────────────────────

    public function test_every_mobile_shape_becomes_one(): void
    {
        foreach (['09121110000', '9121110000', '989121110000', '+98 912 111 0000', '۰۹۱۲۱۱۱۰۰۰۰'] as $raw) {
            $this->assertSame('09121110000', $this->cart()->normalizeMobile($raw), "ورودی: {$raw}");
        }
    }

    /** 🔴 اسنپ‌پی `09…` را رد کرد: «الگوی \+98\d{10}». بدنه باید `+98` بفرستد. */
    public function test_the_api_gets_the_plus98_shape(): void
    {
        foreach (['09121110000', '+98 912 111 0000', '۰۹۱۲۱۱۱۰۰۰۰'] as $raw) {
            $this->assertMatchesRegularExpression('/^\+98\d{10}$/', $this->cart()->forSnappPay($raw), "ورودی: {$raw}");
        }
    }
}
