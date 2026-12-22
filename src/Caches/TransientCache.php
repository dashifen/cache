<?php

namespace Dashifen\Caching\Caches;

use DateTime;
use DateInterval;
use DateMalformedStringException;
use Dashifen\Caching\CacheException;
use Psr\SimpleCache\InvalidArgumentException;

/**
 * The transient cache stores cached values using WP transients.  This is less
 * performant than the ArrayCache, but it does mean that values will persist
 * longer than one HTTP response.
 */
class TransientCache extends AbstractCache
{
  private const int WP_TRANSIENT_KEY_LENGTH = 172;
  
  /**
   * The database cache constructor takes a prefix that uniquely identifies
   * keys that it caches. All keys referenced in methods below are assumed to
   * begin with that prefix and Exceptions will be thrown if they don't.  We
   * can't add the prefix to them herein because it could create an invalid
   * key if we do so.
   *
   * @param string $prefix
   */
  public function __construct(protected(set) string $prefix) {}
  
  /**
   * Validates $key based on the PSR-16 specification.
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
    
    parent::validateKey($key);
    
    if (strlen($key) > self::WP_TRANSIENT_KEY_LENGTH) {
      throw new CacheException("$key is too long", CacheException::INVALID_KEY);
    }
    
    return true;
  }
  
  /**
   * Retrieves a value from the cache.
   *
   * @param string $key
   * @param mixed  $default
   *
   * @return mixed
   * @throws CacheException
   */
  protected function retrieve(string $key, mixed $default): mixed
  {
    if (str_starts_with($key, $this->prefix)) {
      
      // get_transient returns false when the transient doesn't exist or
      // doesn't have a value.  we're going to call those cache misses, and
      // PSR-16 tells us to return nulls in those cases.
      
      return ($value = get_transient($key)) === false ? null : $value;
    }
    
    throw new CacheException("$key is missing $this->prefix",
      CacheException::INVALID_KEY);
  }
  
  /**
   * Stores information in the cache with an optional time-to-live.
   *
   * @param string                $key
   * @param mixed                 $value
   * @param DateInterval|int|null $ttl
   *
   * @return bool
   * @throws CacheException
   */
  protected function store(string $key, mixed $value, DateInterval|int|null $ttl): bool
  {
    if (str_starts_with($key, $this->prefix)) {
      $expiration = $this->calculateExpiration($ttl);
      $success = set_transient($key, $value, $expiration);
      
      // set_transient returns false when the value is not changed.  but, it's
      // possible that it had $value already and all we've done is updated the
      // expiration.  so, if $success is false, we'll get our transient and
      // see if the values match, if so, we'll still call this a successful
      // store.
      
      return $success || get_transient($key) === $value;
    }
    
    throw new CacheException("$key is missing $this->prefix",
      CacheException::INVALID_KEY);
  }
  
  /**
   * Calculates an expiration date based on our $ttl which is assumed to be
   * an interval of time in the future.  If we can't calculate one, we return
   * a zero to indicate that this item never expires.
   *
   * @param DateInterval|int|null $ttl
   *
   * @return int
   */
  private function calculateExpiration(DateInterval|int|null $ttl): int
  {
    if (!is_object($ttl)) {
      $ttl = new DateInterval("PT{$ttl}S");
    }
    try {
      return new DateTime(timezone: wp_timezone())->add($ttl)->getTimestamp();
    } catch (DateMalformedStringException) {
      
      // since we're relying on the default DateTime format, it should be next
      // to impossible that we end up in here.  but, if we somehow do, we
      // convert the DateInterval object to a number of seconds and then just
      // add it to the current time.
      
      $intervalToSeconds = function (DateInterval $interval) {
        return $interval->days * 86400
          + $interval->h * 3600
          + $interval->i * 60
          + $interval->s;
      };
      
      $tz = date_default_timezone_get();
      date_default_timezone_set(wp_timezone_string());
      $expiration = time() + $intervalToSeconds($ttl);
      date_default_timezone_set($tz);
      return $expiration;
    }
  }
  
  /**
   * Removes the information at $key in the cache.
   *
   * @param string $key
   *
   * @return bool
   * @throws CacheException
   */
  protected function remove(string $key): bool
  {
    if (str_starts_with($key, $this->prefix)) {
      return delete_transient($key);
    }
    
    throw new CacheException("$key is missing $this->prefix",
      CacheException::INVALID_KEY);
  }
  
  /**
   * Wipes clean the entire cache's keys.
   *
   * @return bool
   * @throws CacheException
   */
  public function clear(): bool
  {
    // this is complicated for transient caches.  there's no way in WP core
    // to get all of the transients with a particular prefix within them.  but,
    // we can do a bit of database work by hand to do so.  our query gets all
    // transients that also contain our prefix.  then, we loop over that list
    // and remove them using the method above.
    
    global $wpdb;
    $query = /** @lang txt */
      <<< QUERY
        SELECT option_name
        FROM $wpdb->options
        WHERE option_name LIKE '_transient_$this->prefix%'
      QUERY;
      
    $results = [];
    $transients = $wpdb->get_col($query);
    foreach ($transients as $transient) {
      $results[] = $this->remove($transient);
    }
    
    return array_all($results, fn($result) => $result === true);
  }
  
  /**
   * Checks for $key in the cache.
   *
   * @param string $key
   *
   * @return bool
   * @throws CacheException
   */
  protected function check(string $key): bool
  {
    // WP doesn't have a "has_option" method, so we just use get_option and
    // send in a null default value.  as long as we get back something other
    // than null, we're good to go.  and, the WP docs tell us that a null value
    // in the database is retrieved as an empty string, so only our default
    // null will ever match.
    
    if (!str_starts_with($key, $this->prefix)) {
      return get_transient($key) !== false;
    }
    
    throw new CacheException("$key is missing $this->prefix",
      CacheException::INVALID_KEY);
  }
}
