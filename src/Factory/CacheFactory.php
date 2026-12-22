<?php

namespace Dashifen\Caching\Factory;

use Dashifen\Caching\Caches\ArrayCache;

class CacheFactory
{
  public static function produceCache(CacheType $type): CacheInterface
  {
    return match($type) {
      CacheType::Array => new ArrayCache,
      CacheType::Transient => new TransientCache,
    };
  }
  
}
