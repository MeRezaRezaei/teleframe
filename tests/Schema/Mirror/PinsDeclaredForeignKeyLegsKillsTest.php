<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Schema\Generated\Models\TfMessagesMedia;
use MeRezaRezaei\Teleframe\Schema\Generated\Models\TlMessage;
use MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase;

final class PinsDeclaredForeignKeyLegsKillsTest extends IngestTestCase
{
    private const TENANT = 900000001;

    private const PEER_TYPE = 2;

    private const PEER_ID = -1001234567890;

    private const MESSAGE_ID = 5;

    protected function ingestTenantIds(): array
    {
        return [self::TENANT];
    }

    private function plant(): void
    {
        DB::table('tf_messages')->insert([
            'account_id' => self::TENANT,
            'peer_type' => self::PEER_TYPE,
            'peer_id' => self::PEER_ID,
            'id' => self::MESSAGE_ID,
            'constructor' => 'message',
            'message' => 'tenant '.self::TENANT,
        ]);

        DB::table('tf_messages_media')->insert([
            'account_id' => self::TENANT,
            'id' => self::MESSAGE_ID,
            'message_peer_type' => self::PEER_TYPE,
            'message_peer_id' => self::PEER_ID,
            'constructor' => 'messageMediaPhoto',
        ]);
    }

    public function test_has_many_pins_all_declared_legs(): void
    {
        $this->plant();

        $parent = TlMessage::query()
            ->where('account_id', self::TENANT)
            ->where('peer_type', self::PEER_TYPE)
            ->where('peer_id', self::PEER_ID)
            ->where('id', self::MESSAGE_ID)
            ->firstOrFail();

        $sql = $parent->messagesMedia()->getQuery()->toSql();

        self::assertStringContainsString('"account_id"', $sql);
        self::assertStringContainsString('"message_peer_type"', $sql);
        self::assertStringContainsString('"message_peer_id"', $sql);

        $bindings = $parent->messagesMedia()->getQuery()->getBindings();
        self::assertContains(self::TENANT, $bindings);
        self::assertContains(self::PEER_TYPE, $bindings);
        self::assertContains(self::PEER_ID, $bindings);
    }

    public function test_belongs_to_pins_all_declared_legs(): void
    {
        $this->plant();

        $child = TfMessagesMedia::query()
            ->where('account_id', self::TENANT)
            ->where('message_peer_type', self::PEER_TYPE)
            ->where('message_peer_id', self::PEER_ID)
            ->where('id', self::MESSAGE_ID)
            ->firstOrFail();

        $sql = $child->messages()->getQuery()->toSql();

        self::assertStringContainsString('"account_id"', $sql);
        self::assertStringContainsString('"peer_type"', $sql);
        self::assertStringContainsString('"peer_id"', $sql);

        $bindings = $child->messages()->getQuery()->getBindings();
        self::assertContains(self::TENANT, $bindings);
        self::assertContains(self::PEER_TYPE, $bindings);
        self::assertContains(self::PEER_ID, $bindings);
    }

    public function test_no_constraints_disables_pinning(): void
    {
        $this->plant();

        $parent = TlMessage::query()
            ->where('account_id', self::TENANT)
            ->where('peer_type', self::PEER_TYPE)
            ->where('peer_id', self::PEER_ID)
            ->where('id', self::MESSAGE_ID)
            ->firstOrFail();

        $sql = Relation::noConstraints(function () use ($parent): string {
            return $parent->messagesMedia()->getQuery()->toSql();
        });

        self::assertStringNotContainsString('"account_id"', $sql);
        self::assertStringNotContainsString('"message_peer_type"', $sql);
        self::assertStringNotContainsString('"message_peer_id"', $sql);
    }

    public function test_coalesce_pins_foreign_column_not_child_column(): void
    {
        $this->plant();

        $parent = TlMessage::query()
            ->where('account_id', self::TENANT)
            ->where('peer_type', self::PEER_TYPE)
            ->where('peer_id', self::PEER_ID)
            ->where('id', self::MESSAGE_ID)
            ->firstOrFail();

        // The parent (TlMessage) has no `message_peer_type`/`message_peer_id`
        // attributes, so a flipped coalesce reads null and the binding is null.
        $bindings = $parent->messagesMedia()->getQuery()->getBindings();
        // bindings: [id(5), account_id, peer_type, peer_id]
        self::assertNotContains(null, $bindings);
    }

    public function test_belongs_to_coalesce_pins_foreign_column(): void
    {
        $this->plant();

        $child = TfMessagesMedia::query()
            ->where('account_id', self::TENANT)
            ->where('message_peer_type', self::PEER_TYPE)
            ->where('message_peer_id', self::PEER_ID)
            ->where('id', self::MESSAGE_ID)
            ->firstOrFail();

        $bindings = $child->messages()->getQuery()->getBindings();
        self::assertNotContains(null, $bindings);
    }
    public function test_declared_key_legs_memo_is_reused(): void
    {
        $method = new \ReflectionMethod(
            \MeRezaRezaei\Teleframe\Schema\Eloquent\PinsDeclaredForeignKeyLegs::class,
            'declaredKeyLegsMemo',
        );
        $method->setAccessible(true);

        $first = $method->invoke(null);
        $second = $method->invoke(null);

        self::assertSame($first, $second);
    }

    public function test_constraints_flag_is_reused(): void
    {
        $class = \MeRezaRezaei\Teleframe\Schema\Eloquent\PinsDeclaredForeignKeyLegs::class;

        $flag = new \ReflectionProperty($class, 'constraintsFlag');
        $flag->setAccessible(true);

        $enabled = new \ReflectionMethod($class, 'constraintsAreEnabled');
        $enabled->setAccessible(true);
        $enabled->invoke(null);

        $first = $flag->getValue();
        $enabled->invoke(null);
        $second = $flag->getValue();

        self::assertSame($first, $second);
    }

    public function test_cache_key_contains_all_components(): void
    {
        $class = \MeRezaRezaei\Teleframe\Schema\Eloquent\PinsDeclaredForeignKeyLegs::class;

        $memoMethod = new \ReflectionMethod($class, 'declaredKeyLegsMemo');
        $memoMethod->setAccessible(true);
        $memo = $memoMethod->invoke(null);

        $legsMethod = new \ReflectionMethod($class, 'declaredKeyLegs');
        $legsMethod->setAccessible(true);
        $legsMethod->invoke(null, 'tf_messages_media', 'tf_messages', 'id');

        $connection = \Illuminate\Support\Facades\Schema::getConnection();
        $byKey = $memo[$connection] ?? [];

        $expected = $connection->getName().'|tf_messages_media|tf_messages|id';
        self::assertArrayHasKey($expected, $byKey);
    }
}
