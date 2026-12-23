<?php

namespace Dashifen\Caching\Factory;

use Dashifen\Caching\CacheType;
use Psr\SimpleCache\CacheInterface;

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
    return new $type->value($prefix);
  }
}
