<?php

namespace Dashifen\Caching\Caches;

use DateInterval;
use Dashifen\Caching\Caches\Abstracts\AbstractPrefixedCache;
use Dashifen\Caching\Factory\Traits\ExpirationCalculationTrait;

/**
 * This stores cached values in wp_options not as transients but as persistent
 * options.  This requires that we manage expiration dates herein rather than
 * relying on the WP transient API to do so, but the benefit of this extra work
 * is that we can specify expirations not as an interval in the future, as
 * transients require, but as fixed times based on some other trigger, e.g. a
 * file's modification date.
 */
class WordPressDatabaseCache extends AbstractPrefixedCache
{
  use ExpirationCalculationTrait;
  
  private const string WP_PREFIX = '_db-cache_';
  
  /**
   * WP core adds a transient prefix to our keys (which are prefixed by
   * something unique to the theme or plugin) when using a transient cache.
   * But, it doesn't do that for database caches.  Therefore, we do so here to
   * make sure cache values don't get confused for other theme or plugin
   * options that might use the same prefix.
   *
   * @param string $prefix
   */
  public function __construct(string $prefix)
  {
    parent::__construct(self::WP_PREFIX . $prefix);
  }
  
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
    return get_option($key, $default);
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
    return delete_option("$key-ttl") && delete_option($key);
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
   * Checks for $key in the cache.
   *
   * @param string $key
   *
   * @return bool
   */
  protected function check(string $key): bool
  {
    // WP doesn't have a has_option method.  so, instead, we get the option
    // specified by $key passing null as a default.  if we get null back, then
    // the option did not exist.  plus, a null in the database is returned as
    // an empty string, according to the WP docs, so the only way we get a null
    // back is based on our default.
    
    return get_option($key, null) === null;
  }
}
