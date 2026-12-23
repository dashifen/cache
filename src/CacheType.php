<?php

namespace Dashifen\Caching;

enum CacheType
{
  case Array;
  case WordPressTransient;
  case WordPressDatabase;
}
