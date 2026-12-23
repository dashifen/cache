<?php

namespace Dashifen\Caching\Caches\Abstracts;

use DateInterval;
use Psr\SimpleCache\CacheInterface;
use Dashifen\Caching\CacheException;
use Psr\SimpleCache\InvalidArgumentException;

abstract class AbstractCache implements CacheInterface
{
  /**
   * Validates $key and then fetches a value from the cache.
   *
   * @param string $key
   * @param mixed  $default
   *
   * @return mixed
   * @throws InvalidArgumentException
   */
  final public function get(string $key, mixed $default = null): mixed
  {
    $this->validateKey($key);
    return $this->retrieve($key, $default);
  }
  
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
    // PSR-16 has a lot of language about what a $key should be, but the only
    // hard-and-fast rule is that it cannot contain any of the following marks
    // of punctuation:  curly braces, parenthesis, slashes, the at symbol, and
    // colons.  strpbrk() returns a truthy value if anything in the second
    // string is found in the first, so we can use that to identify invalid
    // keys.
    
    if (strpbrk($key, '{}()/\\@:')) {
      throw new CacheException("Invalid key:  $key", CacheException::INVALID_KEY);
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
   */
  abstract protected function retrieve(string $key, mixed $default): mixed;
  
  /**
   * Validated $key, and then stores data in the cache with an optional
   * time-to-live.
   *
   * @param string                $key
   * @param mixed                 $value
   * @param DateInterval|int|null $ttl
   *
   * @return bool
   * @throws InvalidArgumentException
   */
  final public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
  {
    return $this->validateKey($key) && $this->store($key, $value, $ttl);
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
  abstract protected function store(string $key, mixed $value, DateInterval|int|null $ttl): bool;
  
  /**
   * Validates $key and then removes the data it identifies from the cache.
   *
   * @param string $key
   *
   * @return bool
   * @throws InvalidArgumentException
   */
  final public function delete(string $key): bool
  {
    return $this->validateKey($key) && $this->remove($key);
  }
  
  /**
   * Removes the information at $key in the cache.
   *
   * @param string $key
   *
   * @return bool
   */
  abstract protected function remove(string $key): bool;
  
  /**
   * Wipes clean the entire cache's keys.
   *
   * @return bool
   */
  abstract public function clear(): bool;
  
  /**
   * Validates each key and returns requested key=>value pairs as an array.
   *
   * @param iterable<string> $keys
   * @param mixed            $default
   *
   * @return iterable
   * @throws InvalidArgumentException
   */
  final public function getMultiple(iterable $keys, mixed $default = null): iterable
  {
    $values = [];
    foreach ($keys as $key) {
      $this->validateKey($key);
      $values[$key] = $this->retrieve($key, $default);
    }
    
    return $values;
  }
  
  /**
   * Persists a set of key => value pairs in the cache, with an optional TTL.
   *
   * @param iterable              $values
   * @param DateInterval|int|null $ttl
   *
   * @return bool
   * @throws InvalidArgumentException
   */
  final public function setMultiple(iterable $values, DateInterval|int|null $ttl = null): bool
  {
    $results = [];
    foreach ($values as $key => $value) {
      $this->validateKey($key);
      $results = $this->store($key, $value, $ttl);
    }
    
    return array_all($results, fn($result) => $result === true);
  }
  
  /**
   * Validates $key and then checks for it in the cache.
   *
   * @param string $key
   *
   * @return bool
   * @throws InvalidArgumentException
   */
  final public function has(string $key): bool
  {
    return $this->validateKey($key) && $this->check($key);
  }
  
  /**
   * Checks for $key in the cache.
   *
   * @param string $key
   *
   * @return bool
   */
  abstract protected function check(string $key): bool;
  
  /**
   * Deletes multiple cache items in a single operation.
   *
   * @param iterable $keys
   *
   * @return bool
   * @throws InvalidArgumentException
   */
  final public function deleteMultiple(iterable $keys): bool
  {
    $results = [];
    foreach ($keys as $key) {
      $results[] = $this->validateKey($key) && $this->remove($key);
    }
    
    return array_all($results, fn($result) => $result === true);
  }
}
