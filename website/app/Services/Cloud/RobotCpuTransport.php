<?php

namespace App\Services\Cloud;

use App\Models\CloudProviderOperation;

/** Restricted transport for the paid CPU journal. No public raw write method. */
trait RobotCpuTransport
{
    private function cpuPath(string $ref): string
    {
        if (! RobotCpuOrders::supported($ref)) {
            throw new \InvalidArgumentException('Unsupported Robot CPU offer.');
        }

        return str_starts_with($ref, 'market-') ? '/order/server_market/transaction' : '/order/server/transaction';
    }

    /** Test-only. Construct a new request, never merge caller-provided fields. */
    public function testCpuOffer(string $ref, string $location, string $distribution): array
    {
        if (! app()->runningInConsole()) {
            return ['ok' => false, 'status' => 0];
        }
        $r = $this->req('POST', $this->cpuPath($ref), RobotCpuOrders::requestFor(
            $ref, $location, $distribution, RobotCpuOrders::temporaryPassword()
        ) + ['test' => 'true']);

        return [
            'ok' => $r['ok'] && in_array($r['status'], [200, 201], true)
                && ! isset($r['body']['error']) && is_array($r['body']),
            'status' => (int) $r['status'],
        ];
    }

    /** Each side effect consumes a durable one-shot claim before the network call. */
    private function cpuClaim(CloudProviderOperation $op, string $from, string $to): bool
    {
        if (! $op->exists || \Illuminate\Support\Facades\DB::transactionLevel() !== 0) {
            return false;
        }
        $op->refresh();
        return $op->state === $from && $op->provider === 'hetzner-robot' && $op->action === 'cpu_create'
            && ($op->payload['account'] ?? '') === $this->accountFingerprint()
            && app(RobotCpuOrders::class)->authorized($op)
            && CloudProviderOperation::whereKey($op->id)->where('state', $from)->update(['state' => $to]) === 1;
    }

    public function submitCpuOffer(CloudProviderOperation $op): ?string
    {
        if (! $this->cpuClaim($op, 'prepared', 'submitting')) {
            return null;
        }
        $p = $op->payload;
        $r = $this->req('POST', $this->cpuPath($p['ref']), RobotCpuOrders::requestFor(
            $p['ref'], $p['location'], $p['distribution'], $p['secret']
        ));
        $id = $r['body']['transaction']['id'] ?? null;

        return $r['ok'] && $r['status'] === 201 && is_string($id)
            && preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{4,100}\z/D', $id) ? $id : null;
    }

    public function cpuReceipt(string $ref, string $task): ?array
    {
        if (! preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{4,100}\z/D', $task)) {
            return null;
        }
        $r = $this->req('GET', $this->cpuPath($ref).'/'.$task);

        return $r['ok'] && is_array($r['body']['transaction'] ?? null) ? $r['body']['transaction'] : null;
    }

    public function cpuBootLast(string $number, bool $rescue): ?array
    {
        if (! $rescue) {
            return $this->cpuLinux($number, true);
        }
        if (! preg_match('/\A[1-9][0-9]{0,17}\z/D', $number)) {
            return null;
        }
        $r = $this->req('GET', '/boot/'.$number.'/rescue/last');

        return $r['ok'] && is_array($r['body']['rescue'] ?? null) ? $r['body']['rescue'] : null;
    }

    public function cpuLinux(string $number, bool $last): ?array
    {
        if (! preg_match('/\A[1-9][0-9]{0,17}\z/D', $number)) {
            return null;
        }
        $r = $this->req('GET', '/boot/'.$number.'/linux'.($last ? '/last' : ''));

        return $r['ok'] && is_array($r['body']['linux'] ?? null) ? $r['body']['linux'] : null;
    }

    public function installCpuLinux(CloudProviderOperation $op): ?array
    {
        if (! $this->cpuClaim($op, 'install_prepared', 'install_sent')) {
            return null;
        }
        $r = $this->req('POST', '/boot/'.$op->resource_ref.'/linux', [
            'dist' => $op->payload['image_ref'], 'lang' => 'en',
        ]);

        return $r['ok'] && is_array($r['body']['linux'] ?? null) ? $r['body']['linux'] : null;
    }

    public function startCpuLinux(CloudProviderOperation $op): bool
    {
        if (! $this->cpuClaim($op, 'reset_prepared', 'reset_sent')) {
            return false;
        }
        $r = $this->req('POST', '/reset/'.$op->resource_ref, ['type' => 'hw']);

        return $r['ok'];
    }
}
