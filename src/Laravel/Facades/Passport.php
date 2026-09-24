<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use MeRezaRezaei\Teleframe\Passport\LoginResult;
use MeRezaRezaei\Teleframe\Passport\PassportLoginService;
use MeRezaRezaei\Teleframe\Passport\PassportSupport;

/**
 * Passport facade (design 2026-09-24 §3): THE code face of the Telegram
 * Passport login surface — "let Laravel users login using it when one
 * configures them".
 *
 *     $nonce = Passport::issueNonce(Auth::id());  // host nonce → bot request (out of package)
 *     $result = Passport::login($update);          // decrypt → validate → nonce → resolve → bind
 *     Auth::login($result->user);                  // Cycle-8b: the HOST owns the session
 *
 * The accessor is the fixed teleclient.passport.service seam, so the facade,
 * `Teleframe::passport()` and the `teleframe:passport` CLI share ONE service
 * instance.
 *
 * Unconfigured (teleframe.passport.enabled=false): resolves and is callable —
 * login() throws loud on first real use, never silent-drop (Notify posture).
 *
 * @method static LoginResult login(array $update, ?int $sessionUserId = null)
 * @method static ?LoginResult handleUpdate(array $update)
 * @method static string issueNonce(int $userId)
 * @method static PassportLoginService service()
 */
class Passport extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PassportSupport::SERVICE_KEY;
    }
}
