<?php

namespace Dashifen\Caching\Caches;

use DateInterval;
use Dashifen\Caching\CacheException;
use Dashifen\Caching\Caches\Abstracts\AbstractPrefixedCache;

/**
 * This stores cached values in wp_options not as transients but as persistent
 * options.  This requires that we manage expiration dates herein rather than
 * relying on the WP transient API to do so, but the benefit of this extra work
 * is that we can specify expirations not as an interval in the future, as
 * transients require, but as fixed times based on some other trigger, e.g. if
 * a file has been modified, then a cached value has expired.
 */
class WordPressDatabaseCache extends AbstractPrefixedCache
{
  public const string WP_PREFIX = '_db-cache_';
  
  /**
   * WP core adds a transient prefix to our keys (which are prefixed by
   * something unique to the theme or plugin) when using a transient cache.
   * But, it doesn't do that for database caches.  Therefore, we do so here to
   * make sure cache values don't get confused for other theme or plugin
   * options that might use the same prefix.
   *
   * @param string $prefix
   *
   * @throws CacheException
   */
  public function __construct(string $prefix)
  {
    parent::__construct(self::WP_PREFIX . $prefix);
  }
  
  /**
   * Retrieves a value from the cache.
   *
   * @param string   $key
   * @param mixed    $default
   * @param int|null $limit
   *
   * @return mixed
   */
  protected function retrieve(string $key, mixed $default, ?int $limit = 0): mixed
  {
    // the check method below handles the logic related to our limit.  so,
    // we'll call it first and if it returns true, return the option value or
    // $default as needed.  check may also run get_option for this key, but if
    // so, WP will have it in its object cache; we won't have to hit the
    // database again.
    
    return $this->check($key, $limit)
      ? get_option($key)
      : $default;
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
    $expiration = $this->calculateExpiration($ttl);
    $success = update_option("$key-expiration", $expiration, false)
      && update_option($key, $value, false);
    
    // the update_option method returns false if the value is not changed by
    // our update.  if $success is true, then both updates returned true, and
    // we're good to go.  otherwise, we'll get the values back out of the db
    // and see if they match what we wanted them to be.  that'll prove success
    // one way or the other.
    
    return $success || (get_option("$key-expiration") === $expiration
      && get_option($key) === $value);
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
    return delete_option("$key-expiration") && delete_option($key);
  }
  
  /**
   * Wipes clean the entire cache's keys.
   *
   * @param string|null $wpPrefix
   *
   * @return bool
   */
  public function clear(?string $wpPrefix = null): bool
  {
    return parent::clear(self::WP_PREFIX);
  }
  
  /**
   * Checks for $key in the cache and returns true when found.
   *
   * @param string   $key
   * @param int|null $limit
   *
   * @return bool
   */
  protected function check(string $key, ?int $limit = null): bool
  {
    // if the limit isn't null, then we want to see if the one stored in the
    // database for this key is greater than the provided timestamp.  if so,
    // then it has expired.  we'll both delete the information from the
    // database (to save on storage) and return false.

    if ($limit !== null && get_option("$key-expiration", 0) > $limit) {
      $this->remove($key);
      return false;
    }
    
    // if we're still here, then either $limit was null or the data in the
    // database hasn't expired.  either way, because there's no has_option WP
    // function, we'll get our option with a null default.  the WPDB returns
    // null DB values as empty strings, so the way we get a null back is if
    // $key doesn't exist.
    
    return get_option($key, null) !== null;
  }
}
