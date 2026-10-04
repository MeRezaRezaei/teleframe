<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest\Concerns;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;

/**
 * One realistic decoded payload per classified MTProto endpoint.
 *
 * ## WHY THE LIST IS DERIVED AND THE VALUES ARE HAND-WRITTEN
 *
 * The endpoint SET comes from `EndpointCoverage::classify()` — the same
 * derivation Phase 2 gates. A transcribed list of constructor names is a second
 * copy of the scheme: it drifts the moment the schema pipeline runs, and the
 * coverage claim becomes a lie that still reads as a safety net.
 *
 * The PAYLOAD VALUES are hand-written, because a payload is an observation of
 * what the wire produces and there is nowhere to derive it from. They are
 * shaped as the wire DECODES them — `_` set on every constructor node, vectors
 * as lists, peers as `peerChannel#channel_id` objects — because a fixture built
 * from a convenient shape proves nothing about the shape that arrives. This is
 * the same requirement `EveryCataloguedTableIsReachableTest` states, for the
 * same reason.
 *
 * The shape convention is `HasNestedUpdateFixtures`': `_` on every constructor
 * node, set-flag booleans arriving as EXPLICIT keys, vectors as lists, peers as
 * objects. That trait is deliberately NOT refactored here — another lane
 * depends on it — so this is a sibling that follows the convention rather than
 * an extraction of it.
 *
 * ## THE ACCOUNT
 *
 * One synthetic tenant for every endpoint, so an FK failure names the ENDPOINT
 * rather than a tenant mismatch. Since `7dd07b4a` landed 265 tenant foreign
 * keys, a `tf_*` row carrying an `account_id` is refused outright unless a
 * parent `telegram_accounts` row exists — and the key is `user_id`, not `id`.
 * Each consuming test seeds it; `test_the_worked_example_endpoint_lands_its_row_and_its_nested_rows`
 * proves the seeding is real by inserting rows that need it.
 *
 * ## NO CREDENTIALS
 *
 * Every value here is synthetic: no session string, no real `access_hash` from a
 * live account, no database password. The `access_hash` below is an integer
 * chosen to be obviously fake.
 */
trait HasEndpointFixtures
{
    /** The tenant every endpoint fixture is ingested under. */
    protected static function endpointFixtureAccount(): int
    {
        return 5150;
    }

    /** Message id used by the worked example, distinct per endpoint to avoid key collisions. */
    protected const ENDPOINT_MESSAGE_ID = 770001;

    protected const ENDPOINT_MESSAGE_TEXT = 'endpoint fixture message';

    protected const ENDPOINT_MESSAGE_DATE = 1726000000;

    /** The peer the worked-example message lives in — a USER dialog, via `peerUser`. */
    protected const ENDPOINT_PEER_ID = 501558149;

    /**
     * The `tf_messages.peer_type` the wire's `peerUser` maps to. Written as a
     * literal because it is a CLAIM about the mapping, not a transcription of a
     * column list: if the writer derives a different discriminator for
     * `peerUser`, the worked-example lookup finds nothing and says so.
     */
    protected const ENDPOINT_PEER_TYPE = 1;

    /** A synthetic user, distinct per role so a fabricated key is visible. */
    protected const ENDPOINT_USER_ID = 501558149;

    /**
     * The derived classification, as a plain list of rows.
     *
     * Memoised per process: `TlParser::parseFile()` re-reads and re-parses the
     * whole layer-227 scheme, and a data provider over 175 endpoints would
     * otherwise pay that 175 times.
     *
     * @return list<array{ctor:string,kind:string,tables:list<string>,reason:string}>
     */
    protected static function classifiedEndpoints(): array
    {
        static $cache = null;

        if ($cache !== null) {
            return $cache;
        }

        $scheme = TlParser::parseFile(dirname(__DIR__, 3).'/schema/sources/TL_telegram_v227.tl');

        return $cache = EndpointCoverage::classify(
            $scheme,
            MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme),
        )->endpoints();
    }

    /**
     * Endpoints Phase 3 requires a fixture for: every classified kind.
     *
     * @return list<string>
     */
    protected static function insertableEndpoints(): array
    {
        return array_map(
            static fn (array $e): string => $e['ctor'],
            self::classifiedEndpoints(),
        );
    }

    /**
     * ctor => a decoded payload shaped as the wire produces.
     *
     * ## THE MISSING ~171 ARE DELIBERATE
     *
     * This array holds four payloads, not 175. That is not an oversight to be
     * tidied in one commit: `test_every_classified_endpoint_reaches_the_fact_log`
     * names every missing one, in the failure message, as the project's real
     * backlog made executable. Filling them with invented payloads would prove
     * nothing — an invented payload passes against an invented expectation, and
     * the gate would read as a safety net over 175 endpoints while actually
     * covering four.
     *
     * @return array<string, array<string, mixed>>
     */
    protected static function endpointFixtures(): array
    {
        return [
            // ---- root-fact, with nested sources beneath it ----
            'updateNewMessage' => [
                '_' => 'updateNewMessage',
                'message' => self::messagePayload(self::ENDPOINT_MESSAGE_ID),
                'pts' => 101,
                'pts_count' => 1,
            ],

            'updateDeleteMessages' => [
                '_' => 'updateDeleteMessages',
                'messages' => [self::ENDPOINT_MESSAGE_ID, self::ENDPOINT_MESSAGE_ID + 1],
                'pts' => 102,
                'pts_count' => 2,
            ],

            'updateUserStatus' => [
                '_' => 'updateUserStatus',
                'user_id' => self::ENDPOINT_USER_ID,
                'status' => ['_' => 'userStatusOnline', 'expires' => 1700000600],
            ],

            // ---- the generic fact log is the whole surface ----
            'updateReadHistoryInbox' => [
                '_' => 'updateReadHistoryInbox',
                'folder_id' => 1,
                'peer' => ['_' => 'peerUser', 'user_id' => self::ENDPOINT_USER_ID],
                'max_id' => self::ENDPOINT_MESSAGE_ID,
                'still_unread_count' => 0,
                'pts' => 103,
                'pts_count' => 1,
            ],
        ];
    }

    /**
     * A `message#7600b9d3` shaped as the wire decodes it: `_` set, flag-gated
     * fields present as explicit keys, a peer object, and a media object.
     *
     * The `peerChannel#channel_id` convention is documented on
     * `HasNestedUpdateFixtures`; this uses `peerUser` deliberately, so the two
     * fixtures between them cover both peer shapes rather than one twice.
     *
     * @return array<string, mixed>
     */
    protected static function messagePayload(int $id, int $peerId = self::ENDPOINT_PEER_ID): array
    {
        return [
            '_' => 'message',
            'flags' => (1 << 9), // has media
            'id' => $id,
            'from_id' => ['_' => 'peerUser', 'user_id' => self::ENDPOINT_USER_ID],
            'peer_id' => ['_' => 'peerUser', 'user_id' => $peerId],
            'date' => self::ENDPOINT_MESSAGE_DATE,
            'message' => self::ENDPOINT_MESSAGE_TEXT,
            'media' => [
                '_' => 'messageMediaDocument',
                'document' => [
                    '_' => 'document',
                    'id' => 5150012345678901234,
                    // Synthetic, and obviously so.
                    'access_hash' => -7779317524312221622,
                    'date' => self::ENDPOINT_MESSAGE_DATE,
                    'mime_type' => 'application/pdf',
                    'size' => 4096,
                    'dc_id' => 2,
                ],
            ],
        ];
    }
}
