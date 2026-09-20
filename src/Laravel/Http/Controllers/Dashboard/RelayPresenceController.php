<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Http\Controllers\Dashboard;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use MeRezaRezaei\Teleframe\Control\RelaySessionRegistry;
use MeRezaRezaei\Teleframe\Laravel\Http\Controllers\Dashboard\Concerns\ConcernsScopesVault;

/**
 * Control-layer presence surface ("sit in the middle").
 *
 * GET  accounts/{id}/presence           — is THIS account's relay session
 *                                        alive right now? Reports online,
 *                                        and advertises the live endpoint
 *                                        only when one is provisioned.
 * POST accounts/{id}/presence/touch     — heartbeat an active session or
 *                                        open a `manual` one (browser
 *                                        watching without a server-side
 *                                        relay yet).
 *
 * Both endpoints are tenant-scoped exactly like the ticket seam: a request
 * for another user's account 404s, unauthenticated requests 401.
 */
final class RelayPresenceController extends Controller
{
    use ConcernsScopesVault;

    public function show(Request $request, int $id, RelaySessionRegistry $registry): JsonResponse
    {
        $account = $this->scopedAccounts($request)->whereKey($id)->first();

        if ($account === null) {
            return response()->json(['message' => 'Account not found.'], 404);
        }

        $payload = [
            'account_id' => (int) $account->getKey(),
            'online' => $registry->status((int) $account->getKey()) !== null,
        ];

        $endpoint = config('teleframe.telegram_web.live_endpoint');
        if (is_string($endpoint) && $endpoint !== '') {
            $payload['live_endpoint'] = $endpoint;
        }

        return response()->json($payload);
    }

    public function touch(Request $request, int $id, RelaySessionRegistry $registry): JsonResponse
    {
        $account = $this->scopedAccounts($request)->whereKey($id)->first();

        if ($account === null) {
            return response()->json(['message' => 'Account not found.'], 404);
        }

        $accountId = (int) $account->getKey();
        if ($registry->status($accountId) !== null) {
            $registry->touch($accountId);
        } else {
            $registry->start($accountId, 'manual');
        }

        return response()->json(['ok' => true]);
    }
}
