<?php

namespace Dashifen\Caching\Factory;

use Dashifen\Caching\CacheType;
use Psr\SimpleCache\CacheInterface;
use Dashifen\Caching\Caches\ArrayCache;
use Dashifen\Caching\Caches\TransientCache;

class CacheFactory
{
  /**
   * Produces one of the CacheInterface objects defined herein.
   *
   * @param CacheType   $type
   * @param string|null $prefix
   *
   * @return CacheInterface
   */
  public static function produceCache(CacheType $type, ?string $prefix = null): CacheInterface
  {
    return match ($type) {
      CacheType::Array     => new ArrayCache,
      CacheType::Transient => new TransientCache($prefix),
    };
  }
  
}
