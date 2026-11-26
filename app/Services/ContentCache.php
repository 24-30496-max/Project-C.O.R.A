<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/** Public content is cached for speed. Admin edits call flush() so changes appear immediately. */
class ContentCache
{
    public const KEYS = ['home.articles', 'faqs.published', 'testimonials.approved', 'articles.categories'];

    public static function flush(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }
    }
}
