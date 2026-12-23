<?php

namespace Dashifen\Caching\Factory\Traits;

use DateTime;
use DateInterval;
use DateTimeZone;
use DateMalformedStringException;
use DateInvalidTimeZoneException;

trait ExpirationCalculationTrait
{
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
