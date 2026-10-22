<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactDecomposer;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorNestedSourceWalker;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use MeRezaRezaei\Teleframe\Tests\Schema\TestCase;

final class MirrorFactDecomposerKillsTest extends TestCase
{
    private const ACCOUNT = 42;

    private const TL = __DIR__.'/../../..'.'/schema/sources/TL_telegram_v227.tl';

    private MirrorFactDecomposer $decomposer;

    private MirrorCatalog $catalog;

    private TlScheme $tl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tl = TlParser::parseFile(dirname(__DIR__, 3).'/schema/sources/TL_telegram_v227.tl');
        $this->catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $this->tl);
        $resolver = new MirrorTableResolver($this->catalog, $this->tl);
        $this->decomposer = new MirrorFactDecomposer($resolver, $this->catalog);
    }

    private function decompose(string $tfName, array $payload): array
    {
        return $this->decomposer->decompose($tfName, self::ACCOUNT, $payload);
    }

    public function test_ctor_string_cast(): void
    {
        $ctor = new class
        {
            public function __toString(): string
            {
                return 'user';
            }
        };
        $result = $this->decompose('tf_users', ['_' => $ctor, 'id' => 101]);
        self::assertSame([], $result['clues']);
        self::assertNotEmpty($result['rows']);
    }

    public function test_boolean_absent_defaults_zero(): void
    {
        $result = $this->decompose('tf_users', ['_' => 'user', 'id' => 101]);
        $row = $result['rows'][0]['row'];
        self::assertSame(0, $row['self']);
    }

    public function test_boolean_present_true_is_int(): void
    {
        $result = $this->decompose('tf_users', ['_' => 'user', 'id' => 101, 'verified' => true]);
        $row = $result['rows'][0]['row'];
        self::assertSame(1, $row['verified']);
    }

    public function test_key_value_non_dotted_present(): void
    {
        $result = $this->decompose('tf_users', ['_' => 'user', 'id' => 101]);
        $row = $result['rows'][0]['row'];
        self::assertSame(101, $row['id']);
        self::assertSame([], $result['clues']);
    }

    public function test_key_value_nested_missing_clue(): void
    {
        $result = $this->decompose('tf_saved_star_gifts', [
            '_' => 'savedStarGift',
            'date' => 1712345702,
            'gift' => ['_' => 'starGift', 'stars' => 25],
        ]);
        self::assertNotEmpty($result['clues']);
        self::assertStringContainsString("keying column 'id' missing from payload (supplied by 'gift.id')", $result['clues'][0]);
    }

    public function test_cast_value_int(): void
    {
        $result = $this->decompose('tf_users', ['_' => 'user', 'id' => 101.5]);
        $row = $result['rows'][0]['row'];
        self::assertSame(101, $row['id']);
    }

    public function test_positioned_vector_list_nonsequential_accepted(): void
    {
        $out = $this->decomposer->decompose('tf_message_actions', self::ACCOUNT, $this->actionPayload($this->catalog, [0 => 4242, 2 => 7777]));
        self::assertSame([], $out['clues']);
        $positions = array_column($this->childRows($out['rows'], 'tf_message_actions_users'), 'position');
        self::assertSame([0, 1], $positions);
    }

    public function test_scalar_float_element_accepted(): void
    {
        $out = $this->decomposer->decompose('tf_message_actions', self::ACCOUNT, $this->actionPayload($this->catalog, [4242, 1.5, 8888]));
        self::assertSame([], $out['clues']);
        self::assertCount(3, $this->childRows($out['rows'], 'tf_message_actions_users'));
    }

    public function test_unplaceable_element_clue_exact(): void
    {
        $out = $this->decomposer->decompose('tf_message_actions', self::ACCOUNT, $this->actionPayload($this->catalog, [4242, null, 8888]));
        self::assertCount(1, $out['clues']);
        self::assertSame(
            "tf_message_actions_users: vector element 1 of 'users' is neither a payload object nor a storable scalar (type null) — cannot place the fact; the tf_message_actions_users row at position 1 is not written and the remaining elements keep their wire ordinals, so the list has a hole where this element was",
            $out['clues'][0]
        );
    }

    public function test_vector_items_unwrap(): void
    {
        $out = $this->decomposer->decompose('tf_message_actions', self::ACCOUNT, $this->actionPayload($this->catalog, [1 => 4242, 2 => 7777]));
        $positions = array_column($this->childRows($out['rows'], 'tf_message_actions_users'), 'position');
        self::assertSame([0, 1], $positions);
    }

    public function test_union_child_ctor_string_cast(): void
    {
        $ctor = new class
        {
            public function __toString(): string
            {
                return 'messageEntityBold';
            }
        };
        $result = $this->decompose('tf_messages', [
            '_' => 'message',
            'id' => 1,
            'peer_id' => ['_type' => 2, '_id' => 900],
            'date' => 1726000000,
            'message' => 'hi',
            'entities' => [
                ['_' => $ctor, 'offset' => 0, 'length' => 2],
            ],
        ]);
        $entityRows = array_values(array_filter($result['rows'], static fn ($r) => $r['table'] === 'tf_messages_entities'));
        self::assertNotEmpty($entityRows);
        self::assertSame('messageEntityBold', $entityRows[0]['row']['constructor']);
    }

    public function test_bare_child_parent_ctor_fallback(): void
    {
        $result = $this->decompose('tf_users', [
            '_' => 'user',
            'id' => 101,
            'usernames' => [
                ['username' => 'foo', 'active' => true],
            ],
        ]);
        $childRows = array_values(array_filter($result['rows'], static fn ($r) => $r['table'] === 'tf_users_usernames'));
        self::assertNotEmpty($childRows);
        self::assertArrayHasKey('constructor', $childRows[0]['row']);
        self::assertSame('user', $childRows[0]['row']['constructor']);
    }

    public function test_bare_child_boolean_absent_zero(): void
    {
        $result = $this->decompose('tf_users', [
            '_' => 'user',
            'id' => 101,
            'usernames' => [
                ['username' => 'foo'],
            ],
        ]);
        $childRows = array_values(array_filter($result['rows'], static fn ($r) => $r['table'] === 'tf_users_usernames'));
        self::assertNotEmpty($childRows);
        self::assertSame(0, $childRows[0]['row']['active']);
    }

    public function test_bare_child_boolean_present_one(): void
    {
        $result = $this->decompose('tf_users', [
            '_' => 'user',
            'id' => 101,
            'usernames' => [
                ['username' => 'foo', 'active' => true],
            ],
        ]);
        $childRows = array_values(array_filter($result['rows'], static fn ($r) => $r['table'] === 'tf_users_usernames'));
        self::assertNotEmpty($childRows);
        self::assertSame(1, $childRows[0]['row']['active']);
    }

    public function test_fill_peer_half_missing_clue_candidate(): void
    {
        $result = $this->decompose('tf_messages', [
            '_' => 'message',
            'id' => 1,
            'date' => 1726000000,
            'message' => 'hi',
        ]);
        // missing peer_id -> clue
        $peerClues = array_values(array_filter($result['clues'], static fn ($c) => str_contains($c, 'peer column')));
        self::assertNotEmpty($peerClues);
        self::assertStringContainsString("peer column 'peer' missing", $peerClues[0]);
    }

    public function test_fill_peer_half_peer_spelling_accepted(): void
    {
        $result = $this->decompose('tf_messages', [
            '_' => 'message',
            'id' => 1,
            'peer' => ['_type' => 2, '_id' => 900],
            'date' => 1726000000,
            'message' => 'hi',
        ]);
        // should place row (peer found via 'peer' spelling)
        $rows = $result['rows'];
        self::assertNotEmpty($rows);
        $row = $rows[0]['row'];
        self::assertSame(2, $row['peer_id_type'] ?? $row['peer_type'] ?? null);
    }

    public function test_positioned_string_keyed_assoc_clues(): void
    {
        $out = $this->decomposer->decompose('tf_message_actions', self::ACCOUNT, $this->actionPayload($this->catalog, ['a' => 4242]));
        self::assertNotEmpty($out['clues']);
    }

    public function test_scalar_string_element_accepted(): void
    {
        $out = $this->decomposer->decompose('tf_message_actions', self::ACCOUNT, $this->actionPayload($this->catalog, [4242, 'hello', 8888]));
        self::assertSame([], $out['clues']);
        self::assertCount(3, $this->childRows($out['rows'], 'tf_message_actions_users'));
    }

    public function test_bare_child_ctor_object_cast(): void
    {
        $ctor = new class
        {
            public function __toString(): string
            {
                return 'user';
            }
        };
        $result = $this->decompose('tf_users', [
            '_' => 'user',
            'id' => 101,
            'usernames' => [
                ['_' => $ctor, 'username' => 'foo', 'active' => true],
            ],
        ]);
        $childRows = array_values(array_filter($result['rows'], static fn ($r) => $r['table'] === 'tf_users_usernames'));
        self::assertNotEmpty($childRows);
        self::assertSame('user', $childRows[0]['row']['constructor']);
    }

    public function test_fill_peer_half_missing_peer_id_clue_absent(): void
    {
        $result = $this->decompose('tf_messages', [
            '_' => 'message',
            'id' => 1,
            'date' => 1726000000,
            'message' => 'hi',
        ]);
        $joined = implode("\n", $result['clues']);
        self::assertStringNotContainsString("peer column 'peer_id' missing", $joined);
    }

    public function test_mixed_peer_id_zero_clue(): void
    {
        $result = $this->decompose('tf_messages', [
            '_' => 'message',
            'id' => 1,
            'peer_id' => ['_type' => 2, '_id' => 0],
            'date' => 1726000000,
            'message' => 'hi',
        ]);
        self::assertNotEmpty($result['clues']);
    }

    public function test_break_not_overwrite(): void
    {
        $result = $this->decomposer->decompose('tf_messages', self::ACCOUNT, [
            '_' => 'message',
            'id' => 1,
            'peer_id' => ['_type' => 2, '_id' => 900],
            'from_id' => ['_type' => 1, '_id' => 5, 'from_id' => ['_type' => 3, '_id' => 7]],
            'date' => 1726000000,
            'message' => 'hi',
        ]);
        $childRows = array_values(array_filter($result['rows'], static fn ($r) => $r['table'] === 'tf_messages_from_id'));
        self::assertNotEmpty($childRows);
        self::assertSame(3, $childRows[0]['row']['from_id_type']);
    }

    public function test_key_missing_clue_includes_cannot_place_suffix(): void
    {
        $result = $this->decompose('tf_users', ['_' => 'user', 'verified' => true]);
        $keyClues = array_values(array_filter($result['clues'], static fn ($c) => str_contains($c, "keying column 'id' missing")));
        self::assertNotEmpty($keyClues);
        self::assertStringContainsString(' — cannot place the fact', $keyClues[0]);
    }

    public function test_missing_key_column_does_not_abort_subsequent_columns(): void
    {
        $result = $this->decompose('tf_users', ['_' => 'user', 'verified' => true]);
        $row = $result['rows'][0]['row'];
        self::assertArrayHasKey('verified', $row);
        self::assertSame(1, $row['verified']);
    }

    public function test_positioned_invalid_list_does_not_abort_subsequent_children(): void
    {
        $result = $this->decomposer->decompose('tf_messages', self::ACCOUNT, [
            '_' => 'message',
            'id' => 1,
            'peer_id' => ['_type' => 2, '_id' => 900],
            'date' => 1726000000,
            'message' => 'hi',
            'entities' => 'bad',
            'views' => 5,
        ]);
        $views = array_values(array_filter($result['rows'], static fn ($r) => $r['table'] === 'tf_messages_views'));
        self::assertNotEmpty($views);
    }

    public function test_peer_type_zero_emits_unresolvable_clue(): void
    {
        $result = $this->decompose('tf_messages', [
            '_' => 'message',
            'id' => 1,
            'peer_id' => ['_type' => 0, '_id' => 900],
            'date' => 1726000000,
            'message' => 'hi',
        ]);
        self::assertNotEmpty($result['clues']);
        $joined = implode("\n", $result['clues']);
        self::assertStringContainsString('not resolvable to a canonical peer', $joined);
    }

    public function test_unresolvable_peer_does_not_write_zero(): void
    {
        $result = $this->decompose('tf_messages', [
            '_' => 'message',
            'id' => 1,
            'peer_id' => ['_type' => 2, '_id' => 0],
            'date' => 1726000000,
            'message' => 'hi',
        ]);
        $row = $result['rows'][0]['row'];
        self::assertArrayNotHasKey('peer_type', $row);
        self::assertArrayNotHasKey('peer_id', $row);
    }

    // helpers
    private function actionPayload(MirrorCatalog $catalog, array $users): array
    {
        $facts = (new MirrorNestedSourceWalker($catalog))->collect([
            '_' => 'messages.messages',
            'messages' => [[
                '_' => 'messageService',
                'id' => 5000112,
                'peer_id' => ['_' => 'peerChat', 'chat_id' => 1232026269],
                'date' => 1712345701,
                'action' => [
                    '_' => 'messageActionChatCreate',
                    'title' => 'brand new group',
                    'users' => $users,
                ],
            ]],
            'chats' => [],
            'users' => [],
        ]);

        return $facts[0]['payload'];
    }

    private function childRows(array $rows, string $childTfName): array
    {
        $out = [];
        foreach ($rows as $row) {
            if ($row['table'] !== $childTfName) {
                continue;
            }
            $out[] = [
                'position' => (int) $row['row']['position'],
                'value' => $row['row']['value'] ?? null,
            ];
        }

        return $out;
    }
}
