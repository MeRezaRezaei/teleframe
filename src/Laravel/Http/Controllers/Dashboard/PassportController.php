<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Http\Controllers\Dashboard;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\View\View as ContractView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use MeRezaRezaei\Teleframe\Passport\LoginResult;
use MeRezaRezaei\Teleframe\Passport\PassportConfig;
use MeRezaRezaei\Teleframe\Passport\PassportLoginException;
use MeRezaRezaei\Teleframe\Passport\PassportLoginService;

/**
 * The Telegram Passport LOGIN surface — the HTTP half the engine never had.
 *
 * `PassportLoginService::issueNonce()` documents that "the nonce travels to
 * Telegram inside the passport request, OUT of the package" — so before this
 * controller, a host had to hand-write the entire loop. Two endpoints close
 * it, both inside the dashboard route group (therefore behind the host's
 * `web` + `auth` middleware: a passport login can never be started without a
 * Laravel session, and the session is what the nonce is bound to):
 *
 *   start    — issues a one-time nonce bound to the AUTHENTICATED user's id
 *              and hands back the Telegram-side handshake: the exact
 *              `requestPassport` argument list (bot_id / scope / nonce /
 *              public_key), a ready-to-open t.me deep link, and this
 *              controller's own callback URL. A GET renders the same thing
 *              as a page (the package's Blade shell style); a POST answers
 *              JSON for a host's own login button.
 *   callback — receives the credentials Telegram returned
 *              (data/hash/secret + the sender's telegram id) and feeds them
 *              to the UNCHANGED `PassportLoginService::login()` chain:
 *              decrypt → validate → ONE-TIME nonce consume → identity →
 *              bind → the provider's host-auth ride. This controller never
 *              decrypts, never re-verifies and never trusts a field: it
 *              builds the update envelope and steps out of the way.
 *
 * POSTURE (unchanged, deliberately): inert unless
 * `teleframe.passport.enabled` — both endpoints refuse before a nonce
 * exists, and the service itself still throws loud on a direct call. Every
 * refusal is surfaced (422/403/409), never swallowed. The nonce, the
 * encrypted payload and every decrypted field are NEVER logged; the only
 * derived value used outside the engine is a SHA-256 digest of the payload,
 * as the atomic-consume lock key.
 *
 * CONSUME ATOMICITY: the engine's CacheNonceRegistry is documented as a
 * get-then-delete with a residual TOCTOU window (PSR-16 exposes no atomic
 * get-and-delete). This path does not make that worse: the callback runs the
 * whole chain under a cache LOCK keyed on a SHA-256 digest of the payload,
 * so two concurrent callbacks carrying the same credentials are serialized —
 * the second one finds the nonce already gone and is refused by the engine's
 * own replay guard. A store with no lock support falls back to the
 * documented (unlocked) engine behaviour rather than refusing every login.
 *
 * Plain-PHP constructible: no constructor arguments, no container calls in
 * the constructor (the standalone-smoke gate constructs it bare).
 */
final class PassportController extends Controller
{
    /** How long the consume lock is held, and how long a caller waits for it. */
    private const LOCK_SECONDS = 10;

    private const LOCK_WAIT_SECONDS = 5;

    /**
     * The human page: status, the handoff Telegram needs, and a paste-form
     * for credentials a host received by other means. Same view namespace
     * and styling conventions as the dashboard shell.
     */
    public function show(Request $request): ContractView
    {
        $user = $request->user();

        return view('teleframe::passport', [
            'enabled' => $this->config()->enabled(),
            'startUrl' => route('teleframe.passport.start'),
            'callbackUrl' => route('teleframe.passport.callback'),
            'userLabel' => $user === null ? '' : (string) ($user->getAttribute('email') ?? $user->getKey()),
            'botUsername' => $this->config()->botUsername(),
        ]);
    }

    /**
     * Issue the one-time nonce for the authenticated user and return the
     * Telegram-side handshake. Refuses BEFORE issuing anything when Passport
     * is off, so an unconfigured host can never mint a nonce.
     */
    public function start(Request $request, PassportLoginService $passport): JsonResponse
    {
        $config = $this->config();

        if (! $config->enabled()) {
            return $this->refused(
                'Passport login is disabled (set teleframe.passport.enabled).',
                403,
            );
        }

        $user = $request->user();
        if ($user === null) {
            return $this->refused('Unauthenticated.', 401);
        }

        $userId = (int) $user->getKey();
        if ($userId <= 0) {
            return $this->refused('The authenticated user has no usable id.', 422);
        }

        // The one-time nonce, bound to this session's user id. The engine
        // refuses the response unless it returns this exact nonce.
        $nonce = $passport->issueNonce($userId);

        $request_ = [
            'bot_id' => $config->botId(),
            'scope' => $config->scope(),
            'nonce' => $nonce,
            'public_key' => $config->publicKey(),
        ];

        $botUsername = $config->botUsername();

        return response()->json([
            'ok' => true,
            'nonce' => $nonce,
            'expires_in' => $config->nonceTtl(),
            'bot_id' => $config->botId(),
            'bot_username' => $botUsername,
            'scope' => $config->scope(),
            // The exact argument list for the bot's `requestPassport` call —
            // the nonce travels to Telegram inside it, which is the whole
            // point of issuing one.
            'request' => $request_,
            // Ready-to-open handoff: opens the chat with the bot and hands
            // it the nonce as a /start parameter, so the host does not have
            // to build a link. Null when no bot username is configured.
            'telegram_url' => $botUsername === ''
                ? null
                : 'https://t.me/'.$botUsername.'?start='.$nonce,
            // The bot's reply, when the host answers a /start token with its
            // own `requestPassport` call.
            'bot_command' => '/passport '.$nonce,
            'callback_url' => route('teleframe.passport.callback'),
        ]);
    }

    /**
     * Receive the credentials Telegram returned and run the shipped chain.
     *
     * Accepts either the Bot API envelope (`data`/`hash`/`secret` + `from_id`
     * for the sender's telegram user id) or the same three fields sent
     * under `credentials` — the shapes a host's bot handler or the Telegram
     * Passport website widget produces. A request with no authenticated
     * session is refused 401 before the chain runs, because the session is
     * the only thing the consumed nonce can be bound to.
     */
    public function callback(Request $request, PassportLoginService $passport): JsonResponse|RedirectResponse
    {
        // WHO IS PRESENTING — before anything else, and before the chain can
        // touch the nonce. Without a bound session this endpoint has nothing
        // to compare the consumed nonce against, so it refuses instead of
        // calling login() with a value it does not have. (login() is
        // non-nullable precisely so this cannot be forgotten downstream; see
        // PassportLoginService::chain() step (g).)
        $sessionUserId = $this->sessionUserId($request);
        if ($sessionUserId === null) {
            return $this->refused(
                'Unauthenticated: a passport login must be presented by the session its nonce was issued to.',
                401,
            );
        }

        $data = $this->credentials($request);
        if ($data === null) {
            return $this->refused(
                'Malformed passport credentials: data/hash/secret must be non-empty strings.',
                422,
            );
        }

        $fromId = $this->senderTgId($request->input('from_id', $request->input('from', [])));
        if ($fromId === null) {
            return $this->refused(
                'The sender telegram user id is required (passport is user-only; sender_chat is refused).',
                422,
            );
        }

        // The minimal Bot API envelope the engine's own intake understands.
        // Nothing here is inspected, re-verified or trusted — the service
        // owns every field decision (design §4).
        $update = [
            'message' => [
                'from' => ['id' => $fromId],
                'passport_data' => ['credentials' => $data],
            ],
        ];

        $password = $request->input('password');
        if (is_string($password) && $password !== '') {
            $update['password'] = $password;
        }

        $run = fn (): LoginResult => $passport->login($update, $sessionUserId);

        try {
            // Serialize concurrent consumes of the SAME credentials so the
            // engine's replay guard sees the second one (see class docblock).
            $lock = Cache::lock(
                'teleframe.passport.callback:'.hash('sha256', $data['data']),
                self::LOCK_SECONDS,
            );
            $result = $lock->block(self::LOCK_WAIT_SECONDS, $run);
        } catch (LockTimeoutException) {
            // The lock is genuinely busy. Nothing has run yet, so falling
            // through to the engine is safe: the one-time nonce is still
            // enforced there, and a lock timeout is reported as such.
            $result = $this->runUnlocked($run);
        } catch (PassportLoginException $refused) {
            // A real refusal from the chain, rethrown by Lock::block(). Return
            // it as a VALUE exactly as runUnlocked() does, and do NOT retry:
            // the one-time nonce was already consumed, so a second pass would
            // fail at the nonce and report a replay for what was really a 2FA,
            // identity or database error.
            $result = $refused;
        } catch (\Throwable $lockUnsupported) {
            // A store with no lock support throws here BEFORE running $run.
            // Anything else is a genuine unexpected failure and must not be
            // silently converted into a second attempt at authentication.
            if (! $this->isLockUnsupported($lockUnsupported)) {
                throw $lockUnsupported;
            }

            $result = $this->runUnlocked($run);
        }

        if ($result instanceof PassportLoginException) {
            return $this->refused($result->getMessage(), 422);
        }

        if (! $result instanceof LoginResult) {
            return $this->refused('Passport login produced no result.', 500);
        }

        $redirect = $this->config()->successRedirect();

        if ($redirect !== '') {
            return redirect()->to($redirect);
        }

        return response()->json([
            'ok' => true,
            'tg_user_id' => $result->tgUserId,
            'account_id' => $result->accountId,
            'fields_verified' => $result->fieldsVerified,
        ]);
    }

    /**
     * The no-lock fallback: run the chain and turn a refusal into a
     * returned exception instead of an exception escaping, so the caller
     * answers it exactly like the locked path.
     *
     * @param  \Closure(): LoginResult  $run
     */
    private function runUnlocked(\Closure $run): LoginResult|PassportLoginException
    {
        try {
            return $run();
        } catch (PassportLoginException $e) {
            return $e;
        }
    }

    /**
     * The Laravel session user id, or null when there is no authenticated user.
     *
     * Passed to the login service so the consumed nonce can be checked against
     * the session presenting it. A null here is NOT a bypass and NOT a
     * tolerable unknown: callback() refuses the request outright, above, and
     * the service's parameter is non-nullable, so an unbound login cannot be
     * expressed at any layer.
     */
    private function sessionUserId(Request $request): ?int
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        $key = $user->getKey();

        return is_int($key) ? $key : (is_numeric($key) ? (int) $key : null);
    }

    /**
     * Did this failure mean "this cache store cannot lock", as opposed to a
     * real error raised by the login chain itself?
     *
     * Laravel's Lock::block() rethrows whatever the callback threw, so a
     * blanket catch would re-run a chain that had already consumed the one-time
     * nonce — turning a 2FA or database failure into a bogus "replay" report.
     * Only a driver that cannot lock may fall through to the unlocked path.
     */
    private function isLockUnsupported(\Throwable $e): bool
    {
        // Two shapes reach here. A store that does not implement LockProvider
        // makes Cache::lock() throw BadMethodCallException (a LogicException:
        // "This cache store does not support locking."), while a driver that
        // cannot refresh raises a RuntimeException. Both mean the same thing
        // here — no lock capability, chain never started — and both are safe to
        // fall through. A genuine failure from inside the chain is a
        // PassportLoginException, handled by its own branch above.
        return ($e instanceof \RuntimeException || $e instanceof \LogicException)
            && str_contains(strtolower($e->getMessage()), 'lock');
    }

    // ── internals ────────────────────────────────────────────────────

    /**
     * data/hash/secret, from the flat fields or from a `credentials` object.
     * Null when any of the three is missing/empty (the engine's own intake
     * re-checks, including the per-field size caps).
     *
     * @return array{data: string, hash: string, secret: string}|null
     */
    private function credentials(Request $request): ?array
    {
        $source = $request->input();
        $nested = $source['credentials'] ?? null;
        if (is_array($nested)) {
            $source = $nested + $source;
        }

        $data = $source['data'] ?? null;
        $hash = $source['hash'] ?? null;
        $secret = $source['secret'] ?? null;

        if (! is_string($data) || $data === ''
            || ! is_string($hash) || $hash === ''
            || ! is_string($secret) || $secret === '') {
            return null;
        }

        return ['data' => $data, 'hash' => $hash, 'secret' => $secret];
    }

    /**
     * The sender's telegram id — an int or a digit string (never 0, never a
     * sender_chat). Zero-regex, like the engine's own rule.
     */
    private function senderTgId(mixed $value): ?int
    {
        if (is_array($value)) {
            $value = $value['id'] ?? null;
        }

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && $value !== '' && ltrim($value, '0123456789') === '') {
            $id = (int) $value;

            return $id > 0 ? $id : null;
        }

        return null;
    }

    private function config(): PassportConfig
    {
        /** @var array<string, mixed> $values */
        $values = (array) config('teleframe.passport', []);

        return new PassportConfig($values);
    }

    /**
     * A surfaced refusal. The message is the engine's own (method names and
     * shapes only) — never a payload, a nonce or a decrypted field.
     */
    private function refused(string $message, int $status): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message], $status);
    }
}
