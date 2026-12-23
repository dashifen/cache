# Cache

An implementation of PSR-16 SimpleCache that Dash likes to use in other projects.

## Installation

`composer require dashifen/cache`

## Usage

Currently, there are three caches defined:

* `ArrayCache` stores values in an associative array
* `WordPressTransientCache` stores values as [WP transients](https://developer.wordpress.org/apis/transients/).
* `WordPressDatabaseCache` stores values in the `wp_options` table.

Both of the WordPress caches are considered "prefixed."  That means their constructor requires a non-empty, unique
prefix that is assumed to be added to all keys stored in the cache. This facilitates keeping a theme or plugin's cache
away from those used by other ones and the removal of that same theme or plugin's cache from the database (by using the
unique prefix).

The `ArrayCache` object can take an array argument to its constructor assumed to be a set of key/value pairs that are
considered a part of the cache at instantiation.

Otherwise, these objects implement
the [PSR-16: Common Interface for Caching Libraries](https://www.php-fig.org/psr/psr-16/).

## Extending

Feel free to extend these objects for your use within the confines of the license. If you do so, be sure to:

1. Modify the `CacheType` enum to include your new cache implementation.
2. Add your object to the `src/Caches` folder and make sure it either extends on of the abstract classes or implements `CacheInterface`.
3. Modify the `CacheFactory` as needed to produce your new cache object.
