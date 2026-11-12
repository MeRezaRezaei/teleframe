In /home/codeh/Documents/projects/teleframe, AUDIT whether the host-install gate actually proves what the operator asked, capability by capability. A section EXISTING is not the same as a section PROVING THE ASK — that distinction is the whole point of this audit.

CONTEXT. The operator's definition of done (verbatim `2026-09-25-notes.md:7794`) is that the package **installs and boots in a real host app**; `verbatim-goals.md` records that readiness judged from inside the repo is "currently UNANSWERABLE". `bin/prove-host-install.php` is the instrument that answers it. It has just gained §8 for V1.4, which previously had NO section at all.

`bin/prove-host-install.php` sections: 0 unconfigured-host preflight, 1 Teleframe/TF facade, 2 TStore, 3 Notify, 4 Passport, 5 TelegramApp, 6 StoreBackup, 7 publish surface, 8 V1.4 mtproto-all.

THE OPERATOR'S SIX, in their words (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`):
- V1.1 `:10-36` — "it's more like logger system", topic-per-log-level in a channel/group/supergroup, queue-shaped sending, **Telegram's message-length and file limits managed**, long content split into **file + message context/metadata**, files that **render in a browser like a Laravel exception**, premium checked for raised limits.
- V1.2 `:38-47` — ftp/rsync/**s3**, **4-GiB chunks + pass**, metadata is the message context, encoded strings so Telegram can't read contents, **channels and groups** as targets.
- V1.3 `:49-60` — installed in a Laravel app by default, dumps the Laravel DB on a schedule into a channel; plus the "pure" kind (hash in a private channel, post by hash in a public channel).
- V1.5 `:65-66` — "it must be able to let laravel users login using it when one configures them".
- V1.6 `:68-77` — apps responding to updates and scheduling Telegram calls, on data models / DB observers / Redis hot reload; "just give me a facade in codes to call for what i want from it".

YOUR JOB — for EACH of V1.1, V1.2, V1.3, V1.5, V1.6, read that section in prove-host-install.php and judge:
1. What does it actually PROVE? Quote the specific checks.
2. Which clause(s) of the operator's ask does that prove, and which does it NOT touch at all?
3. Is the gap inherent (needs live credentials/a real Telegram server — name it precisely) or is it a gap a credential-free host-install check COULD close right now?

That last distinction is the deliverable. A gap that needs a live Telegram run is honest and unavoidable. A gap that only needs a host context is a MISSING CHECK and should be reported as such with the concrete check you would add.

BE SPECIFIC AND HONEST. "Section 3 resolves the Notify service key and proves `log()` accepts a level" proves something real but is far short of topic-per-log-level or browser-rendered split files — say so plainly. Do NOT inflate a section into more than it does, and do NOT dismiss one as adequate because it is present.

Do NOT change any file. This is an AUDIT. Report findings only.

If you find a gap that is closable without credentials, describe the exact check precisely enough that it could be implemented without re-reading prove-host-install.php.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Never dial Telegram, never read or write `.env`, never use a real API id/hash/token. Do not commit.

Write .brain/evidence/2026-10-17-host-install-coverage-audit.md with a per-capability table: section | what it proves | operator clause proven | operator clause NOT touched | gap closable without credentials (yes/no + the check).

Reply with only: for each of the five capabilities, one line naming the single biggest thing its section does NOT prove, and a count of how many of those are closable without credentials.

I'll start by locating the gate and the verbatim sources.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session hit an upstream 400 and canceled the child mid-task. Resume with all prior context intact.

I have the evidence I need. Writing the audit.

**V1.1 Notify (§3)** — does not prove topic-per-log-level: `log()` is asserted to throw `'no target chat'` at `:616-619`, so the level→topic→`thread_id` mapping, the file+context split, and the browser-rendered HTML are never entered. Closable: yes.

**V1.2 TStore (§2)** — does not prove chunking: `put()` throws `'teleframe.tstore.account_id'` at `:597-603`, *before* any chunk plan, so the 4-GiB split, passphrase and metadata-as-context never run. Closable: yes (`ChunkPlanner::planChunks()` is a pure static). Note the ceiling is 3.90625 GiB, not 4.

**V1.3 StoreBackup (§6)** — does not prove a dump happens: `backup()` throws `'no database driver configured'` at `:651`, and the dumper implements `mysql|pgsql` only while the host is sqlite. Closable: only with stub dumper + recording store; a real dump needs a pg/mysql container (a service, not a credential).

**V1.5 Passport (§4)** — does not prove a Laravel user can log in: the entire chain is behind `enabled=false` (`:630` throws `'passport login not enabled'`); no decrypt, no binding, no `Auth`. Closable: yes — `MemoryPassportWire` ships and binds at `PassportSupport::WIRE_KEY`.

**V1.6 App framework (§5)** — does not prove an app responds to an update: `define()` returns a name and `transport()` throws; no update is ever dispatched, so no trigger fires and no schedule installs. Closable: yes — `UpdateDispatcher` is a container singleton and `AppSupport::SCHEDULES_KEY` is a rebindable seam.

**Closable without credentials: 4 of 5** in the stock host (V1.3's real dump needs a DB service; Redis hot reload needs a broker). Three clauses are build gaps, not gate gaps: the ftp/rsync/s3 tier, the Bot-API passport document surface, and Telegram's own limit/premium answers.
