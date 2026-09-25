<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store;

use InvalidArgumentException;

/**
 * ReferencePolicy (Cycle 16 W2, verbatim 2026-09-24 "this kind is very
 * important it helps keeping storage of laravel free … since we delete
 * something in main laravel storage but its hash in telegram is still in
 * database and the file is in the channel we can store big data and keep our
 * hot data and cold data intact").
 *
 * W1 built the ADDRESSING half — MediaReference + publishByReference make a
 * stored Telegram file_reference sufficient to re-publish a document with zero
 * bytes re-uploaded. This is the FREEING half: once the tf_store_media row is
 * durable, the local Laravel file is no longer the source of truth and can be
 * deleted. Until the row exists, the local file is the ONLY copy, and losing
 * it is data loss.
 *
 * The policy therefore has exactly two states, and the default is the safe one:
 *
 *   retain-local             (DEFAULT) never touches the filesystem. Byte-for-byte
 *                            the pre-Cycle-16 behaviour, so adopting this class
 *                            changes nothing until an operator opts in.
 *   drop-local-after-index   frees the file ONLY after the index row is proven
 *                            durable. Never before — that ordering is the whole
 *                            point of the class.
 *
 * The policy is a dumb value object: it decides, it never acts. Deletion is
 * performed by an INJECTED callable, because src/Teleframe/ must stay
 * plain-PHP-constructible (bin/standalone-smoke.php forbids Illuminate there)
 * and because a policy that can reach a disk on its own is a policy nobody can
 * dry-run.
 *
 * Every refusal is an InvalidArgumentException (the caller asked for something
 * unsafe) or a loud RuntimeException at the call site — never a silent skip,
 * which is the failure mode that would turn "we keep hot data and cold data
 * intact" into silent data loss.
 *
 * Zero-regex: string/type functions only.
 */
final class ReferencePolicy
{
    public const RETAIN_LOCAL = 'retain-local';

    public const DROP_LOCAL_AFTER_INDEX = 'drop-local-after-index';

    private const VALID = [self::RETAIN_LOCAL, self::DROP_LOCAL_AFTER_INDEX];

    private function __construct(private readonly string $mode) {}

    /**
     * The default policy: never touches the filesystem.
     */
    public static function retainLocal(): self
    {
        return new self(self::RETAIN_LOCAL);
    }

    /**
     * Frees the local file once the index row is proven durable.
     */
    public static function dropLocalAfterIndex(): self
    {
        return new self(self::DROP_LOCAL_AFTER_INDEX);
    }

    /**
     * Build from a config/env string. Anything unrecognised is a LOUD failure:
     * silently falling back to `retain-local` would hide a typo that an
     * operator believes is reclaiming disk.
     */
    public static function fromString(?string $mode): self
    {
        // Unset OR blank (a whitespace-only env var) both mean "not configured",
        // which is the safe policy. An operator whose TELEFRAME_REFERENCE_POLICY
        // is accidentally a space must not get a loud failure at boot, and must
        // certainly not get deletion.
        if ($mode === null || trim($mode) === '') {
            return self::retainLocal();
        }

        return self::of($mode);
    }

    /**
     * @throws InvalidArgumentException on an unknown mode.
     */
    public static function of(string $mode): self
    {
        $normalised = strtolower(trim($mode));
        if (! in_array($normalised, self::VALID, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown reference policy "%s"; expected one of: %s',
                $mode,
                implode(', ', self::VALID),
            ));
        }

        return new self($normalised);
    }

    public function mode(): string
    {
        return $this->mode;
    }

    /**
     * True when this policy is allowed to free a local file. A false here must
     * short-circuit BEFORE any filesystem call is attempted.
     */
    public function reclaims(): bool
    {
        return $this->mode === self::DROP_LOCAL_AFTER_INDEX;
    }

    /**
     * Whether a proven-durable index row permits deletion.
     *
     * The two arguments are deliberately separate: `reclaims()` is the operator's
     * standing choice, and `indexIsDurable()` is the per-call proof. Passing
     * both through the same method is how "delete then index" bugs happen.
     */
    public function permitsReclaim(bool $indexIsDurable): bool
    {
        return $this->reclaims() && $indexIsDurable;
    }

    /**
     * The outcome of one reclaimLocal() decision. Returned instead of a bare
     * bool so a caller (or a test) can tell "kept on purpose" from "refused,
     * and here is why" — the difference is exactly the one an operator needs
     * when a disk keeps growing.
     */
    public function result(string $state, string $reason = ''): ReclaimOutcome
    {
        return new ReclaimOutcome($state, $reason);
    }
}
