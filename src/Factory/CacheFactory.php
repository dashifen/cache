<?php

namespace Dashifen\Caching\Factory;

use Dashifen\Caching\CacheType;
use Psr\SimpleCache\CacheInterface;
use Dashifen\Caching\CacheException;
use Dashifen\Caching\Caches\ArrayCache;
use Dashifen\Caching\Caches\WordPressDatabaseCache;
use Dashifen\Caching\Caches\WordPressTransientCache;

class CacheFactory
{
  /**
   * Produces one of the CacheInterface objects defined herein.
   *
   * @param CacheType         $type
   * @param array|string|null $arg
   *
   * @return CacheInterface
   * @throws CacheException
   */
  public static function produceCache(CacheType $type, array|string|null $arg = null): CacheInterface
  {
    return match ($type) {
      CacheType::Array              => new ArrayCache(is_array($arg) ? $arg : []),
      CacheType::WordPressTransient => new WordPressTransientCache(is_string($arg) ? $arg : ''),
      CacheType::WordPressDatabase  => new WordPressDatabaseCache(is_string($arg) ? $arg : ''),
    };
  }
}
