<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Services;

use Closure;

/**
 * Read-only enforcement seam for the relay vault dispatch — the callable
 * VaultMtprotoAnswerer consumes. Wraps the real vault dispatch and, ONLY when
 * the injected ReadOnlyScope reports read-only, refuses every RPC that is not
 * on an explicit READ-ONLY allow-list with an rpc_error (error_code 400,
 * error_message READONLY_SCOPE_FORBIDDEN); allowed methods pass through to
 * the real dispatch untouched.
 *
 * The allow-list IS the contract — nothing is a write block-list, so a
 * write/state-changing method can never be smuggled past by omission:
 * anything not explicitly listed is refused. Zero regex: exact match /
 * str_starts_with / in_array only (the src/Core + src/Laravel discipline).
 * Namespaces that also carry writes are never prefix-whitelisted whole:
 * contacts read shapes are `contacts.get*` plus the exact
 * search/resolveUsername/resolvePhone names — contacts.addContact/import/
 * block/delete are NOT on the list and are refused. The same holds for the
 * `help.` namespace: only its `help.get*` read shapes are listed by exact
 * name — help.editUserInfo/saveAppLog/setBotUpdatesStatus/acceptTermsOfService/
 * hidePromoData/dismissSuggestion are NOT and are refused. auth.* /
 * account.getAccountTtl / users.getUsers never reach the vault
 * dispatch anyway (VaultMtprotoAnswerer answers them locally), but they stay
 * listed so the contract is complete regardless of future routing.
 *
 * Plain PHP, injectable (constructor), never touches a session string. The
 * scope is consulted per call, so the middleware's request flag flips the
 * seam live between requests in a shared process, and an unmarked scope makes
 * the wrapper behave exactly like the raw dispatch.
 */
final class ReadOnlyVaultDispatch
{
    public const ERROR_CODE = 400;

    public const ERROR_MESSAGE = 'READONLY_SCOPE_FORBIDDEN';

    /** Prefix contract: every method under these namespaces is a read shape. */
    private const READ_ONLY_PREFIXES = [
        'updates.',
        'contacts.get',
        'channels.get',
        'photos.get',
        'auth.export',
    ];

    /**
     * Exact read-only methods outside the prefix contract (READ variants
     * only — a method showing up here under a namespace that also carries
     * writes is whitelisted by name, never by namespace).
     */
    private const READ_ONLY_METHODS = [
        'users.getUsers',
        'users.getFullUser',
        'messages.getDialogs',
        'messages.getHistory',
        'messages.getMessages',
        'messages.getMessageReactionsList',
        'messages.getSearch',
        'messages.getMessageEditData',
        'messages.getPeerDialogs',
        'messages.search', // catalog read primitive (LOW R2-WH-3); messages.getSearch does not exist in the schema
        'messages.getChats',
        'messages.getFullChat',
        'messages.checkChatInvite',
        'contacts.search',
        'contacts.resolveUsername',
        'contacts.resolvePhone',
        'account.getAccountTtl',
        'account.getPassword',
        'account.getPrivacy',
        'account.getAuthorizations',
        'account.getNotifySettings',
        'account.getContactSignUpNotification',
        'account.checkUsername',
        // help.* read shapes only (HIGH R2-WH-1): the catalog's non-get
        // help.* methods — help.editUserInfo, saveAppLog, setBotUpdatesStatus,
        // acceptTermsOfService, hidePromoData, dismissSuggestion — mutate state
        // and MUST NOT be listed. Every name below verified against
        // src/Schema/schema/methods-mtproto.json.
        'help.getAppConfig',
        'help.getAppUpdate',
        'help.getCdnConfig',
        'help.getConfig',
        'help.getCountriesList',
        'help.getDeepLinkInfo',
        'help.getInviteText',
        'help.getNearestDc',
        'help.getPassportConfig',
        'help.getPeerColors',
        'help.getPeerProfileColors',
        'help.getPremiumPromo',
        'help.getPromoData',
        'help.getRecentMeUrls',
        'help.getSupport',
        'help.getSupportName',
        'help.getTermsOfServiceUpdate',
        'help.getTimezonesList',
        'help.getUserInfo',
    ];

    /** @var Closure(string, array<string, mixed>): array<string, mixed> */
    private readonly Closure $dispatch;

    /**
     * @param  callable(string $method, array<string, mixed> $params): array<string, mixed>  $dispatch  the real vault dispatch
     */
    public function __construct(
        callable $dispatch,
        private readonly ReadOnlyScope $scope,
    ) {
        $this->dispatch = Closure::fromCallable($dispatch);
    }

    /**
     * Dispatch one RPC: in a read-only scope a non-allow-listed method is
     * refused without ever reaching the underlying dispatch; everything else
     * passes through.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function __invoke(string $method, array $params): array
    {
        if ($this->scope->isReadOnly() && ! $this->isReadOnlyMethod($method)) {
            return [
                '_' => 'rpc_error',
                'error_code' => self::ERROR_CODE,
                'error_message' => self::ERROR_MESSAGE,
            ];
        }

        return ($this->dispatch)($method, $params);
    }

    private function isReadOnlyMethod(string $method): bool
    {
        foreach (self::READ_ONLY_PREFIXES as $prefix) {
            if (str_starts_with($method, $prefix)) {
                return true;
            }
        }

        return in_array($method, self::READ_ONLY_METHODS, true);
    }
}
