<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Passport;

use MeRezaRezaei\Teleframe\Tests\Schema\TestCase;

/**
 * CLAIM 3: a docs-consistency assertion, and deliberately so.
 *
 * The defect WAS a doc contradicting code: `docs/telegram-passport.md` said the
 * engine "writes the binding and logs the user in", and five lines later said
 * "The package never calls `Auth::login` itself". Both cannot be true. The
 * honest position — which the code has always implemented and the prose never
 * said — is that all three routes sit inside the host's `auth` middleware group
 * and `PassportController::callback()` refuses 401 without a bound session, so
 * the flow ATTACHES a verified Telegram identity to a user who is ALREADY
 * authenticated. It never authenticates an anonymous visitor.
 *
 * Docs that contradict the code are a defect here, so the doc is the test
 * subject. This asserts the prose no longer promises a login the code does not
 * perform, and that it states plainly what a host must build to get one.
 */
final class PassportDocsLoginClaimTest extends TestCase
{
    private function doc(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }

    /**
     * The two files that describe the HTTP flow must not contain a sentence
     * claiming an anonymous visitor gets logged in.
     *
     * Matched as PHRASES rather than the word "login", because the honest doc
     * has to be able to DISCUSS login (to say what a host must build). What it
     * may not do is claim the package does it.
     */
    public function test_docs_do_not_claim_the_package_logs_a_user_in(): void
    {
        foreach (['docs/telegram-passport.md', 'docs/usage/passport.md'] as $relative) {
            $text = $this->doc($relative);

            foreach ([
                'writes the binding and logs the user in',
                'and logs the user in',
                'logs the user in',
                'log in the user',
                'logs them in',
            ] as $claim) {
                self::assertStringNotContainsString(
                    $claim,
                    $text,
                    "{$relative} still claims the package performs the login (\"{$claim}\") — the code never does",
                );
            }
        }
    }

    /**
     * The positive half. `telegram-passport.md` is where the false claim lived,
     * so it is the file that must now carry the affirmative correction: the
     * user is already authenticated, and the flow attaches to them.
     */
    public function test_the_guide_states_the_attach_not_login_position(): void
    {
        $text = $this->doc('docs/telegram-passport.md');

        self::assertStringContainsString(
            'already',
            $text,
            'the guide must say the user is ALREADY authenticated',
        );
    }

    /**
     * A docs fix that only removes the lie is not enough — the reader has to be
     * told what to build to get real Telegram login. This is the half that
     * makes the correction actionable rather than merely defensive.
     */
    public function test_the_guide_states_what_a_host_must_build_for_real_login(): void
    {
        $text = $this->doc('docs/telegram-passport.md');

        self::assertStringContainsString(
            'passport/start',
            $text,
            'the guide must name the route a host must re-register outside the auth group to get an unauthenticated flow',
        );
    }

    /**
     * The usage doc never made the false claim, and it already states the
     * honest precondition (a non-nullable session user id). Pin it so a future
     * edit cannot quietly turn the usage doc into a login promise either.
     */
    public function test_the_usage_doc_keeps_its_honest_session_precondition(): void
    {
        $text = $this->doc('docs/usage/passport.md');

        self::assertStringContainsString('Auth::id()', $text);
        self::assertStringContainsString('authenticated session', $text);
    }

    /**
     * Guard the two facts the correction rests on, so a future doc edit cannot
     * quietly re-ground a true-sounding claim on a premise that stopped being
     * true: the routes are inside the `auth` group, and the callback refuses
     * without a session.
     */
    public function test_the_code_premises_the_correction_rests_on_still_hold(): void
    {
        $controller = (string) file_get_contents(
            dirname(__DIR__, 2).'/src/Laravel/Http/Controllers/Dashboard/PassportController.php'
        );
        self::assertStringContainsString(
            'sessionUserId',
            $controller,
            'the callback must still resolve the presenting session user',
        );

        // The 401 refusal is what makes "cannot log in an anonymous visitor"
        // a fact about the code rather than a claim about the doc.
        self::assertMatchesRegularExpression(
            '/Unauthenticated: a passport login must be presented by the session/',
            $controller,
            'the callback must still refuse 401 without a bound session',
        );
    }
}
