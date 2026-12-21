<?php

namespace App\Services\Marketing;

use App\Models\Customer;
use App\Models\EmailMarketingPreference;
use App\Models\EmailMarketingRecipient;
use App\Models\ExternalEmailConsentReview;
use App\Models\ExternalEmailConsentReviewEvent;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Aggregate admin display only. Never return an audience or authorize delivery. */
final class EmailMarketingOverview
{
    public function __construct(private readonly EmailMarketingPreferences $preferences) {}

    public function counts(): array
    {
        $stats = array_fill_keys(['registered','blocked','external_ready','external_missing_names'], 0);
        $seen = [];
        $linked = [];
        // Process stored addresses first. Registration takes precedence exactly
        // once for a unique active owner, even before the next queue sync.
        foreach (EmailMarketingRecipient::query()->lazyById(250)->chunk(250) as $chunk) {
            $rows = [];
            foreach ($chunk as $recipient) {
                try {
                    $email = $this->preferences->normalizeEmail((string) $recipient->email);
                } catch (DomainException) {
                    $stats['blocked']++;
                    continue;
                }
                $rows[$email][] = $recipient;
                $seen[$email] = true;
            }
            $this->measure($rows, $stats, $linked);
        }
        foreach (Customer::where('status','active')->select('id','email')->lazyById(250)->chunk(250) as $chunk) {
            $rows = [];
            foreach ($chunk as $customer) {
                try {
                    $email = $this->preferences->normalizeEmail((string) $customer->email);
                    if (!isset($seen[$email])) {
                        $rows[$email] = [null];
                        $seen[$email] = true;
                    }
                } catch (DomainException) {
                    continue;
                }
            }
            $this->measure($rows, $stats, $linked);
        }
        $stats['external_missing'] = ExternalEmailConsentReview::whereNotIn('id',
            EmailMarketingRecipient::whereNotNull('review_id')->select('review_id'))
            ->whereIntegerNotInRaw('id', array_keys($linked))->count();

        return $stats;
    }

    private function measure(array $rows, array &$stats, array &$linked): void
    {
        if (!$rows) return;
        $addresses = array_keys($rows);
        $identities = $this->preferences->overviewDigests($addresses);
        $digests = array_unique(array_merge(...array_values($identities)));
        $column = DB::raw('LOWER(TRIM(email))');
        $owners = Customer::whereIn($column, $addresses)->get(['id','email','status','locked_until'])
            ->groupBy(fn ($c) => strtolower(trim((string) $c->email, ' ')));
        $domains = array_map(fn ($a) => substr(strrchr($a,'@'),1), $addresses);
        $suppression = DB::table('crm_suppression')->whereIn($column, $addresses)
            ->orWhereIn(DB::raw('LOWER(TRIM(domain))'), $domains)->get(['email','domain']);
        $denied = [];
        foreach ($suppression as $item) {
            $denied[strtolower(trim((string) $item->email, ' '))] = true;
            $denied['@'.strtolower(trim((string) $item->domain, ' '))] = true;
        }
        foreach (DB::table('outreach_contacts')->whereNotNull('unsubscribed_at')->whereIn($column, $addresses)->pluck('email') as $address) {
            $denied[strtolower(trim($address, ' '))] = true;
        }
        $blocked = $reviews = [];
        foreach (array_chunk($digests, 400) as $part) {
            $blocked += array_flip(EmailMarketingPreference::whereIn('email_digest', $part)
                ->where(fn ($q) => $q->where('state','withdrawn')->orWhereNotNull('withdrawn_at')->orWhereNotNull('suppressed_at'))
                ->pluck('email_digest')->all());
            $reviews += ExternalEmailConsentReview::whereIn('email_digest',$part)->pluck('id','email_digest')->all();
        }
        $ids = array_values($reviews);
        foreach ($rows as $list) {
            foreach ($list as $row) {
                if ($row?->review_id) $ids[] = (int) $row->review_id;
            }
        }
        $latest = ExternalEmailConsentReviewEvent::whereIntegerInRaw('review_id', array_unique($ids))
            ->orderBy('id')->pluck('decision','review_id');
        foreach ($rows as $address => $list) {
            $group = $owners->get($address);
            $owner = $group?->count() === 1 ? $group->first() : null;
            $registration = $owner?->status === 'active';
            $keys = $identities[$address];
            $claims = array_intersect_key($reviews, array_flip($keys));
            foreach ($list as $row) {
                if (!$row && !$registration) continue;
                $review = $registration && $claims ? reset($claims) : $row?->review_id;
                if ($review && $registration) $linked[(int) $review] = true;
                $decision = $review ? $latest->get($review) : null;
                if (count($list) > 1 || count($claims) > 1 || $row?->withdrawn_at || $row?->suppressed_at
                    || ($row && !in_array($row->email_digest,$keys,true))
                    || isset($denied[$address]) || isset($denied[strrchr($address,'@')])
                    || array_intersect_key($blocked, array_flip($keys))
                    || in_array($decision,['rejected','revoked'],true)) {
                    $stats['blocked']++;
                } elseif ($registration && $owner->isActive()) {
                    $stats['registered']++;
                } elseif (!$registration && $row?->basis !== 'registration' && $decision === 'verified') {
                    $stats['external_ready']++;
                    if (!filled($row->full_name)) $stats['external_missing_names']++;
                } else {
                    $stats['blocked']++;
                }
            }
        }
    }
}
