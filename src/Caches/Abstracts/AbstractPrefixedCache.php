<?php

namespace Dashifen\Caching\Caches\Abstracts;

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
}
