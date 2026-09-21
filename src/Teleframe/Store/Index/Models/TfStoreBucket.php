<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Index\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * tf_store_buckets row (verbatim S5): the local truth for a managed
 * channel — one row per {account, bucket} with the Telegram channel
 * identity and its kind (store/data/backup, from the title prefix).
 * Plain Eloquent model on the store truth tables; the store index layers
 * all querying behind StoreIndexContract (no global account scope here —
 * the index filters by account_id explicitly).
 */
final class TfStoreBucket extends Model
{
    protected $table = 'tf_store_buckets';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'channel_id' => 'int',
        'access_hash' => 'int',
        'created_at_unix' => 'int',
    ];
}
