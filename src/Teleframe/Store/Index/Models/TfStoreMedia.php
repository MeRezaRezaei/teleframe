<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Index\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * tf_store_media row (verbatim S3): the media hash index — one row per
 * indexed media message in a data channel ({account, bucket, msg_id}),
 * carrying the Telegram-native document identity (doc_id/access_hash/
 * file_reference) plus our content sha256. content_sha256 is null until
 * the bytes pass through the cache (lazy hash, S3 spec).
 */
final class TfStoreMedia extends Model
{
    protected $table = 'tf_store_media';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'msg_id' => 'int',
        'doc_id' => 'int',
        'access_hash' => 'int',
        'size' => 'int',
        'indexed_at_unix' => 'int',
    ];
}
