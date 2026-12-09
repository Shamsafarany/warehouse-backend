<?php

namespace App\Domains\Catalog\Infrastructure\Cache;

use App\Domains\Catalog\Infrastructure\Services\CatalogLoggerService;
use Closure;
use Illuminate\Support\Facades\Cache;

class CatalogCache
{
    private const TTL_SECONDS = 600;

    public static function products(int $page, Closure $query): mixed
    {
        return self::remember('products', $page, $query);
    }

    public static function categories(int $page, Closure $query): mixed
    {
        return self::remember('categories', $page, $query);
    }

    public static function forgetProducts(): void
    {
        self::forget('products');
    }

    public static function forgetCategories(): void
    {
        self::forget('categories');
    }

    private static function remember(string $name, int $page, Closure $query): mixed
    {
        $version = Cache::rememberForever("catalog.{$name}.version", fn () => microtime(true));
        $key = "catalog.{$name}.{$version}.page.{$page}";
        $missed = false;

        $result = Cache::remember($key, self::TTL_SECONDS, function () use ($query, &$missed) {
            $missed = true;

            return $query();
        });

        app(CatalogLoggerService::class)->logCacheActivity(
            $missed ? 'Miss, loaded from database and stored' : 'Hit, served from cache',
            $name,
            ['page' => $page, 'key' => $key]
        );

        return $result;
    }

    private static function forget(string $name): void
    {
        Cache::forever("catalog.{$name}.version", microtime(true));

        app(CatalogLoggerService::class)->logCacheActivity('Cleared, every page will reload from database', $name);
    }
}
