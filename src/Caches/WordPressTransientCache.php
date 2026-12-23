<?php

namespace Dashifen\Caching\Caches;

use DateInterval;
use Dashifen\Caching\CacheException;
use Psr\SimpleCache\InvalidArgumentException;
use Dashifen\Caching\Caches\Abstracts\AbstractPrefixedCache;
use Dashifen\Caching\Factory\Traits\ExpirationCalculationTrait;

/**
 * The transient cache stores cached values using WP transients.  This is less
 * performant than the ArrayCache, but it does mean that values will persist
 * longer than one HTTP response.
 */
class WordPressTransientCache extends AbstractPrefixedCache
{
  use ExpirationCalculationTrait;
  
  /**
   * Adds, to our parent's validation, a check on the key's length.
   *
   * @param string $key
   *
   * @return true
   * @throws InvalidArgumentException
   * @link https://www.php-fig.org/psr/psr-16
   */
  protected function validateKey(string $key): true
  {
    // the WP transient docs note that transient keys must be less than 172
    // characters because of the additional prefix that WP core adds to their
    // keys.  we add that to our validity check here.
    
    $length = strlen($key);
    
    if ($length > 172) {
      $excess = $length - 172;
      throw new CacheException("$key is too long; remove $excess characters",
        CacheException::INVALID_KEY);
    }
    
    return parent::validateKey($key);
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
    // get_transient returns false when the transient doesn't exist or
    // doesn't have a value.  we're going to call those cache misses, and
    // PSR-16 tells us to return nulls in those cases.  plus, WP core treats
    // nulls as empty strings, so misses should be the only time a null gets
    // returned here.
    
    return ($value = get_transient($key)) === false ? null : $value;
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
    // set_transient returns false when the value is not changed.  but, it's
    // possible that it had $value already and all we've done is updated the
    // expiration.  so, if set_transient returns false, we'll immediately get
    // its value and see if it matches $value.  if so, the comparison will
    // evaluate to true.  only if we can't set it and, when we get it, there's
    // no match will it evaluate to false.
    
    return set_transient($key, $value, $this->calculateExpiration($ttl))
      || get_transient($key) === $value;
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
    return delete_transient($key);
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
    return parent::clear('_transient_');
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
    // WP doesn't have a "has_transient" method, so we just use get_transient
    // and send in a null default value.  as long as we get back something
    // other than null, we're good to go.  and, the WP docs tell us that a null
    // value in the database is retrieved as an empty string, so only our
    // default null will ever match.
    
    return get_transient($key) !== false;
  }
}
