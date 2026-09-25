<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store;

use InvalidArgumentException;

/**
 * ReclaimOutcome (Cycle 16 W2): the result of ONE reclaimLocal() decision.
 *
 * Three states, and the distinction between them is the whole point of
 * returning an object rather than a bool:
 *
 *   retained  the policy chose not to free the file (the default,
 *             `retain-local`). Nothing was touched. This is a decision,
 *             not a failure.
 *   reclaimed the index row was proven durable and the local file is gone.
 *   refused   the caller asked for something unsafe — no index row, an
 *             empty file_reference, a non-positive doc_id, or a dry run that
 *             proved the row is not yet durable. Nothing was touched.
 *             `reason` says which.
 *
 * A caller that treats "refused" as "reclaimed" is the bug this type exists to
 * make impossible to write by accident, so the reason is a stable machine
 * token, not prose.
 *
 * Zero-regex: string/type functions only.
 */
final class ReclaimOutcome
{
    public const RETAINED = 'retained';

    public const RECLAIMED = 'reclaimed';

    public const REFUSED = 'refused';

    // Stable reason tokens — callers may switch on these.
    public const REASON_POLICY_RETAINS = 'policy-retains-local';

    public const REASON_NO_INDEX_ROW = 'no-index-row';

    public const REASON_EMPTY_FILE_REFERENCE = 'empty-file-reference';

    public const REASON_INVALID_DOC_ID = 'invalid-doc-id';

    public const REASON_ALREADY_GONE = 'already-gone';

    public const REASON_DRY_RUN = 'dry-run';

    public const REASON_DELETED = 'deleted';

    private const VALID_STATES = [self::RETAINED, self::RECLAIMED, self::REFUSED];

    public function __construct(
        private readonly string $state,
        private readonly string $reason = '',
    ) {
        if (! in_array($state, self::VALID_STATES, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown reclaim state "%s"; expected one of: %s',
                $state,
                implode(', ', self::VALID_STATES),
            ));
        }
    }

    public function state(): string
    {
        return $this->state;
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function isRetained(): bool
    {
        return $this->state === self::RETAINED;
    }

    public function isReclaimed(): bool
    {
        return $this->state === self::RECLAIMED;
    }

    public function isRefused(): bool
    {
        return $this->state === self::REFUSED;
    }

    /**
     * True only when bytes were actually freed. `reclaimed` and `dry-run` are
     * distinct on purpose: a dry run proves the decision WITHOUT deleting, and
     * a caller reporting "reclaimed" from a dry run is lying to an operator
     * about their disk.
     */
    public function freedBytes(): bool
    {
        return $this->state === self::RECLAIMED && $this->reason === self::REASON_DELETED;
    }
}
