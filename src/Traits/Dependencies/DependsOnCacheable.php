<?php

namespace Vollborn\LaravelRelationalCache\Traits\Dependencies;

use Vollborn\LaravelRelationalCache\Contracts\Cacheable;
use Vollborn\LaravelRelationalCache\Services\KeyService;
use Vollborn\LaravelRelationalCache\Services\ValidationService;

trait DependsOnCacheable
{
    public function dependsOnCacheable(Cacheable $cacheable): self
    {
        app(ValidationService::class)->validateCacheable($cacheable);
        $this->dependencyKeys[] = app(KeyService::class)->getKeyForClass($cacheable::class, $cacheable->getCacheKey());

        return $this;
    }
}
