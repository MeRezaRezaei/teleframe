<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Eloquent\TfChildModel;
use PHPUnit\Framework\TestCase;

final class TfChildModelFocusedTest extends TestCase
{
    public function test_child_model_uses_parent_id_as_primary_key(): void
    {
        $model = new class extends TfChildModel
        {
            protected $table = 'tf_whatever';
        };

        self::assertSame('parent_id', $model->getKeyName());
        self::assertFalse($model->getIncrementing());
        self::assertFalse($model->usesTimestamps());
        self::assertSame('int', $model->getKeyType());
    }
}
