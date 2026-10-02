<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Console;

use MeRezaRezaei\Teleframe\Backfill\MemoryCursorStore;
use MeRezaRezaei\Teleframe\Core\Services\UserAccountScope;
use MeRezaRezaei\Teleframe\Laravel\Console\BackfillCommand;
use MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase;
use MeRezaRezaei\Teleframe\Tests\Support\FakeUserScope;

/**
 * THE BARE WIRE CTOR. `messages.getDialogs` answers with the page under the
 * BARE type `'dialogs'` — the `messages.` prefix belongs to the TL SCHEME's
 * namespace, not to the decoded result object, so it is not in the `_` a real
 * run sees. The catalog declares its edges under the QUALIFIED ctor
 * (`mirror-catalog.json`: `tf_dialogs <- messages.dialogs.dialogs`,
 * `tf_chats <- messages.dialogs.chats`, `tf_users <- messages.dialogs.users`),
 * and `MirrorNestedSourceWalker::walk()` looks its nested sources up by that
 * exact string. The two spellings disagree, the lookup misses, the walk
 * returns zero facts, and the page is stored as nothing.
 *
 * THE HOLE THIS SUITE FILLS. `BackfillDiscoveryPersistTest` is green and was
 * green while the live run stored nothing, because `DiscoveryScope::page()`
 * hands back the QUALIFIED `'_' => 'messages.dialogs'` — the convenient
 * spelling. A fixture that spoke the convenient spelling could not have caught
 * a defect that only exists in the spelling the wire actually uses, so this
 * file feeds the SAME page with only that one string changed. Everything else
 * — the payload, the expected rows, the expected hash — is `DiscoveryScope`'s,
 * so the two files differ by exactly the defect and by nothing else.
 *
 * WHY THE VALUE, NOT THE COUNT: a row written with `access_hash = 0` satisfies
 * any count assertion and still leaves every `--peer` refused, because
 * `usableHash()` reads 0 as "Telegram has not told us". This is the
 * "looks resolved but is not" shape the whole persister exists to remove, so
 * the assertions below name the hash the payload carried.
 */
final class BackfillBareDialogsCtorTest extends IngestTestCase
{
    private const ACCOUNT = 7;

    /**
     * THE DEFECT. One string different from the green suite's page, and the
     * run must store exactly what the green one stores.
     */
    public function test_a_bare_dialogs_page_persists_its_access_hashes(): void
    {
        $this->bind($this->barePage());

        $this->artisan('teleframe:backfill', ['--account' => self::ACCOUNT, '--discover' => true])
            ->expectsOutputToContain(sprintf('discovered channel:%d', DiscoveryScope::CHANNEL_ID))
            ->assertExitCode(0);

        $db = $this->db();

        self::assertSame(
            DiscoveryScope::USER_HASH,
            (string) $db->table('tf_users_access_hash')->where('id', DiscoveryScope::USER_ID)->value('access_hash'),
            "a page the wire spells '_' => 'dialogs' must store the hash the payload carried; "
            .'a bare ctor that reached the route as-is wrote nothing at all',
        );
        self::assertSame(
            1,
            (int) $db->table('tf_users_access_hash')->count(),
            'exactly the one user of the page companion users vector',
        );
        self::assertSame(
            3,
            (int) $db->table('tf_dialogs')->count(),
            'and the page dialogs vector, which is the third declared edge',
        );
        self::assertSame(
            12424,
            (int) $db->table('tf_dialogs')->where('peer_id', DiscoveryScope::CHANNEL_ID)->value('top_message'),
            'row payloads are unchanged by qualifying the ctor: the dialog keeps the top_message it carried',
        );
    }

    /**
     * THE REGRESSION GUARD, in the direction that already worked. Qualifying
     * must be IDEMPOTENT: a page that already arrives qualified is stored
     * exactly once, not dropped by a second prefixing or doubled by a second
     * walk of the same vectors.
     */
    public function test_the_qualified_page_still_persists(): void
    {
        $this->bind((new DiscoveryScope)->page());

        $this->artisan('teleframe:backfill', ['--account' => self::ACCOUNT, '--discover' => true])
            ->assertExitCode(0);

        $db = $this->db();

        self::assertSame(
            DiscoveryScope::USER_HASH,
            (string) $db->table('tf_users_access_hash')->where('id', DiscoveryScope::USER_ID)->value('access_hash'),
            'the already-qualified spelling is the one the existing suite uses; it must keep working',
        );
        self::assertSame(
            1,
            (int) $db->table('tf_users_access_hash')->count(),
            'qualifying an already-qualified ctor must not write the row twice',
        );
    }

    /**
     * WHY THE GUARD IS STILL THERE. Qualifying the ctor is not a licence to
     * route everything: `messages.dialogsNotModified` carries no dialogs /
     * users / chats at all (it is the walk's terminal page), so it declares no
     * facts and a route call on it provably writes nothing.
     */
    public function test_dialogs_not_modified_still_stores_nothing(): void
    {
        $this->bind([
            '_' => 'messages.dialogsNotModified',
            'dialogs' => [],
            'messages' => [],
            'chats' => [],
            'users' => [],
        ]);

        $this->artisan('teleframe:backfill', ['--account' => self::ACCOUNT, '--discover' => true])
            ->assertExitCode(0);

        $db = $this->db();

        self::assertSame(0, (int) $db->table('tf_dialogs')->count(), 'the terminal page declares no facts');
        self::assertSame(0, (int) $db->table('tf_users_access_hash')->count(), 'and carries no companion vector');
    }

    /**
     * `DiscoveryScope`'s page with ONLY the `_` rewritten to the bare wire
     * spelling. Array union, not array merge: the left operand's `_` wins and
     * the payload keeps every key `DiscoveryScope` put there, so the two
     * fixtures cannot drift apart in anything but the one string under test.
     *
     * @return array<string, mixed>
     */
    private function barePage(): array
    {
        return ['_' => 'dialogs'] + (new DiscoveryScope)->page();
    }

    /**
     * @param  array<string, mixed>  $page  the one `messages.getDialogs` answer
     */
    private function bind(array $page): FakeUserScope
    {
        $scope = new class($page) extends FakeUserScope
        {
            /** @param array<string, mixed> $page */
            public function __construct(private readonly array $page)
            {
                parent::__construct();
            }

            /** @param array<string, mixed> $params */
            public function call(string $method, array $params = []): array
            {
                $this->calls[] = ['method' => $method, 'params' => $params];

                if ($method === 'messages.getDialogs') {
                    return $this->page;
                }

                return match ($method) {
                    'messages.getHistory' => ['_' => 'messages.messagesSlice', 'count' => 0, 'messages' => []],
                    default => parent::call($method, $params),
                };
            }
        };

        $this->app->instance(BackfillCommand::SCOPE_RESOLVER_KEY, static fn (): UserAccountScope => $scope);
        $this->app->bind(
            BackfillCommand::INGESTER_KEY,
            static fn (): callable => static fn (int $accountId): callable => static fn (array $batch): array => ['ingested' => 0],
        );
        $this->app->bind(
            BackfillCommand::CURSOR_STORE_KEY,
            static fn (): callable => static fn (int $accountId): MemoryCursorStore => new MemoryCursorStore,
        );

        return $scope;
    }

    private function db(): \Illuminate\Database\Connection
    {
        return $this->app->make('db')->connection();
    }
}
