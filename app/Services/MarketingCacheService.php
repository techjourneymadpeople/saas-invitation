<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class MarketingCacheService
{
    public const VERSION_KEY = 'marketing:cache_version';

    public function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    public function key(string $suffix): string
    {
        return 'marketing:v'.$this->version().':'.$suffix;
    }

    public function invalidateAll(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
    }
}
