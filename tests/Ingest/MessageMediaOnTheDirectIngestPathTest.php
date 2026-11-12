<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;

/**
 * A message's MEDIA reaches the mirror on the DIRECT ingest path.
 *
 * ## What was broken, measured
 *
 * `decomposeChildren()` writes a row only when the catalog declares
 * `parentTf === <this table>`. `tf_message_medias` is a SHARED catalog node
 * (`parentTf = ''`): its identity is the ENCLOSING message's coordinate, and
 * the same node is reachable from other carriers. So the child walk skipped it
 * — and NOTHING ELSE ON THIS PATH WROTE IT. The live bus is unaffected (it
 * takes the mirror route, which runs `MirrorNestedSourceWalker` over the whole
 * update); the direct path is what `Teleclient::ingest()`,
 * `Teleframe::ingest()`, the public ingest API and every history/backfill page
 * use, so those four entry points stored the message and dropped every photo,
 * video, voice note, sticker, file and web preview behind it.
 *
 * MEASURED before the fix, with a real `messageMediaDocument` ingested through
 * `UpdateIngestor::ingest()`: `tf_message_medias = 0`, `tf_documents = 0`,
 * `tf_photos = 0`. The row counts here are therefore the defect in one line.
 *
 * ## Why exact VALUES, not just counts
 *
 * A count proves a row arrived; it does not prove the row is the right one.
 * `access_hash` is a signed TL long and decodes NEGATIVE about half the time,
 * so a fixture asserting it positive would pass a broken encoder and fail a
 * correct one. `peer_id` is asserted as the wire's own value — including a
 * NEGATIVE channel id, which is what Telegram actually sends — and `dc_id` is
 * asserted separately because a plausible-looking `0` default would silently
 * fake it. The key is asserted as the enclosing message's COORDINATE, because
 * Telegram numbers message ids PER CHAT: a media row keyed on the id alone
 * collides across dialogs.
 */
final class MessageMediaOnTheDirectIngestPathTest extends IngestTestCase
{
    private const ACCOUNT = 1;

    protected function ingestTenantIds(): array
    {
        return [self::ACCOUNT];
    }

    /**
     * The document's `access_hash` decodes NEGATIVE — a TL long, not a
     * magnitude. Asserted, not normalised.
     */
    private const DOC_ACCESS_HASH = -9988776655443;

    private const DOC_ID = 5150123456789;

    private const PHOTO_ACCESS_HASH = -424242;

    private const CHANNEL_ID = -1001234;

    /**
     * A real `messageMediaDocument` inside an `updateNewMessage` — the shape a
     * history page and the public API hand to `ingest()`.
     *
     * @return array<string, mixed>
     */
    private static function documentUpdate(): array
    {
        return [
            '_' => 'updateNewMessage',
            'pts' => 1,
            'pts_count' => 1,
            'message' => [
                '_' => 'message',
                'id' => 500,
                'peer_id' => ['_' => 'peerUser', 'user_id' => 42],
                'date' => 1700000000,
                'message' => 'a file',
                'media' => [
                    '_' => 'messageMediaDocument',
                    'document' => [
                        '_' => 'document',
                        'id' => self::DOC_ID,
                        'access_hash' => self::DOC_ACCESS_HASH,
                        'file_reference' => 'AQADAgADEAAD1y3',
                        'date' => 1712345600,
                        'mime_type' => 'image/jpeg',
                        'size' => 88213,
                        'dc_id' => 2,
                        'attributes' => [],
                        'thumbs' => [],
                    ],
                    'spoiler' => false,
                ],
            ],
        ];
    }

    /**
     * A real `messageMediaPhoto` on a CHANNEL message — the negative peer id
     * is deliberate: Telegram channel ids are negative, and a mirror that
     * stores the magnitude would file the media under a peer that does not
     * exist.
     *
     * @return array<string, mixed>
     */
    private static function photoUpdate(): array
    {
        return [
            '_' => 'updateNewMessage',
            'pts' => 2,
            'pts_count' => 1,
            'message' => [
                '_' => 'message',
                'id' => 501,
                'peer_id' => ['_' => 'peerChannel', 'channel_id' => self::CHANNEL_ID],
                'date' => 1700000001,
                'message' => 'a picture',
                'media' => [
                    '_' => 'messageMediaPhoto',
                    'photo' => [
                        '_' => 'photo',
                        'id' => 777,
                        'access_hash' => self::PHOTO_ACCESS_HASH,
                        'file_reference' => 'AQAD',
                        'date' => 1712345601,
                        'dc_id' => 4,
                        'sizes' => [],
                    ],
                    'spoiler' => true,
                ],
            ],
        ];
    }

    /**
     * RED before the fix: `tf_message_medias = 0` and `tf_documents = 0` for a
     * document-bearing message — a backfilled photo/video/file was a message
     * row with its media silently gone.
     */
    public function test_a_document_media_row_and_its_document_place_on_the_direct_path(): void
    {
        (new UpdateIngestor)->ingest(self::documentUpdate(), self::ACCOUNT);

        $media = DB::table('tf_message_medias')->where('account_id', self::ACCOUNT)->sole();
        self::assertSame(500, (int) $media->message_media_id, "the media key is the enclosing message's id");
        self::assertSame(1, (int) $media->peer_type, 'peerUser normalizes to peer_type 1');
        self::assertSame(42, (int) $media->peer_id);
        self::assertSame('messageMediaDocument', $media->constructor, 'the discriminator names the wire ctor');
        self::assertSame(0, (int) $media->spoiler);

        $document = DB::table('tf_documents')->where('account_id', self::ACCOUNT)->sole();
        self::assertSame(self::DOC_ID, (int) $document->id);
        self::assertSame(
            self::DOC_ACCESS_HASH,
            (int) $document->access_hash,
            'the signed access_hash must survive as the wire sent it — NEGATIVE, because it is a TL long',
        );
        self::assertSame(2, (int) $document->dc_id, 'dc_id is a real value, not a defaulted 0');
        self::assertSame('image/jpeg', $document->mime_type);
    }

    /**
     * RED before the fix: a photo had no media row AND no `tf_photos` row.
     *
     * The photo is reached through TWO declarations — `message.media` for the
     * media row and `messageMediaPhoto.photo` for the photo row — so this also
     * proves the walk DESCENDS rather than only matching the first edge.
     */
    public function test_a_photo_media_row_and_its_photo_place_with_the_real_channel_id(): void
    {
        (new UpdateIngestor)->ingest(self::photoUpdate(), self::ACCOUNT);

        $media = DB::table('tf_message_medias')->where('account_id', self::ACCOUNT)->sole();
        self::assertSame(501, (int) $media->message_media_id);
        self::assertSame(3, (int) $media->peer_type, 'peerChannel normalizes to peer_type 3');
        self::assertSame(
            self::CHANNEL_ID,
            (int) $media->peer_id,
            'channel ids are NEGATIVE on the wire and must not be stored as a magnitude',
        );
        self::assertSame('messageMediaPhoto', $media->constructor);
        self::assertSame(1, (int) $media->spoiler, 'the photo is marked spoiler on the wire');

        $photo = DB::table('tf_photos')->where('account_id', self::ACCOUNT)->sole();
        self::assertSame(777, (int) $photo->id);
        self::assertSame(self::PHOTO_ACCESS_HASH, (int) $photo->access_hash);
        self::assertSame(4, (int) $photo->dc_id);
    }

    /**
     * Re-ingesting the same update must UPSERT, not append.
     *
     * Why this matters here specifically: the direct path derives its
     * `tf_updates` key from the payload, so a re-ingest is an ordinary
     * occurrence (a retried page, a resumed backfill) and not a pathology. A
     * second media row would violate the shipped primary key on MySQL and be
     * silently replaced on sqlite, so the count is the portable assertion.
     */
    public function test_re_ingesting_the_same_update_does_not_duplicate_the_media_or_document(): void
    {
        $ingestor = new UpdateIngestor;
        $ingestor->ingest(self::documentUpdate(), self::ACCOUNT);
        $ingestor->ingest(self::documentUpdate(), self::ACCOUNT);

        self::assertSame(1, DB::table('tf_message_medias')->where('account_id', self::ACCOUNT)->count());
        self::assertSame(1, DB::table('tf_documents')->where('account_id', self::ACCOUNT)->count());
    }
}
