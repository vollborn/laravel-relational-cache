# Laravel Relational Cache

This package provides a new way to cache related data in Laravel using Redis.

**Just a quick notice:**
<br>Honestly, I have no idea what I am doing. If you have a better idea for a similar implementation, feel free to open an issue!





## What it solves



### The Problem

The problem with the current Redis cache of Laravel is simple:

Imagine an application, where a single user can have multiple dashboards, with personalized data. Each dashboard has its own key, and every user has its own id. A tagged cache solution would look something like this:

```php
Cache::tags([
    'dashboard:home',
    'user:1'
])->put('dashboard-data', 'example value');
```

If we update the `home` dashboard, for example during a deployment, the cache must be cleared. Of course, we could let the cache expire, but flushing it would be less error-prone for active users. Since only the `home` dashboard has changed, we only want to flush related caches. Re-computing all caches can be very expensive and time-consuming.

Logically, we would try something like this:

```php
Cache::tags(['dashboard:home'])->forget('dashboard-data');
```

... only to realize, that this will not work.
<br>Currently, to flush the related cache keys, we need to loop over every user by hand. So we would need to do something like this:

```php
foreach (User::all() as $user) {
    Cache::tags([
        'dashboard:home',
        'user:' . $user->id
    ])->forget('dashboard-data');
}
```



### The Solution

This package aims to solve this problem by introducing a new cache class.
<br>For example, it can look like something this:

```php
use Vollborn\LaravelRelationalCache\CacheDefinition;
use Vollborn\LaravelRelationalCache\CacheManager;
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

/**
 * @method array<string, int> get()
 */
class UserDashboardCache extends CacheManager {

    public function __construct(
        private readonly User $user,
        private readonly Dashboard $dashboard
    ) {}

    protected function definition(): CacheDefinition
    {
        return RelationalCache::define('dashboard-data')
            ->dependsOnCacheable($this->user)
            ->dependsOnCacheable($this->dashboard)
            ->dependsOnClass(User::class)
            ->dependsOnClass(Dashboard::class)
            ->remember(300);
    }

    /**
     * @return array<string, int>
     */
    protected function accessor(): array
    {
        return [
            'data' => 0
        ];
    }
}
```

... and can be used like this:

```php
$dashboard = Dashboard::getByKey('home');
$user = Auth::user();

$cache = new UserDashboardCache($user, $dashboard);

$dashboardData = $cache->get();
```

Now, you can clean the cache for a single user and dashboard like this:

```php
$cache = new UserDashboardCache($user, $dashboard);
$cache->flush();
```

Or - for example - for all user dashboards using the `RelationalCache` facade:

```php
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

RelationalCache::prepareFlush()
    ->dependsOnClass(User::class)
    ->dependsOnClass(Dashboard::class)
    ->flush();
```

... or all dashboards for just a single user:

```php
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

RelationalCache::prepareFlush()
    ->dependsOnCacheable(Auth::user())
    ->dependsOnClass(Dashboard::class)
    ->flush();
```

... or just all caches with the name `dashboard-data`:

```php
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

RelationalCache::prepareFlush()
    ->name('dashboard-data')
    ->flush();
```

I think you get the gist. In contrast to the built-in cache tags, the order of passed parameters is NOT relevant in this package.





## Setup



### Requirements

This package requires:

- PHP 8.5 or higher
- Laravel 13 with phpredis as redis driver
- ext-redis enabled (of course...)



### Installation

This package is available on Packagist and installable via composer:

```shell
composer require vollborn/laravel-relational-cache
```





## Usage



### Creating a cache

1. Create a new class, for example `UserFeedCache` under `App\Caches`. It must extend the `CacheManager` class.

```php
<?php

declare(strict_types=1);

namespace App\Caches;

use Vollborn\LaravelRelationalCache\CacheManager;

class UserFeedCache extends CacheManager {
    // ...
}
```

2. Next, implement the constructor. It should include all dependencies of the cache.

```php
class UserFeedCache extends CacheManager {
    public function __construct(
        private readonly User $user
    ) {}
}
```

3. Then, add the missing definition function. It defines which name should be used for the cache, what classes and cacheables are related, and how long the cache should be remembered.

```php
// other includes...
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;
use Vollborn\LaravelRelationalCache\CacheDefinition;

class UserFeedCache extends CacheManager {
    public function __construct(
        private readonly User $user
    ) {}

    public function definition(): CacheDefinition
    {
        return RelationalCache::define('feed')
            ->dependsOnCacheable($this->user)
            ->dependsOnClass(User::class)
            ->dependsOnClass(Post::class)
            ->remember(60);
    }
}
```

The example now defines the name to be `feed`, the relation to our passed user and a TTL of 60 seconds. The cache name must consist of alphanumerical characters and/or dashes.

Please note: to set the user as related, it must implement the `Cacheable` interface like this:

```php
use Vollborn\LaravelRelationalCache\Contracts\Cacheable;

class User extends Authenticatable implements Cacheable {
    public function getCacheKey() : string|int
    {
        return $this->id;
    }
}
```

Instead of defining a cache key function manually, you can also use the provided trait to automatically use the models primary key:

```php
use Vollborn\LaravelRelationalCache\Contracts\Cacheable;
use Vollborn\LaravelRelationalCache\Traits\ModelHasCacheKey;

class User extends Authenticatable implements Cacheable {
    use ModelHasCacheKey; // uses $this->getKey() as cache key
}
```

4. Define the accessor function. This function should return the data you want to cache. For example:

```php
// other includes...
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;
use Vollborn\LaravelRelationalCache\CacheDefinition;

class UserFeedCache extends CacheManager {
    public function __construct(
        private readonly User $user
    ) {}

    public function definition(): CacheDefinition
    {
        return RelationalCache::define('feed')
            ->dependsOnCacheable($this->user)
            ->dependsOnClass(User::class)
            ->dependsOnClass(Post::class)
            ->remember(60);
    }

    public function accessor(): array
    {
        return Post::forUser($this->user)
            ->limit(10)
            ->get()
            ->all(); // to get posts as an array
    }
}
```

For better IDE support, you can also add a doc block like this to the class:

```php
/**
 * @method Post[] get()
 */
class UserFeedCache extends CacheManager {
    // ...
}
```

It tells your IDE (and static analysis tools) that the `get()` method returns an array of `Post`.



### Using the cache

To use your created cache class, simply instantiate a new one:

```php
$cache = new UserFeedCache(Auth::user())
```

To load the value, use the `get()` function. When no value is currently cached, the value will be loaded using the `accessor()` method.

```php
$value = $cache->get();
```

To flush the value, simply call the `flush()` method:

```php
$cache->flush();
```

You can also flush caches globally by their dependencies.

For example, to flush all caches named `feed`:

```php
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

RelationalCache::prepareFlush()
    ->name('feed')
    ->flush();
```

Or to flush all caches related to posts:

```php
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

RelationalCache::prepareFlush()
    ->dependsOnClass(Post::class)
    ->flush();
```

Or if a users' preferences get updated, we could delete all caches related to that user, for example all dashboard *and* feed data:

```php
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

RelationalCache::prepareFlush()
    ->dependsOnCacheable(Auth::user())
    ->flush();
```



## Contributing

This project certainly is not perfect, so help is always wanted! Feel free to open a merge request!



## AI Usage

This project is handwritten and checked with AI. The unit tests are - currently - completely written by AI.
<br>Please do not contribute any AI code, unless you tested and reviewed the generated code.
