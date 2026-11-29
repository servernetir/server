<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;
use InvalidArgumentException;

/**
 * Opt-in language for reviewed, display-only customer copy on an existing route.
 * The result is for explicit translation calls, not app()->setLocale(), route
 * generation, Customer::locale, notification delivery, or admin preferences.
 */
final class CustomerDisplayLocale
{
    private const DISPLAY_LANGUAGES = ['fa', 'en', 'tr', 'ru', 'az'];

    // Keep this frozen until the separate transactional locale review passes.
    private const EXISTING_ROUTE_LANGUAGES = ['fa', 'en', 'tr'];

    /** Parse one explicit preference, not an Accept-Language header or a region. */
    public static function preference(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $locale = strtolower(trim($value, " \t"));

        return in_array($locale, self::DISPLAY_LANGUAGES, true) ? $locale : null;
    }

    /**
     * Callers own the per-surface copy review and must keep the existing locale
     * for session, URL, money, legal, eligibility and account state decisions.
     * A missing string falls back to the existing language for the whole surface.
     *
     * @param list<string> $reviewedLocales Deployment-controlled display locales for this surface.
     * @param list<string> $messageKeys All explicit translation keys shown on this surface.
     */
    public static function resolveForSurface(
        mixed $preference,
        string $baseRouteLocale,
        array $reviewedLocales,
        array $messageKeys,
    ): string {
        if (! in_array($baseRouteLocale, self::EXISTING_ROUTE_LANGUAGES, true)) {
            throw new InvalidArgumentException('A supported existing customer route locale is required.');
        }

        $locale = self::preference($preference);
        if ($locale === null || $locale === $baseRouteLocale || $messageKeys === []
            || ! in_array($locale, $reviewedLocales, true)) {
            return $baseRouteLocale;
        }

        foreach ($messageKeys as $key) {
            if (! is_string($key) || trim($key) === '') {
                return $baseRouteLocale;
            }

            $message = Lang::get($key, [], $locale, fallback: false);
            if (! is_string($message) || trim($message) === '' || $message === $key) {
                return $baseRouteLocale;
            }
        }

        return $locale;
    }
}
