<?php

namespace Dashifen\Caching;

use Dashifen\Exception\Exception;
use Psr\SimpleCache\InvalidArgumentException;

class CacheException extends Exception implements InvalidArgumentException
{
  public const int INVALID_KEY    = 1;
  public const int INVALID_PREFIX = 2;
}
