<?php

namespace Dashifen\Caching\Caches;

use DateInterval;
use Dashifen\Caching\Caches\Abstracts\AbstractCache;

/**
 * The array cache stores information in memory for the length of one HTTP
 * response.  This means it doesn't really use TTL's or expiration, since it
 * all expires when the response is sent.  This makes it useful for storing
 * information that's expensive to compute, and we don't want to spend the time
 * to do so more than ones per request.
 */
class ArrayCache extends AbstractCache
{
  /**
   * The array cache constructor sets the cache property by promotion.  This
   * allows the calling scope to send us an array that should already be
   * considered a part of the cache.
   */
  public function __construct(protected array $cache = []) {}
  
  /**
   * Retrieves a value from the cache.
   *
   * @param string $key
   * @param mixed  $default
   *
   * @return mixed
   */
  protected function retrieve(string $key, mixed $default): mixed
  {
    return $this->cache[$key] ?? $default;
  }
  
  /**
   * Stores information in the cache with an optional time-to-live.
   *
   * @param string                $key
   * @param mixed                 $value
   * @param DateInterval|int|null $ttl
   *
   * @return bool
   */
  protected function store(string $key, mixed $value, DateInterval|int|null $ttl): bool
  {
    $this->cache[$key] = $value;
    return true;
  }
  
  /**
   * Removes the information at $key in the cache.
   *
   * @param string $key
   *
   * @return bool
   */
  protected function remove(string $key): bool
  {
    unset($this->cache[$key]);
    return true;
  }
  
  /**
   * Wipes clean the entire cache's keys.
   *
   * @return bool
   */
  public function clear(): bool
  {
    $this->cache = [];
    return true;
  }
  
  /**
   * Checks for $key in the cache.
   *
   * @param string $key
   *
   * @return bool
   */
  protected function check(string $key): bool
  {
    return isset($this->cache[$key]);
  }
}
