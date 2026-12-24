<?php

namespace Dashifen\Caching\Caches\Abstracts;

use DateTime;
use DateInterval;
use DateTimeZone;
use DateMalformedStringException;
use DateInvalidTimeZoneException;
use Dashifen\Caching\CacheException;
use Psr\SimpleCache\InvalidArgumentException;

abstract class AbstractPrefixedCache extends AbstractCache
{
  /**
   * A prefixed cache requires that all keys begin with a specified prefix.
   * That prefix is provided to the constructor and stored in the following
   * promoted property.
   *
   * @param string $prefix
   *
   * @throws CacheException
   */
  public function __construct(protected(set) string $prefix)
  {
    if (empty($this->prefix)) {
      throw new CacheException('Cache prefix cannot be empty.',
        CacheException::INVALID_PREFIX);
    }
  }
  
  /**
   * Given a key, makes sure it's prefixed and ready for our use.
   *
   * @param string $key
   *
   * @return string
   */
  public function prepareKey(string $key): string
  {
    return $this->prefix . $key;
  }
  
  /**
   * Adds, to our parent's validation, the check for a prefixed key.
   *
   * @param string $key
   *
   * @return true
   * @throws InvalidArgumentException
   */
  protected function validateKey(string $key): true
  {
    if (!str_starts_with($key, $this->prefix)) {
      throw new CacheException("$key is missing $this->prefix",
        CacheException::INVALID_KEY);
    }
    
    return parent::validateKey($key);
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
    // WP core doesn't have a way to delete a bunch of values from the database
    // based on a prefix.  but, we can select the options that match our prefix
    // and then remove them one by one as follows.  note that we add the given
    // WP prefix (like _transient_ for transients) in front of the plugin or
    // theme's prefix (specified when instantiating the object) when we make
    // our selection.
    
    global $wpdb;
    $query = /** @lang txt */
      <<< QUERY
      SELECT option_name FROM $wpdb->options
      WHERE option_name LIKE '$wpPrefix$this->prefix%'
      QUERY;
    
    $results = [];
    $transients = $wpdb->get_col($query);
    foreach ($transients as $transient) {
      $results[] = $this->remove($transient);
    }
    
    return array_all($results, fn($result) => $result === true);
  }
  
  /**
   * Calculates and returns an expiration data as a timestamp.
   *
   * Note:  so far, only prefixed caches use TTLs, so we've put this method
   * here.  If more caches are added that aren't prefixed but do use TTLs, then
   * this method should probably move to a Trait that could be used here and
   * those new caches.
   *
   * @param DateInterval|int|null $ttl
   *
   * @return int
   */
  protected function calculateExpiration(DateInterval|int|null $ttl): int
  {
    if ($ttl === null) {
      return 0;
    }
    
    if (!is_object($ttl)) {
      
      // if $ttl isn't an object, then because we would have already returned
      // if it were null, it must be an integer.  we want to use it to make a
      // DateInterval object as follows assuming that it's a number of seconds
      // after the current time.
      
      $ttl = new DateInterval("PT{$ttl}S");
    }
    
    $tzString = !function_exists('wp_timezone_string')
      ? date_default_timezone_get()
      : wp_timezone_string();
    
    try {
      
      // now, $ttl must be a DateInterval object.  either because it was one
      // originally or because we constructed one from an integer in the prior
      // if-block.  so, we construct a DateTime object and can use its methods
      // to add the interval and then produce a timestamp, which we return.
      
      $timezone = new DateTimeZone($tzString);
      $datetime = new DateTime(timezone: $timezone);
      return $datetime->add($ttl)->getTimestamp();
    } catch (DateMalformedStringException|DateInvalidTimeZoneException) {
      
      // we shouldn't end up here because we don't specify a date string,
      // relying on the DateTime constructor's default, and WP shouldn't return
      // an invalid time zone string.  but, if we do end up here somehow, we're
      // going to try and handle things old-school.  we could do this in the
      // try-block, but it relies on getting and setting the default timezone,
      // and that might be blocked on some hosts.
      
      $intervalToSeconds = function (DateInterval $interval) {
        return $interval->days * 86400
          + $interval->h * 3600
          + $interval->i * 60
          + $interval->s;
      };
      
      // it's possible that $tzString is the results of default time zone get
      // from prior to the try-block.  but, it might also be the WordPress time
      // zone.  so, we still go through the get/set/reset process here even
      // though it might do nothing.  plus, we probably won't ever be here
      // anywhere.
      
      $tz = date_default_timezone_get();
      date_default_timezone_set($tzString);
      $expiration = time() + $intervalToSeconds($ttl);
      date_default_timezone_set($tz);
      return $expiration;
    }
  }
}
