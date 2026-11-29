<?php

namespace App\Support;

/** Public navigation only; this does not check availability, eligibility or prices. */
final class PublicDomainNavigation
{
    public static function searchTerm(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 480) {
            return null;
        }
        $value = trim($value);

        return mb_strlen($value) <= 120
            && preg_match('/\A[\p{L}\p{N}]+(?:-+[\p{L}\p{N}]+)*(?:\.[\p{L}\p{N}]+(?:-+[\p{L}\p{N}]+)*)*\z/u', $value) === 1
            ? $value : null;
    }

    public static function transferDomain(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 253) {
            return null;
        }
        $value = strtolower(trim($value));

        return str_contains($value, '.') && ! str_ends_with($value, '.')
            && filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            ? $value : null;
    }

    /** @param array<string, string> $urls URLs for exact equivalents, without query parameters. */
    public static function searchLinks(array $urls, mixed $value): array
    {
        $term = self::searchTerm($value);

        return $term === null ? $urls
            : array_map(static fn (string $url) => $url.'?q='.rawurlencode($term), $urls);
    }
}
