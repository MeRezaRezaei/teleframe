You are doing READ-ONLY evidence verification in the PHP repo /home/me/Documents/projects/teleframe (branch main, worktree is shared — do NOT modify ANY file, do NOT run git write commands, do NOT commit).

GOAL: re-derive, from the CODE ONLY, the honest completion score and CURRENT remaining blocker for "Version One" capability **V1.4 — mtproto-all**. The owner's words: *"this app must be able to do whatever telegram activity needed using mtproto call both for user and bot"* — docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:62-63 (read it yourself).

The goals index currently records V1.4 = **90/100** with this blocker text: "Reachability is genuinely derived, not curated (`Methods.php:133`/`:161`). The deduction is real and stated in the source itself: **36 catalogued entries cannot be serialized in any mode**, in three families with three distinct causes — 23 absent from the layer-227 wire mirror the client speaks (9 `communities.*`, 8 `ephemeral.*`, 3 `auth.*FirebasePnv*`, 3 `messages.*`), 11 generic request envelopes the client hand-builds and a host cannot dial by name, and 2 handshake service requests. Counted from `schema-manifest.json` and re-rendered live by `teleframe:schema-audit`; a `34` and a `communities.* + ephemeral.*` -only composition appeared in four places before this correction and were wrong..."

THE KEY DEFECT THE AUDIT FOUND: the above sentence attached the number **36** to the SERIALISE predicate, but there are TWO DIFFERENT HONEST COUNTS:
- **36** entries cannot be **DIALLED BY NAME**
- **34** entries cannot be **SERIALISED AT ALL**
and they differ by EXACTLY two methods: `initConnection` and `invokeWithLayer`.
Commit 791d6bcd ("the 36/34 boundary split + its enforcement test") is supposed to have fixed the prose and added a drift guard.

YOU MUST VERIFY BOTH NUMBERS YOURSELF. Do NOT copy them from the table, the commit message, or any doc. Derive them from the code/data:

1. Find `tests/Schema/Support/EncodableBoundary.php` and `tests/Schema/CatalogueBoundaryIsEnforcedTest.php` (added by 791d6bcd). Read them fully. They are the drift guard — but a guard can itself encode the wrong numbers, so VERIFY their derivation, do not trust them.
2. Derive the count that cannot be SERIALISED: what is the actual predicate in the code (find it in `src/Core/Methods/Methods.php` — the audit cites `:133` and `:161`)? How is the serialisation boundary computed — against the layer-227 wire mirror? Re-derive the set yourself from `src/Schema/schema/methods-mtproto.json` (or whatever the real source is) and report the number and the composition. State the exact method names in the 2-entry delta.
3. Derive the count that cannot be **DIALLED BY NAME**: what is that predicate? Re-derive the set and the number independently. Confirm or refute that the delta between the two sets is EXACTLY `initConnection` and `invokeWithLayer`.
4. Read what 791d6bcd actually changed in `src/Core/Methods/Methods.php` and `docs/user-client.md`. Did it fix the swapped predicates, and does the drift-guard test FAIL if someone changes a number without changing the code? Read the test's assertions and judge honestly whether it is a real guard or a tautology that would pass forever.
5. Try to make the guard fail *in your head* and report whether it is load-bearing. If you can identify a way the numbers could drift without the test failing, say so — that is a finding.
6. Sanity-check the composition claim (9 communities.*, 8 ephemeral.*, 3 auth.*FirebasePnv*, 3 messages.*, 11 generic envelopes, 2 handshake). Which of these belong to the DIAL-BY-NAME set and which to the SERIALISE set? Report the honest composition per predicate, not the mixed one.
7. Find the WORST remaining real defect in the V1.4 surface beyond the boundary (e.g. user scope vs bot scope coverage, reachability of a named method, a group that is serialisable but not callable).
8. Read `docs/verbatim-goals.md` lines 1332-1460 and report the CURRENT recorded V1.4 score and blocker verbatim-quoted.

HARD RULES: do not edit files. Every bash command wrapped in `timeout -k 5 <secs>`. Never run the full `vendor/bin/phpunit` or `composer verify`. You MAY write throwaway analysis to /tmp (e.g. a python script that parses the JSON schema) — /tmp only, never into the repo. Short focused suites only, e.g. `timeout -k 5 180 vendor/bin/phpunit tests/Schema/CatalogueBoundaryIsEnforcedTest.php`.

RETURN: a compact report with (a) the SERIALISE predicate: your own derived count + composition + file:line; (b) the DIAL-BY-NAME predicate: your own derived count + composition + file:line; (c) the exact delta and whether it is really `initConnection` + `invokeWithLayer`; (d) whether 791d6bcd fixed the swap and whether its guard is load-bearing or tautological; (e) your proposed score out of 100 and whether it RISES, STAYS or FALLS from 90 — the audit proposed 89 (DOWN) because the recorded blocker was wrong; say whether you agree; (f) the current blocker in one honest sentence plus honest type (CODE / WORDING / DECISION); (g) anything unverified. No repo file edits.

I'll start by reading the key files in parallel — the audit's cited owner words, the two new test files, the Methods.php predicate sites, and the goals index.

Now let me read the rest of the predicate implementation and the two new test files.

Now let me find the registry, TLRegistry, and the test file, plus the source tree layout.

Let me read the actual production predicate sources: `TLRegistry::signature`, `MirrorFileLines`, and `WireSchemaCoverage`.

Both predicates are now visible. Let me read `MethodRegistry::unsupportedMethods` (a possible third implementation) and `TLRegistry`'s loader rule.

Now the TLRegistry boot rule and its curated `SCHEMA` (the client-built envelopes), then I'll derive both sets independently.

Important lead: an anchor expects the *refuted* string to still be present. Let me read the test's head (constants, PROSE_SOURCES, supportedNumbers) and verify the anchor.

Now let me check `.gitattributes` (is the goals ledger byte-frozen?), find the curated TL lines, and write my independent derivation.

Now the independent derivation. Let me write my own parser in /tmp (not reusing the test helper) and locate `UserScopeSchema`.

`docs/verbatim-goals.md` was edited today (11:23) and is NOT in `.gitattributes` — so it is actively-maintained prose, not a frozen archive. Now the independent derivation:

Two extraction bugs of my own — the JSON entry shape and the const extraction. Let me inspect both.

Fixing my two bugs (the JSON has no per-entry `api`; the const slice over-ran):

The string patch didn't match. Let me rewrite the script cleanly.

My independent Python derivation gives A=34, B=36, delta exactly `initConnection`+`invokeWithLayer`. Now let me corroborate against the **real production predicates** via PHP (a second, different implementation) and verify my curated-set extraction was sound.

Two independent implementations agree exactly. Now let me pin the exact line numbers of the `34` docblock (and check its arithmetic) and read the `791d6bcd` doc diff.

Two leads. Let me read the full `user-client.md` boundary section and run the focused guard test.

Guard passes (11 tests/110 assertions). Now let me prove what the guard can and cannot catch, and locate the exact ledger line.

Now let me verify the ledger's line citations, and probe the real reachability path for "whatever activity needed" (972 dialable vs 20 curated builders).

The reachability path is genuinely generic (`call($method, $params)`). Now let me check the "**both for user and bot**" half of the owner's words — is there a symmetric raw-call path for the bot scope?

Let me verify the arithmetic claims I derived and confirm the rule-side guard is also green.

All verified. Let me pin the exact line numbers for the predicate sites for the report.

All verified. No repo files were modified by me (`AGENTS.md` was already dirty on arrival — shared worktree, another actor; `git status` shows only that file, and I wrote exclusively to `/tmp/tf14/`).

---

# V1.4 — mtproto-all: verified evidence report

## (a) SERIALISE predicate — my own derivation: **34**

**Predicate:** `Methods::isCallable($m)` = `describe($m) !== null` (`src/Core/Methods/Methods.php:148` → `:176`). For an `api=mtproto` entry, `describe()` calls `TLRegistry::signature($m)` and `return null` on `catch (Throwable)` (`Methods.php:223-227`). So the boundary is: *does the encoder's closure hold a real signature?* The closure is `TLRegistry::mirrorFileLines()` over `api_full.tl` + `mtproto_full.tl` — id-bearing, brace-skipping lines (`src/Core/MTProto/TL/TLRegistry.php:266-289`) — **plus** the curated `SCHEMA` (`TLRegistry.php:51-72`) and `UserScopeSchema::LINES`. Production gate: `Client::assertEncodable()` (`src/Core/MTProto/Client.php:211-223`).

**Derived count: 34.** Composition (my own parse, from `methods-mtproto.json` + the `.tl` sources):

| family | n |
|---|---|
| layer gap — 9 `communities.*`, 8 `ephemeral.*`, 3 `auth.*FirebasePnv*`, 3 `messages.*` | 23 |
| generic envelopes **the client does not hand-build** | 9 |
| handshake service requests (`req_pq`, `destroy_auth_key`) | 2 |
| **total** | **34** |

## (b) DIAL-BY-NAME predicate — my own derivation: **36**

**Predicate:** `MethodRegistry::unsupportedMethods()` (`src/Core/Schema/MethodRegistry.php:130`, `:157`) → `WireSchemaCoverage::classify($n) !== CALLABLE` (`src/Schema/WireSchemaCoverage.php:174`, `:199`). Order matters: in the wire mirror ⇒ CALLABLE; else `.tl` line contains `{X:Type}` ⇒ ENVELOPE; else from `mtproto.tl` ⇒ SERVICE; else NOT_IN_WIRE_MIRROR.

**Derived count: 36** = 23 layer gap + **11** envelopes + **2** service.

**Corroboration:** two fully independent implementations agree to the name — my own Python parser of the `.tl`/JSON sources, and the production PHP classes queried directly. Catalogue = 823; host-dialable set = 972 (787 mtproto + 185 bot-http); layers 229 catalogue / 227 wire.

## (c) The delta — **confirmed exactly `initConnection` + `invokeWithLayer`**

A ⊊ B; symmetric difference is exactly those 2, in both implementations. Mechanism confirmed at the registry: both are `TLRegistry::isRegistered()=true`, `WireSchemaCoverage::clientBuilt()=true`, `isEncodable()=true`, but `classify()=ENVELOPE`. Sweeping the whole catalogue for *any* registered-but-not-dialable name returns **exactly 2**. They are real constructors hand-built on every call, so they serialise; binding `query:!X` needs the wrapped request, so a host cannot dial them.

## (d) Did 791d6bcd fix the swap? Is the guard load-bearing?

**The swap: fixed in source, NOT in the ledger.** `Methods.php:113-141` now states both counts, the delta and the reason; `docs/user-client.md:219-225` states it too. But the commit touched only 4 files — `docs/verbatim-goals.md` is not among them, so the wrong ledger sentence is still live at `docs/verbatim-goals.md:1378`.

**The guard is half load-bearing.**
- **Levels 1-2 are genuinely load-bearing and non-tautological.** They derive the families from the committed artefacts, then compare to frozen **name lists** (not totals) and assert `34`/`36` computed live from `MethodRegistry`/`Methods`. `timeout 180 vendor/bin/phpunit tests/Schema/CatalogueBoundaryIsEnforcedTest.php` → **OK (11 tests, 110 assertions)**; rule-side `CataloguedMethodsAreEncodableTest` → **OK (9 tests, 4038 assertions)**.
- **Level 3 (the prose scan) is near-tautological for the defect class it was built to catch.** I computed `supportedNumbers()` from the live code: `{1,2,3,8,9,11,23,34,36,185,227,229,823,972,1008}` — it contains **both 34 and 36**, and the scan is pure per-line integer-membership. So attaching the dial number 36 to the serialise predicate passes. **The guard structurally cannot detect the misattribution it was created to detect.**
- **The anchor assertion is satisfied by a refutation.** `test_each_maintained_source_still_states_the_boundary_it_owns` requires `Methods.php` to contain the literal `36 catalogued methods have none`. The only occurrence (`Methods.php:194`) is inside a sentence saying that claim is **false**. Delete the entire "TWO HONEST COUNTS" block, keep the refutation, and the test is still green.
- **The goals ledger is excluded under a false justification.** `PROSE_SOURCES` omits `docs/verbatim*` because it is "the byte-frozen archive of raw words". `.gitattributes` marks only `docs/verbatim.md` and `docs/verbatim/*.md`; **`docs/verbatim-goals.md` is not frozen and was edited today at 11:23**. The one file carrying the defect is exempted by a mislabel. (I ran the guard's own scan over it: the *only* thing it would flag there is the `Methods.php:133`/`:161` line-number citations — not the misattributed 36.)

## (e) Proposed score: **88 / 100 — DOWN from 90**

I **agree with the audit's direction (DOWN)**, and go **one point below its 89**, because the wrongness is not confined to one ledger cell. The **code is sound** — I verified both predicates, the exact 2-entry delta, the generic `call($method, $params)` reachability, and that `BotAccountScope extends UserAccountScope` (so the generic raw call is symmetric for **user and bot**, as the owner asked). The deduction is entirely about *honest record*, at V1.4's own scale: 4 stale/unsummed claims, plus a guard that gives false confidence against the exact recurrence.

## (f) Current blocker — one honest sentence

**Type: WORDING.** Both honest boundary counts now exist and are derivable in code, but every maintained record still conflates them: the goals ledger attaches the 36 dial figure to the serialise predicate, the freshly-rewritten `Methods.php` composition of the 34 does not add up (23 + 9 = 32, omitting the 2 service requests), and `docs/user-client.md:215` still asserts `Methods::isCallable()` "says false for all of them" — false for the 2 the client hand-builds, and refuted four lines later — while the guard that was built to stop exactly this misattribution cannot see it.

## (g) Findings beyond the boundary (worst first)

1. **`Methods.php:122-128` — the new "34" composition does not sum.** "Those 34 are the 23 layer-gap methods … PLUS the 9 generic request envelopes" = 32. The 2 handshake service requests are missing from the sentence that defines the 34. This is a **newly introduced** wrong number in the file the fix commit edited, it is the exact recurrence class, and the guard passes on it. Worst by blast radius × likelihood × cheapness.
2. **`docs/user-client.md:215`** — stale false claim ("`isCallable()` says false for all of them"), in a scanned file, self-contradicted at :219-225. The commit's claim that it "no longer claims the two predicates agree" is not fully true: the sentence was *appended to*, not corrected.
3. **Guard blind spot** — level-3 prose scan is integer-membership only; a predicate/number swap is invisible. Combined with the anchor-satisfied-by-refutation, drift is likely, not merely possible.
4. **Commit-message arithmetic:** 791d6bcd says registering the 9 remaining envelopes "would move `Methods::isCallable` 34 → 43". Under the predicate I derived it is **34 → 25**. Outside CI's reach (commit messages aren't prose sources), but it is a new wrong number in the record.
5. **Stale citation in the ledger:** it points at `Methods.php:133`/`:161`; `:161` is a bare `*` docblock line. The real derivation sites are `:113-141` and `:176-231`.

## (h) Unverified

- I did **not** run the full suite or `composer verify` (forbidden); only the two focused schema suites, both green.
- `phpstan` and `standalone-smoke` not run.
- I did not exercise a live MTProto call — the 227/229 layer gap's real-world consequence is asserted from the `.tl` layer stamps only.
- `AGENTS.md` was already modified in the shared worktree when I arrived; I did not touch it. The guard passed with that dirt present, but a dirty `PROSE_SOURCES` file is a live-drift risk worth noting.
- Whether the 9 non-client-built envelopes *should* be closable (the commit calls it a registry-owner DECISION) is a design question I did not adjudicate; I only confirmed the arithmetic of doing so.
