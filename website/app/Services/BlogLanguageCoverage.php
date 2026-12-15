<?php

namespace App\Services;

use App\Models\Post;

final class BlogLanguageCoverage
{
    /** Use actual rows. Post::tr() intentionally falls back to another locale. */
    public static function missing(Post $post): array
    {
        $seen = [];
        $missing = [];
        foreach (array_keys(EditorialTranslator::LANGUAGES) as $locale) {
            $row = $post->translations->firstWhere('locale', $locale);
            $title = self::plain($row?->title);
            $body = self::plain($row?->content);
            if ($title === '' || $body === '' || isset($seen[$body])) {
                $missing[] = $locale;
            } else {
                $seen[$body] = true;
            }
        }

        return $missing;
    }

    private static function plain(?string $text): string
    {
        return trim(preg_replace('/[\s\p{Z}\p{Cf}]+/u', ' ',
            html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
