<?php
declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\ExchangeRate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeImmutable;
use DomainException;

/** Non-billable estimates. The caller supplies approved cost components per billable unit. */
final class MessageEstimate
{
    public function __construct(private readonly ExchangeRate $rates) {}

    public function fromSnapshot(array $components, int $units, int $markupBps): array
    {
        $usd = $this->rates->current('USD');
        $eur = $this->rates->current('EUR');
        if (!$usd || !$eur || empty($usd['at']) || $usd['at'] !== ($eur['at'] ?? null)) {
            throw new DomainException('inconsistent_fx');
        }
        $age = time() - (new DateTimeImmutable($usd['at']))->getTimestamp();
        if ($age < 0 || $age > 86400) throw new DomainException('expired_fx');

        return self::calculate($components, $units, $markupBps, $usd['rate_toman'], $eur['rate_toman'])
            + ['fx_at'=>$usd['at'], 'preview_only'=>true];
    }

    public static function calculate(array $components, int $units, int $markupBps, int $usdToman, int $eurToman): array
    {
        if (!$components || min($usdToman,$eurToman,$units) < 1 || $markupBps < 0 || $markupBps > 100000) {
            throw new DomainException('invalid_quote');
        }
        $cost = BigDecimal::zero();
        foreach ($components as $amount) {
            if (!is_string($amount) || !preg_match('/^\d{1,8}(\.\d{1,22})?$/D', $amount)) {
                throw new DomainException('invalid_component');
            }
            $cost = $cost->plus($amount);
        }
        if ($cost->isZero()) throw new DomainException('missing_cost');
        $total = $cost->multipliedBy($units);
        $scaled = $total->multipliedBy(10000 + $markupBps)->multipliedBy($usdToman);
        return [
            'units'=>$units, 'cost_usd'=>(string)$total, 'markup_bps'=>$markupBps,
            'toman'=>(string)$scaled->dividedBy(10000, 0, RoundingMode::Ceiling),
            'eur'=>(string)$scaled->dividedBy(BigDecimal::of($eurToman)->multipliedBy(10000), 2, RoundingMode::Ceiling),
        ];
    }
}
