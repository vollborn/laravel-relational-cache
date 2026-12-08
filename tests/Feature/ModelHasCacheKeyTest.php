<?php

/**
 * DISCLAIMER: AI GENERATED
 */

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Vollborn\LaravelRelationalCache\Traits\ModelHasCacheKey;

it('allows model to implement and use the ModelHasCacheKey trait', function (): void {
    $model = new /** @property int|string $id */ class extends Model
    {
        use ModelHasCacheKey;
    };

    $model->id = 42;

    expect($model->getCacheKey())->toBe('42');

    $model->setKeyType('string');
    $model->id = 'model-key';

    expect($model->getCacheKey())->toBe('model-key');
});

it('rejects model keys that are neither strings nor integers', function (): void {
    $model = new /** @property mixed $id */ class extends Model
    {
        use ModelHasCacheKey;
    };

    $model->setIncrementing(false);
    $model->id = ['invalid'];

    expect(fn (): string => $model->getCacheKey())->toThrow(InvalidArgumentException::class);
});
