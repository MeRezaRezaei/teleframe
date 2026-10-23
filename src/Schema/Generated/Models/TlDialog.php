<?php

// GENERATED — do not edit; run artisan teleframe:regenerate

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Generated\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use MeRezaRezaei\Teleframe\Mirror\Models\ResolvesEntityPeer;
use MeRezaRezaei\Teleframe\Schema\Eloquent\AccountScoped;
use MeRezaRezaei\Teleframe\Schema\Eloquent\TlAnchorModel;

/**
 * Eloquent model for the shipped mirror table `tf_dialogs`.
 *
 * Columns, casts and relations are REFLECTED from the executed shipped DDL, not
 * transcribed and not inferred from names — see ModelGenerator.
 *
 * A relation appears here in one of two shapes, and the docblock on each says
 * which: one where the engine DECLARES a foreign key, and one HORIZONTAL — an
 * entity-to-entity edge derived from an inline `{base}_type` + `{base}_id` peer
 * pair or from a catalog-declared scalar entity column, which no constraint can
 * express. See HorizontalEntityRelations for why those are not FKs.
 *
 * Relations declared on this table: 7.
 */
final class TlDialog extends TlAnchorModel
{
    use ResolvesEntityPeer;

    use AccountScoped;

    protected $table = 'tf_dialogs';

    protected $guarded = [];

    /** No autoincrement anywhere on the mirror: keys are Telegram-native. */
    public $incrementing = false;

    /**
     * Eloquent gets ONE scalar key. The real key is the composite (account_id, peer_type, peer_id),
     * which the database enforces; `peer_id` is total only WITHIN an account, and
     * AccountScope guarantees that. So `find()` is account-scoped by construction:
     * reach for a relation or an explicit where, never a bare find().
     */
    protected $primaryKey = 'peer_id';

    public $timestamps = false;

    /**
     * Derived from the type the ENGINE reports for each column — never from a
     * docblock, and never from SQLite, whose affinity collapses integer(),
     * bigInteger() and tinyInteger() alike and drops width and signedness.
     *
     * @var array<string,string>
     */
    protected $casts = [
        'account_id' => 'int',
        'peer_type' => 'int',
        'peer_id' => 'int',
        'constructor' => 'string',
        'top_message' => 'int',
        'read_inbox_max_id' => 'int',
        'read_outbox_max_id' => 'int',
        'unread_count' => 'int',
        'unread_mentions_count' => 'int',
        'unread_reactions_count' => 'int',
        'unread_poll_votes_count' => 'int',
        'unread_muted_peers_count' => 'int',
        'unread_unmuted_peers_count' => 'int',
        'unread_muted_messages_count' => 'int',
        'unread_unmuted_messages_count' => 'int',
        'pinned' => 'boolean',
        'unread_mark' => 'boolean',
        'view_forum_as_messages' => 'boolean',
    ];

    /** Declared foreign key (1:N): `tf_dialogs_draft`(account_id, peer_type, peer_id) -> `tf_dialogs`(account_id, peer_type, peer_id), ON DELETE CASCADE. Keyed on `peer_id` = `peer_id`; the `account_id` leg is enforced by AccountScope and the full constraint by the database. */
    public function dialogsDraft(): HasMany
    {
        return $this->hasMany(TfDialogsDraft::class, 'peer_id', 'peer_id');
    }

    /** Declared foreign key (1:N): `tf_dialogs_folder`(account_id, peer_type, peer_id) -> `tf_dialogs`(account_id, peer_type, peer_id), ON DELETE CASCADE. Keyed on `peer_id` = `peer_id`; the `account_id` leg is enforced by AccountScope and the full constraint by the database. */
    public function dialogsFolder(): HasMany
    {
        return $this->hasMany(TfDialogsFolder::class, 'peer_id', 'peer_id');
    }

    /** Declared foreign key (1:N): `tf_dialogs_folder_id`(account_id, peer_type, peer_id) -> `tf_dialogs`(account_id, peer_type, peer_id), ON DELETE CASCADE. Keyed on `peer_id` = `peer_id`; the `account_id` leg is enforced by AccountScope and the full constraint by the database. */
    public function dialogsFolderId(): HasMany
    {
        return $this->hasMany(TfDialogsFolderId::class, 'peer_id', 'peer_id');
    }

    /** Declared foreign key (1:N): `tf_dialogs_notify_settings`(account_id, peer_type, peer_id) -> `tf_dialogs`(account_id, peer_type, peer_id), ON DELETE CASCADE. Keyed on `peer_id` = `peer_id`; the `account_id` leg is enforced by AccountScope and the full constraint by the database. */
    public function dialogsNotifySettings(): HasMany
    {
        return $this->hasMany(TfDialogsNotifySettings::class, 'peer_id', 'peer_id');
    }

    /** Declared foreign key (1:N): `tf_dialogs_pts`(account_id, peer_type, peer_id) -> `tf_dialogs`(account_id, peer_type, peer_id), ON DELETE CASCADE. Keyed on `peer_id` = `peer_id`; the `account_id` leg is enforced by AccountScope and the full constraint by the database. */
    public function dialogsPts(): HasMany
    {
        return $this->hasMany(TfDialogsPts::class, 'peer_id', 'peer_id');
    }

    /** Declared foreign key (1:N): `tf_dialogs_ttl_period`(account_id, peer_type, peer_id) -> `tf_dialogs`(account_id, peer_type, peer_id), ON DELETE CASCADE. Keyed on `peer_id` = `peer_id`; the `account_id` leg is enforced by AccountScope and the full constraint by the database. */
    public function dialogsTtlPeriod(): HasMany
    {
        return $this->hasMany(TfDialogsTtlPeriod::class, 'peer_id', 'peer_id');
    }

    /** HORIZONTAL, not a foreign key. `tf_dialogs`.`peer_type` is a `tinyint` discriminator and `tf_dialogs`.`peer_id` the Telegram peer id beside it, and one FK cannot branch on a type int (2026_09_14_299999:25-31). Resolves against `tf_users`, `tf_chats` or `tf_channels` by the discriminator, pinned to this account. Null when the discriminator is 0 — Telegram did not send a peer — and RAISES on a discriminator outside the enum rather than returning an empty relation, which is what a wrong key produces. */
    public function peer(): ?BelongsTo
    {
        return $this->entityPeer('peer_type', 'peer_id');
    }
}
