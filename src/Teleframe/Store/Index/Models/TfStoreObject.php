<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Index\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * tf_store_objects row (verbatim S2/S4): the object index — bucket + name
 * as the natural key, sealed/raw mode, byte size, the chunk plan
 * (ChunkPlanner rows as JSON: n/offset/size/per-chunk sha256) and the
 * TFSTORE1 metadata payload that was posted alongside. chunks/metadata
 * are cast to arrays (the DB columns are JSON text).
 */
final class TfStoreObject extends Model
{
    protected $table = 'tf_store_objects';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'size' => 'int',
        'chunks' => 'array',
        'metadata' => 'array',
        'created_at_unix' => 'int',
        'updated_at_unix' => 'int',
    ];
}
