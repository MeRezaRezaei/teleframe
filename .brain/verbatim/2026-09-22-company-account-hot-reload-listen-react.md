# Verbatim — 2026-09-22 (company-wide account: hot reload + programmatic listen/react + Laravel-session scoping)

> Source: user text parts from the live main-agent session in opencode for this
> repo (`/home/me/Documents/projects/teleframe`). Stored byte-for-byte; nothing
> paraphrased or trimmed. Spelling left as the user wrote it.

**Sessions in this day:** 1 · **verbatim entries:** 4 (drivers of Cycles 4–6 + 429 directive)

## Session: handler singleton constraint + company-account vision
- opencode session id: live main-agent session · 2026-09-22

`(23:xx UTC — handler singleton constraint)`
> ok listen i forgot to tell you that the handler is a singale ton i dont know if its implemented with single ton design or not but it must be unelsss things will not work properly and also the handler should hot load acocunts and bots and anything codes work with

`(23:xx UTC — Redis-two hot reload recon + company-account vision)`
> all of the above and also search for the redis hot reload two connection i told my agent to make it before i dont know why you did not talk about it add this verbataim and make sure to investigate for finding out the full capabilties in my mind about this app the fact is it is going to handle a telegram account for the rest of a compnay and for this for its package we need a lot of hot relaod things that lets the app to program for listening for event s of telegram and react or observe for update etc

`(08:28 UTC — Laravel-session scoping of the embedded client + read-only access)`
> ok you had progres but you should know that this clint of telegram is a seprate thing and this means it has defult behaviour but we should manage to let it work with laravel user sesssion since after all we are going to use it in laravel and limit it using this like later on i am telling you this user of laravel should only have read only acces to this telgram account or that bot account so what you should do is exactly make the system to let it work with this logic add the verbatim i said right now and go on here is the new set of errors

`(17:3x UTC — 429 is an UPSTREAM problem; always full power)`
> the 429 is resolved just do full power. in fact store to verbatim to know the 429 is upstream porblem not yours you must alsways do full power

## Resolution notes (2026-09-22)

- "singale ton" → **HandlerRegistry singleton**: `HandlerRegistry::instance()`
  is the one table per process; Laravel container binding delegates to it;
  `new` kept for tests. Late `on()`/`onMessage()` registrations are hot —
  dispatch-time matchers read the table live. Gates green (composer verify
  1367, smoke exit 0).
- "redis hot reload two connection" → the **Redis-2 routing cache** built from
  the 2026-09-14 verbatim: `tg:bus:reload` channel + `tg:routing:rules:{account}`
  hash, `UpdateRouter` (cache-first, DB fallback), `RoutingEventGateway`
  (store truth, emit `UpdateStored` only for `act_on` peers), and
  `RoutingSettingsObserver` → `RoutingSettingsChanged`. Recon complete; it IS
  the real-time listen/ignore control layer.
- "handle a telegram account for the rest of a compnay" → Cycle 4 goal:
  company-wide single-account processing with programmatic listen/react via the
  hot-reload substrate. Tracked in `docs/verbatim-goals.md` (Cycle 4).
- "clint of telegram is a seprate thing ... work with laravel user sesssion
  ... user of laravel should only have read only acces to this telgram account
  or that bot account" → **Cycle 6 goal**: the embedded tgweb client keeps its
  default (standalone) behaviour, but the Laravel host must scope it per Laravel
  user session — every Laravel-managed user/bot access is read-only. Tracked in
  `docs/verbatim-goals.md` (Cycle 6).