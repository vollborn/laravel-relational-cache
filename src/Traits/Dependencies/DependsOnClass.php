<?php

namespace Vollborn\LaravelRelationalCache\Traits\Dependencies;

use Vollborn\LaravelRelationalCache\Services\KeyService;
use Vollborn\LaravelRelationalCache\Services\ValidationService;

trait DependsOnClass
{
    /**
     * @param class-string $className
     */
    public function dependsOnClass(string $className, ?string $classKey = null): self
    {
        app(ValidationService::class)->validateClassName($className);
        $this->dependencyKeys[] = app(KeyService::class)->getKeyForClass($className, $classKey);

        return $this;
    }
}
