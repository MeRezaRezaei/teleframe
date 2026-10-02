<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Mirror\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MeRezaRezaei\Teleframe\Schema\Eloquent\AccountScoped;
use MeRezaRezaei\Teleframe\Schema\Eloquent\TfChildModel;

/**
 * tf_messages_reply_markup_rows — 1:N positioned child of TfMessage
 * (reply_markup.rows, Vector<KeyboardButtonRow>). Each row is one positioned
 * row; the buttons under each row live in the separate
 * tf_messages_reply_markup_rows_buttons table (blocked behind its
 * parent_position migration, deliberately not modelled here).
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
}