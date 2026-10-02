<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Mirror\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use MeRezaRezaei\Teleframe\Schema\Eloquent\AccountScoped;
use MeRezaRezaei\Teleframe\Schema\Eloquent\TfChildModel;

/**
 * tf_messages_reply_markup_rows — 1:N positioned child of TfMessage
 * (reply_markup.rows, Vector<KeyboardButtonRow>). Each row is one positioned
 * row; the buttons under each row live in the separate
 * tf_messages_reply_markup_rows_buttons table, modelled as
 * TfMessageReplyMarkupRowsButtons and reachable through buttons().
 *
 * @property int $account_id
 * @property int $id
 * @property int $position
 * @property string $constructor
 */
final class TfMessageReplyMarkupRows extends TfChildModel
{
    use AccountScoped;

    protected $table = 'tf_messages_reply_markup_rows';

    protected $primaryKey = 'id';

    protected $guarded = [];

    protected $casts = [
        'account_id' => 'integer',
        'id' => 'integer',
        'position' => 'integer',
    ];

    /**
     * @return array<string, int>
     */
    public function childKey(): array
    {
        return [
            'account_id' => (int) $this->account_id,
            'id' => (int) $this->id,
            'position' => (int) $this->position,
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(TfMessage::class, 'id', 'id');
    }

    /**
     * The buttons of THIS row. `parent_position` is the column that says which
     * row a button hangs under — it is matched against this row's `position`;
     * a button's own `position` is only its index inside the row and must
     * never be joined here.
     *
     * `position` is not unique within a message, so the message key half is
     * pinned as well (`id` is carried unchanged on every button); account_id
     * comes from the AccountScope global scope. Without that leg this relation
     * would also return the buttons of another message's row at the same
     * position — the same silent cross-row collision the composite primary key
     * was widened to kill.
     */
    public function buttons(): HasMany
    {
        $buttons = $this->hasMany(
            TfMessageReplyMarkupRowsButtons::class,
            'parent_position',
            'position',
        );

        $buttons->where('id', $this->getKey());

        return $buttons;
    }
}