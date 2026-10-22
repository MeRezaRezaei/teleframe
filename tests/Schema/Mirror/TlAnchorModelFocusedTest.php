<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Eloquent\TlAnchorModel;
use PHPUnit\Framework\TestCase;

final class TlAnchorModelFocusedTest extends TestCase
{
    public function test_model_is_plain_php_constructible_and_exposes_base_properties(): void
    {
        $model = new ConcreteTlAnchorModel;

        self::assertFalse($model->getIncrementing());
        self::assertSame('int', $model->getKeyType());
        self::assertSame('tf_anchor_test', $model->getTable());

        $model->fill(['id' => 42, 'constructor' => 'user', 'account_id' => 7]);

        self::assertSame(42, $model->getAttribute('id'));
        self::assertSame('user', $model->getAttribute('constructor'));
        self::assertSame(7, $model->getAttribute('account_id'));
    }
}

final class ConcreteTlAnchorModel extends TlAnchorModel
{
    protected $table = 'tf_anchor_test';

    protected $guarded = [];
}
