<?php

declare(strict_types=1);

namespace PHPageBuilder\Contracts\Cache;

use DateTimeImmutable;
use PHPageBuilder\ValueObjects\Cache\CacheEntry;
use PHPageBuilder\ValueObjects\Cache\CacheMetadata;
use PHPageBuilder\Exceptions\Cache\InvalidCachePathException;
use PHPageBuilder\Exceptions\Cache\CacheStorageException;

/**
 * CacheManagerInterface
 *
 * Advanced caching abstraction for PHPageBuilder.
 *
 * Features:
 * - Cache storage and retrieval
 * - TTL and expiration management
 * - Cache tagging and invalidation
 * - Route-based invalidation
 * - Cache locking
 * - Cache warm-up
 * - Cache statistics
 * - Garbage collection
 * - Batch operations
 * - Cache versioning
 * - Storage validation
 * - Driver abstraction
 */
interface CacheManagerInterface
{
    /**
     * Retrieve a cache entry.
     */
    public function fetch(string $relativeUrl): ?CacheEntry;

    /**
     * Store content in cache.
     *
     * Implementations should use atomic writes where possible.
     *
     * @throws CacheStorageException
     * @throws InvalidCachePathException
     */
    public function save(
        string $relativeUrl,
        string $content,
        ?CacheMetadata $metadata = null
    ): bool;

    /**
     * Check whether a valid cache entry exists.
     */
    public function has(string $relativeUrl): bool;

    /**
     * Delete a cache entry.
     */
    public function delete(string $relativeUrl): bool;

    /**
     * Delete multiple cache entries.
     *
     * @param array<string> $relativeUrls
     * @return int Number of deleted entries.
     */
    public function deleteMany(array $relativeUrls): int;

    /**
     * Clear all cache entries.
     */
    public function flush(): bool;

    /**
     * Resolve absolute cache storage path.
     */
    public function resolvePath(string $relativeUrl): string;

    /**
     * Resolve relative cache storage path.
     */
    public function resolveRelativePath(string $relativeUrl): string;

    /**
     * Validate a cache path against storage restrictions.
     *
     * @throws InvalidCachePathException
     */
    public function validatePath(string $cachePath): bool;

    /**
     * Invalidate all cache variants associated with a route.
     *
     * Supports route patterns and wildcard matching.
     */
    public function invalidateRoute(string $routePattern): int;

    /**
     * Invalidate cache entries associated with tags.
     *
     * @param array<string> $tags
     */
    public function invalidateTags(array $tags): int;

    /**
     * Retrieve cache metadata.
     */
    public function getMetadata(string $relativeUrl): ?CacheMetadata;

    /**
     * Update cache expiration.
     */
    public function touch(
        string $relativeUrl,
        DateTimeImmutable $expirationDate
    ): bool;

    /**
     * Retrieve remaining cache lifetime.
     */
    public function getTtl(string $relativeUrl): ?int;

    /**
     * Determine whether an entry has expired.
     */
    public function isStale(string $relativeUrl): bool;

    /**
     * Get cache statistics.
     *
     * Suggested statistics:
     * - hits
     * - misses
     * - writes
     * - deletes
     * - entries
     * - expired_entries
     * - total_size
     * - hit_ratio
     *
     * @return array<string, mixed>
     */
    public function getStatistics(): array;

    /**
     * Reset cache statistics.
     */
    public function resetStatistics(): void;

    /**
     * Remove expired cache entries.
     *
     * @return int Number of deleted entries.
     */
    public function garbageCollect(): int;

    /**
     * Warm up cache for multiple routes.
     *
     * Implementations may dispatch jobs asynchronously.
     *
     * @param array<string> $routes
     */
    public function warmUp(array $routes): void;

    /**
     * Warm up a single route.
     */
    public function warmUpRoute(string $route): bool;

    /**
     * Acquire a cache lock.
     *
     * @param string $relativeUrl
     */
    public function lock(string $relativeUrl): bool;

    /**
     * Release a cache lock.
     */
    public function unlock(string $relativeUrl): bool;

    /**
     * Check whether a cache entry is locked.
     */
    public function isLocked(string $relativeUrl): bool;

    /**
     * Invalidate all entries.
     *
     * Alias for flush().
     */
    public function clear(): bool;

    /**
     * Check whether a cache entry is stale.
     */
    public function isStaleEntry(string $relativeUrl): bool;

    /**
     * Retrieve cache driver name.
     *
     * Examples:
     * - file
     * - redis
     * - memory
     */
    public function getDriverName(): string;

    /**
     * Retrieve cache storage directory.
     */
    public function getStoragePath(): string;

    /**
     * Retrieve current cache version.
     */
    public function getVersion(): string;

    /**
     * Update cache version.
     *
     * Version changes should invalidate incompatible entries.
     */
    public function setVersion(string $version): bool;

    /**
     * Check whether an entry belongs to the current cache version.
     */
    public function isVersionValid(string $relativeUrl): bool;

    /**
     * Get the number of stored cache entries.
     */
    public function count(): int;

    /**
     * Get the total cache storage size in bytes.
     */
    public function getStorageSize(): int;

    /**
     * Get all cache keys.
     *
     * @return array<string>
     */
    public function getKeys(): array;

    /**
     * Check whether the cache storage is accessible.
     */
    public function isAvailable(): bool;

    /**
     * Verify cache storage integrity.
     *
     * @return array{
     *     valid: bool,
     *     checked: int,
     *     invalid: int,
     *     errors: array<string>
     * }
     */
    public function validateStorage(): array;
}
