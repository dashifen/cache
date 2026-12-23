<?php

namespace Dashifen\Caching;

enum CacheType: string
{
  case Array = 'ArrayCache';
  case WordPressTransient = 'WordPressTransientCache';
  case WordPressDatabase = 'WordPressDatabaseCache';
}
