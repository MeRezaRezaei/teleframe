<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Passport;

use Illuminate\Database\Eloquent\Model;
use MeRezaRezaei\Teleframe\Passport\FieldIdentityResolver;
use MeRezaRezaei\Teleframe\Passport\PassportPayload;
use PHPUnit\Framework\TestCase;

/**
 * FieldIdentityResolver (Cycle 18 completion): the mode `IdentityResolver`
 * documents but which shipped only as a config option that threw
 * "needs FieldIdentityResolver (wave 2)". An advertised option that cannot work
 * is the same defect class as the config-publishing bug — a promise the code
 * does not keep.
 *
 * These tests are mostly about REFUSAL, because that is where a field-mode
 * identity lookup does damage: a payload matching on the wrong key, or on two
 * keys that disagree, would let the wrong human into the wrong account.
 */
final class FieldIdentityResolverTest extends TestCase
{
    /**
     * A payload as Telegram actually sends it: a host-issued nonce is always
     * present (PassportPayload refuses the payload without one), and email /
     * phone arrive as top-level readable scalars.
     *
     * @param  array<string, mixed>  $fields
     */
    private static function payload(array $fields): PassportPayload
    {
        return new PassportPayload(['nonce' => 'nonce-abc', ...$fields]);
    }

    public function test_it_matches_a_verified_email_through_the_injected_seam(): void
    {
        $seen = [];
        $user = new class extends Model {};

        $resolver = new FieldIdentityResolver(
            finder: function (string $column, string $value) use (&$seen, $user): ?Model {
                $seen[] = [$column, $value];

                return $user;
            },
        );

        $resolved = $resolver->resolve(self::payload(['email' => 'a@example.com']), null);

        self::assertSame($user, $resolved);
        self::assertSame([['email', 'a@example.com']], $seen, 'the payload email must be the value looked up');
    }

    public function test_a_phone_payload_uses_the_phone_column(): void
    {
        $seen = [];
        $resolver = new FieldIdentityResolver(
            finder: function (string $column, string $value) use (&$seen): ?Model {
                $seen[] = [$column, $value];

                return null;
            },
        );

        $resolver->resolve(self::payload(['phone' => '+15551234567']), null);

        self::assertSame([['phone', '+15551234567']], $seen);
    }

    public function test_a_payload_whose_vetted_and_plain_values_disagree_is_refused(): void
    {
        // The two surfaces are separate on purpose: plainValue() is Telegram's
        // vetted secure_data list, toArray() is the raw decrypted shape. When
        // they disagree the payload contradicts itself, so neither value is
        // trustworthy and nothing is looked up.
        $calls = 0;
        $resolver = new FieldIdentityResolver(
            finder: function () use (&$calls): ?Model {
                $calls++;

                return new class extends Model {};
            },
        );

        $resolved = $resolver->resolve(new PassportPayload([
            'nonce' => 'nonce-abc',
            'secure_data' => ['email' => ['address' => 'vetted@example.com']],
            'email' => 'different@example.com',
        ]), null);

        self::assertNull($resolved, 'self-contradicting evidence must not resolve');
        self::assertSame(0, $calls, 'and must not reach the lookup');
    }

    public function test_a_vetted_value_is_used_even_when_no_plain_scalar_is_sent(): void
    {
        $seen = [];
        $resolver = new FieldIdentityResolver(
            finder: function (string $column, string $value) use (&$seen): ?Model {
                $seen[] = [$column, $value];

                return null;
            },
        );

        $resolver->resolve(new PassportPayload([
            'nonce' => 'nonce-abc',
            'secure_data' => ['email' => ['address' => 'vetted@example.com']],
        ]), null);

        self::assertSame([['email', 'vetted@example.com']], $seen);
    }

    public function test_a_payload_carrying_both_email_and_phone_is_refused(): void
    {
        // Self-inconsistent evidence is a problem to surface, not a preference
        // to resolve. Picking a winner here is how the wrong account gets
        // logged into.
        $calls = 0;
        $resolver = new FieldIdentityResolver(
            finder: function () use (&$calls): ?Model {
                $calls++;

                return new class extends Model {};
            },
        );

        $resolved = $resolver->resolve(
            self::payload(['email' => 'a@example.com', 'phone' => '+15551234567']),
            null,
        );

        self::assertNull($resolved, 'a payload with both fields must not resolve');
        self::assertSame(0, $calls, 'it must not even reach the lookup');
    }

    public function test_a_payload_with_neither_field_resolves_null(): void
    {
        $resolver = new FieldIdentityResolver(finder: fn (): ?Model => new class extends Model {});

        self::assertNull($resolver->resolve(self::payload(['first_name' => 'ada']), null));
    }

    public function test_no_match_resolves_null_so_the_service_throws_loud(): void
    {
        $resolver = new FieldIdentityResolver(finder: fn (): ?Model => null);

        self::assertNull($resolver->resolve(self::payload(['email' => 'nobody@example.com']), null));
    }

    public function test_an_unknown_user_class_resolves_null_instead_of_fatalling(): void
    {
        // No injected seam: this exercises the guarded Eloquent path with a
        // class name that does not exist. A typo must resolve to null (service
        // throws loud) and never fatal on an unknown symbol.
        $resolver = new FieldIdentityResolver(userClass: 'App\\Models\\DefinitelyNotAClass');

        self::assertNull($resolver->resolve(self::payload(['email' => 'a@example.com']), null));
    }

    public function test_a_seam_returning_a_non_model_is_treated_as_no_match(): void
    {
        $resolver = new FieldIdentityResolver(
            finder: fn (): mixed => new \stdClass,
        );

        self::assertNull(
            $resolver->resolve(self::payload(['email' => 'a@example.com']), null),
            'a seam that returns the wrong type must not leak through as a user',
        );
    }
}
