# Round 2 — Gates + Hard Rules weakness register

Repo: merezarezaei/teleframe @ `main` HEAD `5e7e447c` (Wed Sep 23 12:50:42 2026).
Scope: the five gate/hard-rule checks. READ-ONLY audit; only this file was written.

Severity tally: **CRITICAL 0 · HIGH 0 · MEDIUM 0 · LOW 2 · CLEAN 4 of 5 areas (5/6 checks green).**

---

## R2-HR-1 — LOW — MirrorCatalog relaxation is acceptable; only residual is a raw-string shape comparison (informational)

Domain: GATES + HARD RULES / MirrorCatalog invariant (check 5).

**Judgment requested — verdict: ACCEPTABLE.** The relaxation is correct, not a risk:

- The old rule (`first base column must be 'id' or 'peer'` by NAME) was dead code: the shipped curated dial keys tables on natural ids (`link`, `title`, `emoticon`, `peer`...) and thus internally violated its own invariant (commit message: "had drifted into dead code that the shipped catalog itself violated"). A predicate that rejects the real catalog runs never and protects nothing; the relaxed shape-level rule now actually executes and is test-covered.
- The relaxed predicate still rejects the only genuinely degenerate leading shape (`1:N child` collection → a keyed fact/child table promoted to base identity) and rejects an empty column name.
- Accepting non-id-named scalar/peer keys is exactly what natural-key tables (e.g. keyed on `peer`, `link`, `title`) require; a name whitelist would be brittle.
- Accepting `FK→...` leading columns is intentional and correct: fact tables legitimately key on the parent FK (see `MirrorTableResolver.php:177` "FK→ and 1:N child shapes always become fact tables").

Residual (does NOT change the verdict):

```text
src/Schema/Mirror/MirrorCatalog.php:99:  if ($col === '' || $shape === '1:N child') {
```

The guard compares the literal string `'1:N child'`. The canonical producer today is exactly one source — `src/Schema/Mirror/MirrorFieldDecomposer.php:65: 'vector' => '1:N child'` — so no current drift. But if the shape vocabulary ever varies (case/whitespace/renaming), this strict comparison silently no-ops and the invariant decays into dead code again — the exact failure mode the fix just removed.

**Recommendation:** extract `'1:N child'` (and compare against) a shared constant, e.g. `MirrorFieldDecomposer::VECTOR_CHILD_SHAPE`, used by both producer and predicate, so producer/predicate cannot drift apart.

---

## R2-HR-2 — LOW — assertInvariants error message/docblock promise "scalar/peer" but predicate admits FK→ (cosmetic)

Domain: GATES + HARD RULES / MirrorCatalog invariant (check 5).

```text
src/Schema/Mirror/MirrorCatalog.php:99-101:
   if ($col === '' || $shape === '1:N child') { throw new MirrorSchemaException(
       "{$name}: first base column must be an identity (scalar/peer), got '{$col}' => '{$shape}'" );
```

An `FK→...` first base column passes the predicate (correct for fact tables) yet the thrown message calls it a violation ("must be an identity (scalar/peer)"). The docblock (`"never a \`1:N child\` collection"`) is accurate; the message string is not. No functional risk — a future catalog keying a base table on an FK would be valid and would never hit this branch, so the wording never misleads the guard, only a debugging human.

**Recommendation:** reword the message to "first base column must be an identity (scalar/peer/FK→), never a `1:N child`" so the promise matches the check.

---

## Clean checks (evidence)

**Check 1 — zero-regex rule: CLEAN.**

```text
$ grep -rn "preg_" src --include=*.php | grep -v "^src/Laravel\|^src/Schema\|^src/Bot"
(no output)
```

No `preg_*` anywhere outside the allow-list. Strict zones inspected transitively: `src/Core/*` and `src/Teleframe/Handler/*` contain zero `preg_` usages.

**Check 2 — session-string credentials: CLEAN.**

```text
$ git log --all --oneline -- .env | head
(no output — no .env ever committed)
$ git ls-files | grep "\.env"
examples/.env.example        # only placeholder copy tracked
$ grep -i "session\|auth_key\|session_key" src --include=*.php | head
src/Core/Exceptions/Rpc/RpcErrorCatalog.php:53: 'AUTH_KEY_DUPLICATED' => 'Concurrent usage ...'   # RPC error-code constant, NOT a credential
$ grep -i "session\|auth\|key\|token\|secret" examples/.env.example
TELEGRAM_USER_SESSION=  TELEGRAM_BOT_SESSION=  TELEGRAM_BOT_TOKEN=  TELEGRAM_WEBHOOK_SECRET=
TELEGRAM_BOTMAP_SECRET=  TELEGRAM_CENTRIFUGO_APIKEY=  TELEGRAM_CENTRIFUGO_SECRET=
```

All placeholders empty; the only `AUTH_KEY` hit is an RPC error-code label in the catalog, not a session string.

**Check 3 — generated-artifact integrity: CLEAN.**

```text
$ grep -rln "@generated" src/Core/Methods/Generated src/Bot/Methods/Generated
Users Contacts Help Account Auth Messages Bots           # 7/7 method files carry @generated
$ grep -rl "GENERATED" src/Schema/Generated --include=*.php | wc -l
3140                                                     # all 3140 Schema/Generated files carry the marker
$ find src/Schema/Generated src/Core/Methods/Generated src/Bot/Methods/Generated -name '*.php' | wc -l
3147                                                     # 3140 + 7 = 3147, every generated PHP file marked
$ grep -n "telegram-layer" composer.json
94: "telegram-layer": 229                               # catalog Layer 229 confirmed
```

Spot-checked markers in `src/Schema/Generated/Models/*` (`// GENERATED — do not edit; run artisan teleframe:regenerate`), `src/Core/Methods/Generated/Account.php` (2 `generated` lines), `src/Bot/Methods/Generated/Bots.php` (12). Note only: `src/Schema/Generated/schema-manifest.json` stamps `"layer": 227` — matches the intentional 227-wire vs 229-catalog gap in AGENTS.md ("never fix it"), so NOT a defect.

**Check 4 — Redis wire keys + public bind keys: CLEAN (all 8 exact strings present, unchanged).**

```text
src/Teleframe/Bus/StreamSchema.php:20:  public const STREAM        = 'tg:stream:updates';
src/Teleframe/Bus/StreamSchema.php:22:  public const GROUP         = 'teleclient';
src/Teleframe/Bus/StreamSchema.php:26:  public const DL            = 'tg:stream:dead-letter';
src/Teleframe/Bus/StreamSchema.php:28:  public const RELOAD_CHANNEL = 'tg:bus:reload';
src/Teleframe/Bus/StreamSchema.php:30:  public const ROUTES_KEY    = 'tg:bus:routes';
src/Laravel/Console/BackfillCommand.php:47: public const SCOPE_RESOLVER_KEY = 'teleclient.backfill.scope-resolver';
src/Laravel/Console/BackfillCommand.php:50: public const INGESTER_KEY       = 'teleclient.backfill.ingester';
src/Laravel/Console/BackupCommand.php:35:  public const VAULT_FACTORY_KEY = 'teleclient.backup.vault-factory';
```

All canonical bus constants are single-sourced in `StreamSchema`; `tg:bus:reload` consumed by `RouteTable` and wired in `src/Laravel/config/teleframe.php:258` (`bus.reload_channel`).

---

## Summary

| Severity | Count |
|---|---|
| CRITICAL | 0 |
| HIGH | 0 |
| MEDIUM | 0 |
| LOW | 2 |
| Clean checks | Checks 1, 2, 3, 4 green; Check 5 (MirrorCatalog) acceptable |

No action required beyond the two LOW nits (shared shape constant; one misleading message string).
---

## Disposition — R2-HR-2 (2026-09-23, verification pass)

**ACCEPTED-DEBT (cosmetic message wording).** Reality re-checked at HEAD: the thrown
message still reads "first base column must be an identity (scalar/peer)"
(`src/Schema/Mirror/MirrorCatalog.php:101`) while the predicate correctly admits
`FK→…`. No functional risk — valid FK-keyed catalogs never hit this branch, so the
string can only mislead a debugging human on a genuinely degenerate catalog.
Doc/string-only fix deferred to the MirrorCatalog cosmetic batch (report rec #7);
not worth a behavior-adjacent edit on its own.
