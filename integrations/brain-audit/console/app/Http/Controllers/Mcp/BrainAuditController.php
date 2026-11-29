<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mcp;

use App\Models\Setting;
use App\Services\Mcp\AdminAccess;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class BrainAuditController
{
    private const STATUSES = ['approved','completed','executing','pending','unknown','failed','denied','expired'];
    private const CATEGORIES = ['support','proxmox','application','other'];

    public function __invoke(Request $request): JsonResponse
    {
        $sha = config('servernet_brain_audit.sha256');
        $host = config('servernet_brain_audit.host');
        $first = self::date(config('servernet_brain_audit.first_date'));
        $proxmox = config('servernet_brain_audit.proxmox_target');
        $application = config('servernet_brain_audit.application_target');
        if (!is_string($host) || $host === '' || $request->getHost() !== $host || !$first
            || !self::target($proxmox) || !self::target($application) || $proxmox === $application
            || !is_string($sha)
            || !preg_match('/\A[0-9a-f]{64}\z/', $sha)) {
            return self::json(['error' => 'unavailable'], 404);
        }
        $token = $request->bearerToken();
        if (!is_string($token) || !preg_match('/\A[0-9a-f]{64}\z/', $token)
            || !hash_equals($sha, hash('sha256', $token))) {
            return self::json(['error' => 'unauthorized'], 401);
        }

        $from = self::date($request->query('from'));
        $to = self::date($request->query('to'));
        $utc = new DateTimeZone('UTC');
        if (!$from || !$to || $from >= $to || $from->diff($to)->days > 14
            || $from < $first || $to > new DateTimeImmutable('tomorrow', $utc)) {
            return self::json(['error' => 'invalid_date_range'], 422);
        }

        $owner = filter_var(Setting::get('mcp_admin_owner_user_id', '0'), FILTER_VALIDATE_INT);
        if (!$owner || $owner < 1 || !AdminAccess::enabled() || config('app.timezone') !== 'UTC') {
            return self::json(['error' => 'unavailable'], 503);
        }

        // Do not select or decrypt any command, result, user or ticket text.
        $category = "CASE WHEN target LIKE 'ticket:%' THEN 'support' WHEN target = ? THEN 'proxmox' WHEN target = ? THEN 'application' ELSE 'other' END";
        $rows = DB::table('mcp_admin_actions')
            ->where('user_id', $owner)
            ->where('created_at', '>=', $from->format('Y-m-d H:i:s'))
            ->where('created_at', '<', $to->format('Y-m-d H:i:s'))
            ->whereIn('status', self::STATUSES)
            ->selectRaw("DATE(created_at) AS day, $category AS kind, status, COUNT(*) AS total", [$proxmox, $application])
            ->groupBy('day','kind','status')->orderBy('day')->orderBy('kind')->orderBy('status')->get();
        $counts = [];
        foreach ($rows as $row) {
            if (!self::date($row->day) || !in_array($row->kind, self::CATEGORIES, true)
                || !in_array($row->status, self::STATUSES, true) || (int) $row->total < 1) {
                return self::json(['error' => 'invalid_source'], 503);
            }
            $counts[] = ['day'=>$row->day,'category'=>$row->kind,'state'=>$row->status,'count'=>(int) $row->total];
        }
        return self::json(['version'=>1,'timezone'=>'UTC','from'=>$from->format('Y-m-d'),
            'to'=>$to->format('Y-m-d'),'counts'=>$counts]);
    }

    private static function date(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    private static function target(mixed $value): bool
    {
        return is_string($value) && (bool) preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}\z/', $value);
    }

    private static function json(array $value, int $status = 200): JsonResponse
    {
        return response()->json($value, $status, ['Cache-Control'=>'private, no-store',
            'Vary'=>'Authorization','X-Content-Type-Options'=>'nosniff']);
    }
}
