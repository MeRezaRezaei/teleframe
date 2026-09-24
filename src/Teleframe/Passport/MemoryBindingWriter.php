<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * In-memory binding writer — array/fake impl (tests, unconfigured, plain-PHP).
 *
 * The inert default posture (design §1 — every class constructs with
 * memory/fake seams): records binding rows in a plain array instead of
 * Eloquent, so `PassportLoginService` is fully testable and the unconfigured
 * module is byte-for-byte silent until someone actually calls login(). Zero
 * container, zero Eloquent, zero facade calls.
 *
 * Row shape mirrors the `tl_user_bindings` columns the real writer touches:
 * `['tg_id' => int, 'account_id' => ?int, 'user' => object]`. `last()` returns
 * null when nothing has been bound yet.
 */
final class MemoryBindingWriter implements BindingWriter
{
    /** @var list<array{tg_id: int, account_id: ?int, user: object}> */
    private array $rows = [];

    public function bind(int $tgId, ?int $accountId, object $user): mixed
    {
        $row = ['tg_id' => $tgId, 'account_id' => $accountId, 'user' => $user];

        $this->rows[] = $row;

        return $row;
    }

    /** @return list<array{tg_id: int, account_id: ?int, user: object}> */
    public function rows(): array
    {
        return $this->rows;
    }

    /** @return array{tg_id: int, account_id: ?int, user: object}|null */
    public function last(): ?array
    {
        return $this->rows === [] ? null : $this->rows[array_key_last($this->rows)];
    }
}
