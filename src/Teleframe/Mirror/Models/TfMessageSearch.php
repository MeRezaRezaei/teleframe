<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Mirror\Models;

use MeRezaRezaei\Teleframe\Schema\Eloquent\AccountScoped;
use MeRezaRezaei\Teleframe\Schema\Eloquent\TfMirrorModel;

/**
 * tf_message_search — the DERIVED, REBUILDABLE inverted index over message
 * text. Not a Telegram fact: it is rebuilt from tf_messages whenever the
 * content changes, and its read side joins candidate ids back onto
 * tf_messages by (account_id, id).
 *
 * Written by MessageSearchIndexer::index() (upserts (account_id, token, id))
 * and pruned by its forget() (deletes by (account_id, id)); read by
 * MessageSearchQuery. Deliberately no FK to tf_messages — a FK here would make
 * every message delete pay for a cascade across the largest table in the
 * schema, so referential integrity is the app layer's job (SafeDelete).
 *
 * KEY: the DDL primary key is COMPOSITE (account_id, token, id), named
 * tf_message_search_pk (2026_09_29_000300:92), with a secondary
 * (account_id, id) index for the forget() path (`:94`). Eloquent has one key
 * slot, so `account_id` is the surrogate — the same convention the existing
 * composite-PK mirror roots already use (TfDialog, TfUpdate, TfQuickReply,
 * TfSavedDialog). It is a poor discriminator on its own: many tokens per
 * account. Composite-key behaviour is inherently PARTIAL — getKey() and
 * find() are ambiguous, so address a row by its natural
 * (account_id, token, id), or query by the indexed pair (account_id, id).
 *
 * No autoincrement and NO timestamps: the migration states the curated dial is
 * deliberately timestamp-free, and a timestamp on a rebuildable index row
 * would be actively misleading (2026_09_29_000300:79-88). TfMirrorModel's
 * $timestamps = false is therefore correct here as inherited.
 *
 * @property int $account_id
 * @property string $token
 * @property int $id
 */
final class TfMessageSearch extends TfMirrorModel
{
    use AccountScoped;

    protected $table = 'tf_message_search';

    /**
     * Eloquent key surrogate: the leading column of the real composite key.
     * A poor discriminator alone (many tokens per account) — see the class
     * docblock; address rows by (account_id, token, id).
     */
    protected $primaryKey = 'account_id';

    protected $guarded = [];

    protected $casts = [
        'account_id' => 'integer',
        'id' => 'integer',
    ];
}
