<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Ingest;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use MeRezaRezaei\Teleframe\Ingest\Events\UpdateStored;
use MeRezaRezaei\Teleframe\Laravel\Models\UpdateRoutingRule;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Routing event gateway — the verbatim's "store the final truth, do NOT
 * make it a new event" boundary.
 *
 * Owner verbatim 2026-09-14: "when i make a notify channel for one of the
 * apps i should not handle the updates of that channel as new event but
 * only update that only stores the final truth... so we can controll the
 * things we are going to listen on or ignore in real time".
 *
 * The mirror ALWAYS stores the fact (one half of absolute truth); this
 * gateway decides whether the stored update ALSO becomes an app event
 * (second half). act_on → dispatch UpdateStored (handlers + observable
 * react); store_only → persist silently, no event — the notify/log channel
 * case that would otherwise loop until flood wait.
 *
 * The router consults the DB (or Redis-2 hot-reload cache) source of
 * truth, and it defaults every UNCLASSIFIED peer to store_only: nothing is
 * an app input until somebody opted in. Acting is therefore opt-in and
 * reachable — `teleframe:routing <id> --account-wide --mode=act_on` (or a
 * per-peer `--peer/--peer-id`) writes the opt-in row through the
 * UpdateRoutingRule model, whose observer hot-reloads it into the Redis
 * routing table. This docblock used to claim unclassified peers
 * default to act_on, which was the opposite of what the code did.
 */
final class RoutingEventGateway
{
    public function __construct(
        private readonly UpdateRouter $router,
        private readonly ?Dispatcher $events = null,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    /**
     * Store + conditionally emit. Returns whether the UpdateStored event
     * was dispatched (false = store_only peer, persisted silently).
     *
     * A pre-decided mode (e.g. from SelfOriginatedClassifier, which also
     * knows the out-flag group-2 default) short-circuits the per-peer
     * router lookup so the classifier and gateway can never disagree.
     *
     * @param  array<string, mixed>  $payload  decoded TL update
     * @param  Model  $model  the persisted root model
     * @param  string|null  $decidedMode  UpdateRoutingRule::MODE_* decision, or null to ask the router
     */
    public function emit(int $accountId, array $payload, Model $model, ?string $decidedMode = null): bool
    {
        $mode = $decidedMode ?? $this->router->classify($accountId, $payload);

        if ($mode === UpdateRoutingRule::MODE_STORE_ONLY) {
            return false;
        }

        $this->dispatchStored($accountId, $payload, $model);

        return true;
    }

    /**
     * Hand the stored update to the dispatcher, and NEVER let a listener
     * failure escape back into ingest.
     *
     * The catch is scoped to the dispatch call and nothing else: the routing
     * decision above, the return contract, and every write the caller
     * performs all stay outside the try. A wiring mistake therefore still
     * surfaces as a logged `error` carrying the account, the model class and
     * key, the update constructor, and the exception class/message — never
     * as silence.
     *
     * Why swallowing is safe HERE and only because of Fix 1:
     * UpdateStored implements ShouldDispatchAfterCommit, so this dispatch
     * either (a) registers a post-commit callback and returns without
     * running a single listener, or (b) runs listeners inline only when
     * there is no transaction to wait for. In the mirror path — the one
     * path that used to call emit() from inside an open transaction — the
     * listeners now run after the mirror facts are committed. A listener
     * throwing can therefore no longer roll back a stored row; letting the
     * exception escape would instead abort the bus consumer, which strikes
     * the entry and REDELIVERS work that is already committed — trading a
     * lost write for duplicated side effects (Centrifugo publish, tstore
     * append) on every retry, forever.
     *
     * The dead-letter half of this already existed downstream:
     * `Handler\UpdateDispatcher` tags the failure for the DL stream BEFORE
     * it rethrows ("the seam is a tag, not a swallow"). This method is the
     * missing swallow, and it sits deliberately downstream of that tag.
     *
     * What the `true` return does and does not claim: it reports that the
     * update was ROUTED as an app input — the store_only/act_on decision
     * was made and the event was handed to the dispatcher. It does NOT
     * claim that every listener succeeded; under Fix 1 the listeners have
     * usually not run yet when this returns true. That was already the
     * meaning of this value before, and it did not become less true here.
     */
    private function dispatchStored(int $accountId, array $payload, Model $model): void
    {
        $events = $this->events;

        if ($events === null) {
            return;
        }

        $this->capableOfDeferring($events);

        try {
            $events->dispatch(new UpdateStored($model, $accountId));
        } catch (Throwable $e) {
            $this->logger?->error('teleframe: UpdateStored dispatch failed after the update was stored; listeners were skipped', [
                'account' => $accountId,
                'model' => $model::class,
                'model_key' => $model->getKey(),
                'constructor' => (string) ($payload['_'] ?? ''),
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Give a hand-built Illuminate dispatcher the null transaction-manager
     * resolver it is missing, so `ShouldDispatchAfterCommit` degrades to an
     * inline dispatch instead of a fatal.
     *
     * ## WHY THIS IS NEEDED AND NOT PARANOIA
     *
     * `Illuminate\Events\Dispatcher` declares `protected $transactionManagerResolver;`
     * with NO default, and `resolveTransactionManager()` is
     * `call_user_func($this->transactionManagerResolver)`. The framework's own
     * `EventServiceProvider` always installs one — `fn () => app()->bound(
     * 'db.transactions') ? app('db.transactions') : null` — but a plain
     * `new Dispatcher` (the documented way to build a non-Laravel host's own
     * dispatcher, and what several tests in this repo do) leaves it null.
     * `call_user_func(null)` is a `TypeError`, so with the marker on the event
     * that TypeError fires for EVERY dispatch, and because Fix 2 catches
     * around this call it would be swallowed into a log line: the stored
     * truth would commit and the listeners would silently never run — a
     * strictly worse version of the bug this change set out to close.
     *
     * Returning `null` is the framework's own answer for "no transaction
     * manager": the guard in `Dispatcher::dispatch()` is
     * `! is_null($transactions = $this->resolveTransactionManager())`, so a
     * null result falls straight through to `invokeListeners()`. That is the
     * correct semantics for a dispatcher with no transaction to wait for, and
     * it is byte-identical to this gateway's behaviour before the marker.
     *
     * Only ever installs when the slot is empty, so a host that DID configure
     * a resolver keeps its own. If a future framework renames the property
     * the reflection throws, is swallowed, and the dispatch then fails
     * loudly through the catch above with the TypeError in the log — a
     * visible failure rather than a silent one.
     */
    private function capableOfDeferring(Dispatcher $events): void
    {
        if (! $events instanceof \Illuminate\Events\Dispatcher) {
            return; // a third-party dispatcher has its own contract to honour
        }

        try {
            $resolver = new \ReflectionProperty($events, 'transactionManagerResolver');

            if ($resolver->getValue($events) === null) {
                $events->setTransactionManagerResolver(static fn (): null => null);
            }
        } catch (\ReflectionException) {
            // No such property on this framework version: leave the
            // dispatcher's own behaviour alone and let it decide.
        }
    }
}
