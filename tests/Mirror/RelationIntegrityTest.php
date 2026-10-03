<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Mirror;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use MeRezaRezaei\Teleframe\Mirror\Models\TfChannel;
use MeRezaRezaei\Teleframe\Mirror\Models\TfChannelParticipant;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessage;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessageEntity;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessageMedia;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessageReplyMarkupRows;
use MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase;

/**
 * Cross-domain FK relation-completeness proof (plan Task 8).
 *
 * The last migration in the curated dial (2026_09_14_299999) is the single
 * place where FKs that cross curated-domain boundaries live. Every relation
 * the curated models document across tables must be backed by a real FK in
 * that migration — and every FK it declares must be accounted for here.
 *
 * Verified against the ACTUAL curated migrations (not the plan's working
 * column names — several differ):
 *  - tf_messages_media / tf_messages_entities carry the parent message key as
 *    the WHOLE peer-scoped key with NO separate message_id column:
 *    (account_id, peer_type, peer_id, id), plus (message_peer_type,
 *    message_peer_id, id) on the media child — that table already owns
 *    `peer_type`/`peer_id` for a peer inside its own payload, so the enclosing
 *    message's scope is prefixed. A FK names REFERENCED columns, so the
 *    prefixed local legs still reference the parent's unprefixed ones;
 *  - the polymorphic peer pair (peer_type/peer_id) on tf_messages / tf_dialogs
 *    and the media→documents/photos refs from the plan are NOT physically
 *    constraining (one FK cannot branch on peer_type; the curated media table
 *    has no document/photo FK columns) — enforced in app code instead, see the
 *    299999 migration docblock.
 *  - tf_messages_reply_markup_rows_buttons → tf_messages_reply_markup_rows is
 *    declared on FIVE legs (account_id, peer_type, peer_id, id,
 *    parent_position), not one: parent_position is not unique within a message,
 *    so the shared message key is pinned alongside it — and since 2026-10-03
 *    that shared key is peer-scoped, because Telegram numbers messages PER
 *    CHAT and `id` alone names no message. These are exactly the legs
 *    TfMessageReplyMarkupRows::buttons() adds to its own where() clause, and
 *    what the composite buttons primary key (widened in 200010) forces.
 *
 * Runs the full UpdateIngestor::migrationPaths() dial on sqlite :memory: with
 * PRAGMA foreign_keys = ON, so the FK proof is behavioral, not source-parsed.
 */
final class RelationIntegrityTest extends IngestTestCase
{
    private const ACCOUNT = 41;

    private const MIGRATION_FILE = '2026_09_14_299999_create_tf_foreign_keys.php';

    /**
     * The promised cross-domain FKs: child table → FK columns → parent table
     * → on-delete action. `model` / `relation` name the Eloquent relation that
     * must exist on the model side; null means the FK is a canonical peer ref
     * with no modeled belongsTo (the participant keeps its composite-key child
     * accessors instead — see TfChannelParticipant).
     *
     * @var list<array{child:string, fk:list<string>, parent:string, action:string, model?:class-string, relation?:string}>
     */
    private const CROSS_DOMAIN_FKS = [
        // message 1:1 media child → content message (child→parent cascade).
        ['child' => 'tf_messages_media', 'fk' => ['account_id', 'message_peer_type', 'message_peer_id', 'id'], 'parent' => 'tf_messages', 'action' => 'CASCADE', 'model' => TfMessage::class, 'relation' => 'media'],
        // message 1:N entities vector child → content message (child→parent cascade).
        ['child' => 'tf_messages_entities', 'fk' => ['account_id', 'peer_type', 'peer_id', 'id'], 'parent' => 'tf_messages', 'action' => 'CASCADE', 'model' => TfMessage::class, 'relation' => 'entities'],
        // keyboard button → its positioned markup row (child→parent cascade). The
        // FK carries FIVE legs, not one: parent_position alone is not unique
        // within a message, so the shared message key — which is itself
        // peer-scoped, since Telegram numbers messages per chat — is pinned
        // alongside it. Same legs TfMessageReplyMarkupRows::buttons() adds.
        ['child' => 'tf_messages_reply_markup_rows_buttons', 'fk' => ['account_id', 'peer_type', 'peer_id', 'id', 'parent_position'], 'parent' => 'tf_messages_reply_markup_rows', 'action' => 'CASCADE', 'model' => TfMessageReplyMarkupRows::class, 'relation' => 'buttons'],
        // channel participant → channel (canonical peer ref, RESTRICT).
        ['child' => 'tf_channel_participants', 'fk' => ['account_id', 'channel_id'], 'parent' => 'tf_channels', 'action' => 'RESTRICT'],
    ];

    private const BELONGS_TO_SIDE = [
        TfMessageMedia::class => [TfMessage::class, 'message'],
        TfMessageEntity::class => [TfMessage::class, 'message'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // FK enforcement on for the whole class: every assertion in here is a
        // behavioral FK proof, not a source grep.
        DB::statement('PRAGMA foreign_keys = ON');
    }

    public function test_migration_is_in_the_curated_ship_dial(): void
    {
        self::assertFileExists(
            dirname(__DIR__, 2).'/src/Laravel/Migrations/'.self::MIGRATION_FILE,
            self::MIGRATION_FILE.' must be shipped in src/Laravel/Migrations',
        );

        $applied = DB::table('migrations')->pluck('migration')->map(
            static fn (string $row): bool => str_contains($row, 'create_tf_foreign_keys'),
        );
        self::assertContains(true, $applied, 'the FK migration must be applied by the full dial');
    }

    public function test_every_promised_cross_domain_fk_exists_in_the_migrated_schema(): void
    {
        foreach (self::CROSS_DOMAIN_FKS as $expected) {
            $actual = $this->foreignKeys($expected['child']);
            $match = array_values(array_filter($actual, static function (array $fk) use ($expected): bool {
                return $fk['columns'] === $expected['fk']
                    && $fk['foreign_table'] === $expected['parent']
                    && strtoupper((string) $fk['on_delete']) === $expected['action'];
            }));

            self::assertCount(1, $match, sprintf(
                'expected %s (%s) → %s %s; found %s',
                $expected['child'],
                json_encode($expected['fk']),
                $expected['parent'],
                $expected['action'],
                json_encode(array_map(static fn (array $f): string => $f['foreign_table'].':'.$f['on_delete'], $actual)),
            ));
        }
    }

    public function test_no_promised_fk_columns_are_nullable(): void
    {
        foreach (self::CROSS_DOMAIN_FKS as $fk) {
            $nullable = Schema::getColumns($fk['child']);
            foreach ($fk['fk'] as $column) {
                $col = array_values(array_filter($nullable, static fn (array $c): bool => $c['name'] === $column))[0] ?? null;
                self::assertNotNull($col, "{$fk['child']}.{$column} must exist");
                self::assertFalse((bool) $col['nullable'], "{$fk['child']}.{$column} must be NOT NULL");
            }
        }
    }

    public function test_model_relations_resolve_to_the_fk_pairs(): void
    {
        $message = new TfMessage(['account_id' => self::ACCOUNT, 'id' => 5, 'constructor' => 'message']);

        // RAISED (2026-10-03, Task 2.2): these relations used to be asserted on
        // a SINGLE `id` leg. They are now peer-scoped, because Telegram numbers
        // messages PER CHAT — `id=5` exists in essentially every dialog of a
        // real account — so an `id`-only leg resolves to whichever dialog wrote
        // last. The media child is the one with PREFIXED local legs, because it
        // already owns peer_type/peer_id for a peer inside its own payload.
        $media = $message->media();
        self::assertInstanceOf(HasOne::class, $media);
        self::assertSame('id', $media->getForeignKeyName(), 'the id leg stays a single column — Eloquent takes relation keys as STRINGS, so the peer legs are pinned as where-clauses (see ResolvesMessagePeerScope)');
        self::assertSame('id', $media->getLocalKeyName());
        self::assertSame('tf_messages_media', $media->getRelated()->getTable());
        self::assertSame(
            ['message_peer_type', 'message_peer_id'],
            $this->pinnedLegs($media),
            'TfMessage::media() must pin BOTH peer legs, on the PREFIXED columns — this table already owns '
            .'peer_type/peer_id for a peer inside its own payload, so the enclosing message\'s scope cannot reuse the short names',
        );

        $entities = $message->entities();
        self::assertInstanceOf(HasMany::class, $entities);
        self::assertSame('id', $entities->getForeignKeyName());
        self::assertSame('id', $entities->getLocalKeyName());
        self::assertSame('tf_messages_entities', $entities->getRelated()->getTable());
        self::assertSame(
            ['peer_type', 'peer_id'],
            $this->pinnedLegs($entities),
            'TfMessage::entities() must pin both peer legs: an id-only leg returns the same fact out of a DIFFERENT dialog',
        );

        // The button relation is the one whose key is NOT a single column: it
        // joins the row's `position` to the button's `parent_position` and then
        // pins the shared message id leg. Both halves are asserted against the
        // FK below, so the relation and the declared constraint cannot drift
        // apart — the buttons table's own `position` must never appear as a
        // parent-side leg.
        $row = new TfMessageReplyMarkupRows(['account_id' => self::ACCOUNT, 'id' => 5, 'position' => 2]);
        $buttons = $row->buttons();
        self::assertInstanceOf(HasMany::class, $buttons);
        self::assertSame('parent_position', $buttons->getForeignKeyName(), 'the button side of the relation must be parent_position, never the button\'s own position');
        self::assertSame('position', $buttons->getLocalKeyName(), 'the row side of the relation must be the row\'s position');
        self::assertSame('tf_messages_reply_markup_rows_buttons', $buttons->getRelated()->getTable());
        self::assertSame(
            ['peer_type', 'peer_id'],
            $this->pinnedLegs($buttons),
            'the buttons relation must pin both peer legs as well as the id leg, or a row in one dialog returns '
            .'the buttons of the same-position row in another',
        );

        $buttonFk = $this->foreignKeys('tf_messages_reply_markup_rows_buttons');
        self::assertCount(1, $buttonFk, 'tf_messages_reply_markup_rows_buttons must carry exactly one cross-domain FK');
        self::assertSame(['account_id', 'peer_type', 'peer_id', 'id', 'parent_position'], $buttonFk[0]['columns'], 'the FK must carry the whole peer-scoped message key as well as parent_position, or it is not unique within a message');
        self::assertSame('tf_messages_reply_markup_rows', $buttonFk[0]['foreign_table']);
        self::assertSame('CASCADE', strtoupper((string) $buttonFk[0]['on_delete']), 'a positioned vector child cascades with its parent row, exactly as entities cascade with their message');

        foreach (self::BELONGS_TO_SIDE as $childClass => [$parentClass, $method]) {
            $child = new $childClass(['account_id' => self::ACCOUNT, 'id' => 5]);
            $relation = $child->{$method}();
            self::assertInstanceOf(BelongsTo::class, $relation, sprintf('%s::%s() must be a belongsTo', $childClass, $method));
            self::assertSame('id', $relation->getForeignKeyName(), sprintf('%s::%s() keeps `id` as its single relation key; the peer legs are pinned where-clauses', $childClass, $method));
            self::assertSame('id', $relation->getOwnerKeyName());
            self::assertSame(
                'tf_messages.id',
                (string) $relation->getQualifiedOwnerKeyName(),
                sprintf('%s::%s() must resolve the owner on tf_messages', $childClass, $method),
            );
            self::assertSame(
                ['peer_type', 'peer_id'],
                $this->pinnedLegs($relation),
                sprintf('%s::%s() must resolve its owner on the WHOLE peer-scoped message key — a bare `id` leg names no message, because Telegram numbers them per chat', $childClass, $method),
            );
            self::assertSame('tf_messages', (new $parentClass)->getTable(), sprintf('%s::%s() must target TfMessage', $childClass, $method));

            $declared = $this->foreignKeys($child->getTable());
            self::assertCount(1, $declared, sprintf('%s must carry exactly one cross-domain FK', $child->getTable()));
            // Two peer legs, whatever this table calls them: `tf_messages_media`
            // owns `peer_type`/`peer_id` for a peer inside its own payload, so
            // the enclosing message's legs are `message_peer_type`/
            // `message_peer_id`. The suffix test is what keeps that
            // disambiguation honest without hardcoding a second spelling here.
            $peerLegs = array_values(array_filter(
                $declared[0]['columns'],
                static fn (string $c): bool => in_array($c, ['peer_type', 'peer_id'], true)
                    || str_ends_with($c, '_peer_type') || str_ends_with($c, '_peer_id'),
            ));
            self::assertCount(
                2,
                $peerLegs,
                sprintf('%s FK must constrain BOTH halves of the message peer scope — a bare id leg is not unique within an account, which is the whole defect', $child->getTable()),
            );
            self::assertContains('id', $declared[0]['columns'], sprintf('%s FK must constrain the relation key half', $child->getTable()));
            self::assertSame('tf_messages', $declared[0]['foreign_table']);
        }
    }

    public function test_no_dangling_relation_targets(): void
    {
        foreach (self::CROSS_DOMAIN_FKS as $fk) {
            self::assertTrue(Schema::hasTable($fk['child']), "{$fk['child']} must exist in the migrated dial");
            self::assertTrue(Schema::hasTable($fk['parent']), "{$fk['parent']} must exist in the migrated dial");
        }

        $message = new TfMessage(['account_id' => self::ACCOUNT, 'id' => 5, 'constructor' => 'message']);
        self::assertInstanceOf(TfMessageMedia::class, $message->media()->getRelated());
        self::assertInstanceOf(TfMessageEntity::class, $message->entities()->getRelated());

        $media = new TfMessageMedia(['account_id' => self::ACCOUNT, 'id' => 5]);
        $entity = new TfMessageEntity(['account_id' => self::ACCOUNT, 'id' => 5]);
        self::assertInstanceOf(TfMessage::class, $media->message()->getRelated());
        self::assertInstanceOf(TfMessage::class, $entity->message()->getRelated());
    }

    public function test_orphan_media_without_message_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        DB::table('tf_messages_media')->insert([
            'account_id' => self::ACCOUNT,
            'message_peer_type' => 1,
            'message_peer_id' => 501558149,
            'id' => 404,
            'constructor' => 'messageMediaEmpty',
        ]);
    }

    public function test_orphan_entity_without_message_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        DB::table('tf_messages_entities')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 404,
            'position' => 0,
            'constructor' => 'messageEntityBold',
            'offset' => 0,
            'length' => 1,
        ]);
    }

    public function test_message_delete_cascades_to_media_and_entity_children(): void
    {
        DB::table('tf_messages')->insert([
            'account_id' => self::ACCOUNT,
            'id' => 77,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'constructor' => 'message',
            'date' => 1726000000,
            'message' => 'cascade me',
        ]);
        // FIXTURE CORRECTION (2026-10-03, Task 2.2): every message child row
        // now carries the enclosing message's peer, because `tf_messages` and
        // its children are keyed (account_id, peer_type, peer_id, id[...]) —
        // Telegram numbers messages per chat, so `id` alone names no message.
        // The values are the ones the real writer copies out of the parent row.
        // Assertions below are unchanged.
        DB::table('tf_messages_media')->insert([
            'account_id' => self::ACCOUNT,
            'message_peer_type' => 1,
            'message_peer_id' => 501558149,
            'id' => 77,
            'constructor' => 'messageMediaEmpty',
        ]);
        DB::table('tf_messages_entities')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 77,
            'position' => 0,
            'constructor' => 'messageEntityBold',
            'offset' => 0,
            'length' => 1,
        ]);
        DB::table('tf_messages_entities')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 77,
            'position' => 1,
            'constructor' => 'messageEntityItalic',
            'offset' => 2,
            'length' => 3,
        ]);

        self::assertSame(1, DB::table('tf_messages_media')->count());
        self::assertSame(2, DB::table('tf_messages_entities')->count());

        DB::table('tf_messages')->where('account_id', self::ACCOUNT)->where('id', 77)->delete();

        self::assertSame(0, DB::table('tf_messages')->count());
        self::assertSame(0, DB::table('tf_messages_media')->count(), 'media must cascade with its message');
        self::assertSame(0, DB::table('tf_messages_entities')->count(), 'entities must cascade with their message');
    }

    public function test_orphan_button_without_markup_row_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        DB::table('tf_messages_reply_markup_rows_buttons')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 404,
            'position' => 0,
            'parent_position' => 0,
            'constructor' => 'keyboardButton',
        ]);
    }

    public function test_markup_row_delete_cascades_to_its_buttons(): void
    {
        // FIXTURE CORRECTION (2026-10-03, Task 2.2): every message child row
        // now carries the enclosing message's peer, because `tf_messages` and
        // its children are keyed (account_id, peer_type, peer_id, id[...]) —
        // Telegram numbers messages per chat, so `id` alone names no message.
        // The values are the ones the real writer copies out of the parent row.
        // Assertions below are unchanged.
        DB::table('tf_messages_reply_markup_rows')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 91,
            'position' => 0,
            'constructor' => 'keyboardButtonRow',
        ]);
        DB::table('tf_messages_reply_markup_rows')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 91,
            'position' => 1,
            'constructor' => 'keyboardButtonRow',
        ]);
        // Both rows carry a lone button at position 0 — the ordinary
        // one-button-per-row keyboard, which is the shape the composite primary
        // key on the buttons table exists to survive. Under the widened key both
        // coexist; the FK must not have narrowed it back.
        DB::table('tf_messages_reply_markup_rows_buttons')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 91,
            'position' => 0,
            'parent_position' => 0,
            'constructor' => 'keyboardButton',
            'text' => 'first row',
        ]);
        DB::table('tf_messages_reply_markup_rows_buttons')->insert([
            'account_id' => self::ACCOUNT,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'id' => 91,
            'position' => 0,
            'parent_position' => 1,
            'constructor' => 'keyboardButton',
            'text' => 'second row',
        ]);

        self::assertSame(2, DB::table('tf_messages_reply_markup_rows')->count());
        self::assertSame(2, DB::table('tf_messages_reply_markup_rows_buttons')->count(), 'one-button-per-row keyboards must coexist, not overwrite');

        DB::table('tf_messages_reply_markup_rows')
            ->where('account_id', self::ACCOUNT)
            ->where('id', 91)
            ->where('position', 0)
            ->delete();

        self::assertSame(1, DB::table('tf_messages_reply_markup_rows')->count());
        self::assertSame(1, DB::table('tf_messages_reply_markup_rows_buttons')->count(), 'only the deleted row\'s button may cascade away');

        $survivor = DB::table('tf_messages_reply_markup_rows_buttons')->first();
        self::assertNotNull($survivor);
        self::assertSame(1, (int) $survivor->parent_position);
        self::assertSame('second row', $survivor->text);
    }

    public function test_participant_orphan_without_channel_is_rejected(): void
    {
        $this->insertAccount();

        $this->expectException(QueryException::class);
        DB::table('tf_channel_participants')->insert([
            'account_id' => self::ACCOUNT,
            'channel_id' => -100777,
            'user_id' => 501558149,
            'constructor' => 'channelParticipant',
            'date' => 1726000000,
        ]);
    }

    public function test_channel_delete_is_restricted_while_participants_exist(): void
    {
        $this->insertAccount();
        $channelId = -1002000111;

        DB::table('tf_channels')->insert([
            'account_id' => self::ACCOUNT,
            'id' => $channelId,
            'constructor' => 'channel',
            'title' => 'Harbor Radio',
        ]);
        DB::table('tf_channel_participants')->insert([
            'account_id' => self::ACCOUNT,
            'channel_id' => $channelId,
            'user_id' => 501558149,
            'constructor' => 'channelParticipant',
            'date' => 1726000000,
        ]);

        try {
            DB::table('tf_channels')->where('account_id', self::ACCOUNT)->where('id', $channelId)->delete();
            self::fail('deleting a channel that still has participants must be rejected');
        } catch (QueryException) {
            // RESTRICT holds — expected.
        }

        DB::table('tf_channel_participants')
            ->where('account_id', self::ACCOUNT)
            ->where('channel_id', $channelId)
            ->delete();
        DB::table('tf_channels')->where('account_id', self::ACCOUNT)->where('id', $channelId)->delete();

        self::assertSame(0, DB::table('tf_channels')->count());
        self::assertSame(0, DB::table('tf_channel_participants')->count());
    }

    public function test_participant_and_channel_model_are_dial_present(): void
    {
        $participant = new TfChannelParticipant([
            'account_id' => self::ACCOUNT,
            'channel_id' => -1,
            'user_id' => 1,
            'constructor' => 'channelParticipant',
        ]);
        self::assertSame('tf_channel_participants', $participant->getTable());
        self::assertSame('tf_channels', (new TfChannel)->getTable());
        self::assertTrue(Schema::hasTable('tf_channels'), 'the canonical peer table the FK leans on must ship');
    }

    private function insertAccount(): void
    {
        DB::table('telegram_accounts')->insert([
            'id' => self::ACCOUNT,
            'label' => 'relation-integrity-'.self::ACCOUNT,
            'type' => 'user',
            'dc_id' => 2,
        ]);
    }

    /**
     * The peer legs a built relation actually carries as where-clauses.
     *
     * READ BACK OFF THE RELATION RATHER THAN RESTATED: the point of these
     * assertions is that the ORM side and the declared foreign key cannot drift
     * apart, so a constant in this test proving the test's own constant would
     * prove nothing. `ResolvesMessagePeerScope` adds the legs as ordinary
     * `where()` clauses because Eloquent 11 takes relation keys as strings and
     * cannot express a composite key (see that trait for the measured
     * TypeError), which means the legs are query state, not key metadata.
     *
     * NOT delegated to the trait. The trait has no such reader: it cannot
     * have one, because a trait method is `private` to each model that uses it
     * and this is a different class. This reader is deliberately the WIDER of
     * the two — it accepts `message_peer_type`/`message_peer_id` too, which
     * the trait's own two-column filter would have thrown away.
     *
     * @param  mixed  $relation
     * @return list<string>
     */
    private function pinnedLegs($relation): array
    {
        $legs = [];
        foreach ($relation->getQuery()->getQuery()->wheres as $where) {
            $column = $where['column'] ?? null;
            if (is_string($column) && in_array($column, ['peer_type', 'peer_id', 'message_peer_type', 'message_peer_id'], true)) {
                $legs[] = $column;
            }
        }

        return $legs;
    }

    /**
     * The declared cross-domain FOREIGN KEYs on a table, read from the BUILT
     * schema — never from a transcription of the migration.
     *
     * @return list<array{columns:list<string>, foreign_table:string, on_delete:string}>
     */
    private function foreignKeys(string $table): array
    {
        return array_map(
            static fn (array $fk): array => [
                'columns' => $fk['columns'],
                'foreign_table' => (string) $fk['foreign_table'],
                'on_delete' => (string) $fk['on_delete'],
            ],
            Schema::getForeignKeys($table),
        );
    }
}
