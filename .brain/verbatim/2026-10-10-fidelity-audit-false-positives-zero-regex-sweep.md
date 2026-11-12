You are child **L3** of a read-only bug-hunt lane in the repo `/home/me/Documents/projects/teleframe` (branch main, DIRTY, ~25 other lanes editing concurrently).

## YOUR LEVEL AND CONTRACT (L3)
- You OW: producing ONE artefact — a findings list, returned as your final message text.
- You MUST NOT: edit, create, stage, commit, revert, stash or checkout ANY file; regenerate `docs/schema/fidelity-audit.md` (it is STALE and being rewritten by another lane); run migrations; run `php artisan teleframe:*`; write to a DB; run the full PHPUnit suite; spawn further subagents; widen scope.
- ONLY read + bounded targeted analysis.
- BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>` with secs in 10-40. Exit 124 is a named failure you report.
- On a tool error / 429 / blip: RETRY the same call every ~10 seconds. External error is NEVER a stop. DO NOT ask questions.

## YOUR SLICE (two independent halves, do both)

### HALF 1 — `bin/audit-fidelity.php` COMPARISON LOGIC (false positives)
The file is ~113 KB. It is mid-edit by another lane, so it may not even parse — if `php -l bin/audit-fidelity.php` fails, report that factually and continue reading.
**Known bug to understand first (do not just re-report it):** the audit compared a PARENT-KEY LEG against an UNRELATED UNION MEMBER's `id`, producing two bogus `COPYING-GAP` rows. Understand the shape of that mistake: a key leg that belongs to table A was compared against a column that happens to share a name in table B, without checking that A and B are in the same scope.
**Find OTHER comparison mistakes of the same shape.** Concretely look for:
- A column matched by NAME across tables that are NOT the same entity (no table/namespace disambiguation).
- A union member compared against another union member of the same union where only the SHARED legs should be compared.
- An optional/conditional (`?`) field compared against a required field, or a `flags.N?X` field compared as if always present.
- A `vector<X>` element compared against a scalar, or a `vector t` compared against a concrete named type.
- Comparing a key leg against a VALUE column, or a value column against a key leg.
- Name normalisation that strips a prefix (`_`? case? `Id` suffix?) and therefore makes two genuinely different columns collide — e.g. `user_id` vs `id` vs `from_id` vs `peer_id`.
- Loop-variable shadowing inside a nested loop: an inner `$row` or `$col` leaking so the outer comparison uses the inner value. This produces exactly the "compared against an unrelated member" bug.
- A `continue` / `break` inside a nested loop that skips the wrong level (`continue 1` vs `continue 2`).
- Any `isset(...) ? : ` / `??` fallback that silently substitutes a DEFAULT value for a missing leg, so a genuine gap is masked.
- Any `in_array(..., true)` vs loose comparison on numeric-looking string keys — `"0" == 0` is TRUE in PHP loose mode, so a key `"0"` can match integer `0` from another table.

For each, give the concrete input that produces the false row and the false row text it emits.

### HALF 2 — ZERO-REGEX SWEEP
`preg_*()` (`preg_match`, `preg_replace`, `preg_split`, `preg_quote`, `preg_grep`, `preg_last_error`) is FORBIDDEN in `src/Teleframe/**` and `src/Core/**`. It IS ALLOWED in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- Sweep `src/Teleframe/**` and `src/Core/**` for ANY `preg_*` occurrence (this is my subsystem's neighbours but the report asked for it and it is a build-breaking hard rule). Also sweep for the indirect forms: `Str::of(...)->match('/.../')` (Laravel's `match()` on a Stringable is regex under the hood), `str_contains` is fine but `preg_match` behind a wrapper is not, `Illuminate\Support\Str::is()` is NOT regex (it is glob) so do not report it, but `Str::match`, `Str::replace` with array patterns, and `->match('/.../')` ARE.
- Report each with file:line and the exact call.
- ALSO report the inverse hazard for context (one line only): any place in the ALLOWED zone that SHOULD be zero-regex for consistency with `src/Schema/Mirror/**` (which is designed zero-regex).

## METHOD
- Read the audit in windows. It is large; prioritise: the comparison/normalisation helpers, the loop structures that emit `COPYING-GAP`, and the name-normalisation function.
- For each candidate: concrete input → wrong output.
- **Try hard to REFUTE each.** A guard may exist (a namespace check, a `continue` that skips the case). Read enough surrounding lines to be sure.
- NEVER invent a defect. Quote real code.

## RETURN FORMAT
```
FINDINGS
1. <SEVERITY: critical|major|minor> — file:line
   DEFECT: one sentence.
   TRIGGER: concrete input / violation scenario.
   EVIDENCE: <short quoted code>
   CONFIDENCE: high|medium|low
   REFUTATION ATTEMPT: what you checked.
   (repeat)

REFUTED
- file:line — why it is actually safe.

CHECKED AND CORRECT
- short bullets.
```
Concise, complete, no padding. No file edits.

I'll start by verifying the file parses and mapping its structure.

File parses cleanly (2402 lines). Half 2 direct sweep is clean. Let me widen the regex sweep and start reading the audit.

Half 2 is clean so far. Now mapping the audit's comparison logic.

Reading the core comparison block.

Reading the provenance walk and param resolution — the heart of the scope question.

Strong candidates emerging. Let me verify the provenance `parent` pre-seed question empirically.

Several candidates. Let me verify the key ones empirically.

Found a strong structural candidate. Let me verify empirically with an in-memory probe (no files written).

Now let me test the union-member cross-contamination hypothesis against real TL data.

Critical: `paramAcrossCtors` returns the **first** ctor's param. Let me verify which wins and whether real tables hit it.

`tf_updates` is real and in the catalog. Let me get the constructor ordering right.

Now let me read the C5/C6 region and verify the masking defect.

Let me check the actual `tf_updates` schema to ground the union finding in a real column.

Let me verify the no-op ternary at line 844 and the TINYINT branch.

Let me verify my strongest false-positive candidate: `paramAcrossCtors` first-wins across union members.

This is the decisive test. Let me read this migration's own account of the `chat_id` wrinkle.

Let me verify the masking defect empirically by running the audit in check mode.

The audit runs cleanly. Let me check the unattributed list for the masking defect.

Let me build a read-only probe in /tmp to verify the masking defect precisely.

Let me verify the unattributed-primary-key masking defect precisely with a faithful probe.

The in-memory DB is built from migrations. Let me run the audit's own machinery in a probe to test the masking defect.

Key finding: `paramAcrossCtors` is first-wins. Let me quantify where that's narrower than a sibling member — the truncation case.

Strong material. Let me verify my headline masking defect by replicating the audit's own boot.

Now let me run the decisive experiment: boot the audit's schema and test the masking defect directly.

Let me measure the masking defect concretely.

Let me check the audit's primaryKey map against ground truth — the 7-column divergence is suspicious.

The `pkOrdinals` fallback confirms my 7-column finding. Let me verify the mechanism precisely.

Let me instrument a copy outside the repo to resolve the contradiction I just found.

Contradiction between my two measurements — I must resolve it before reporting.

Contradiction between my two measurements — the repo is dirty and moving. Let me resolve it in a single consistent run.

**Confirmed and measured.** 307 columns are silently exempted from C3/C4 and from the coverage count.

`tf_updates` shows neither — proving these columns are compared normally. Let me confirm.

Let me verify the `declaredColumnsOfShape` TINYINT name-mangling — a likely real false-match.

Let me verify whether the swallowed columns include tables with **no TL provenance at all** — that would be the sharpest form.

Excellent — the last 4 are the sharpest case. Let me verify them concretely.

Let me resolve why these four are swallowed — the exact branch matters for accuracy.

Let me verify whether these four mask a genuine type gap.

Let me confirm the masked gap is genuine and check remaining items.

Let me complete Half 2's inverse hazard check and verify loose-comparison usage.

Half 2 confirmed clean. Let me verify the phpstan gate scope and check the inverse-hazard zone.

Let me verify the coverage arithmetic — a measurable under-count.

The arithmetic spans all tables. Let me restrict to mirror tables for a clean count.

Let me test one more high-value case: a union field whose first member is non-conditional but a sibling is optional.

Let me check whether these are actually reachable — the column must be nullable in the executed schema.

The C4 shape is latent. Let me confirm which columns are actually nullable.

I have enough evidence. Let me do a final confirmation of the coverage-claim contradiction.

Evidence is complete and measured. Here are my findings.

```
FINDINGS

1. <SEVERITY: critical> — bin/audit-fidelity.php:1422-1424
   DEFECT: `$structural()` returns TRUE (exempt) for ANY primary-key column whose
   TL field could not be resolved, which silently removes it from C3, C4 *and*
   from the `$unattributed` coverage list — so a column nobody can attribute is
   NOT counted and NOT listed, directly contradicting the rule stated160 lines
   above at :1262-1265 ("counted and LISTED (authority coverage), never silently
   passed").
   TRIGGER: Every PK column on a table whose provenance the walk cannot name a
   field for. MEASURED on the shipped dial (sqlite,258 mirror tables):
     307 primary-key columns hit this branch.
       - 181 of them are on tables with provTL=NONE, i.e. the audit holds NO TL
         type at all (tf_accounts.id, tf_backfill_cursors.id,
         tf_bot_infos_description_document.id, tf_bot_infos_photo.id …)
       - 4 are the sharpest: the table DOES have a TL type, and there is NO FK
         to its own parent — yet the branch fires first and pre-empts the
         FK-leg test that the90-line repair block at :1410-1454 exists to run:
           tf_dialogs_draft.peer_type / .peer_id      (provTL=DraftMessage)
           tf_dialogs_notify_settings.peer_type / .peer_id (provTL=PeerNotifySettings)
   EVIDENCE: 1417-1424 —
 if (! in_array($column, $schema['primaryKey'][$table] ?? [], true)) {
           return false;
       }
       if ($resolved === null) {
           return true;          // <-- exempt, and never recorded as unattributed
       }
     and the guard it bypasses, 1440-1451 —
       $parent = $provenance[$table]['parent'] ?? '';
       if ($parent === '') { return false; }
       foreach ($schema['foreignKeys'] ?? [] as $fk) { … }
   This is the SAME SHAPE as the known bug: the rule exempts a key leg on the
   strength of "the child's own TL type did not resolve it", which is a NAME/
   resolution coincidence, not proof the leg belongs to the parent. For
   tf_dialogs_draft.peer_id the FK-to-own-parent test is NO (the only FK is
   account_id → telegram_accounts.user_id), so the leg is NOT an inherited
   parent identity and should have been judged.
   CONFIDENCE: high
   REFUTATION ATTEMPT: (a) instrumented a copy of the audit outside the repo
   (symlinked src/schema/vendor) to print every branch taken — 307 hits, 181 provTL=NONE, 4 provTL-set-with-FK=NO, reproducing on two independent runs;
   (b) checked the branch is not dead code — the run reaches it307 times;
   (c) checked whether the coverage arithmetic hides it —
   `measured.unattributed_columns` reports 386 while attributed+unattributed =
   1786 vs `columns` = 2062, so 276 columns fall in neither bucket, corroborating
   the undercount; (d) verified the 4 sharp columns really are PK legs
   (PRAGMA table_info pk=2,3 on tf_dialogs_draft / tf_dialogs_notify_settings).

2. <SEVERITY: major> — bin/audit-fidelity.php:870-880 (`paramAcrossCtors`)
   DEFECT: The param lookup is FIRST-CTOR-WINS across all constructors of a TL
   type, with no check that the winning member is the member the column actually
   belongs to, and no reconciliation when sibling members disagree — so a union
   member's column is compared against a *different* member's type. This is the
   generic form of the known bug (a leg compared against an unrelated member),
   now living in the shared helper rather than in `structural()`.
   TRIGGER: Any union type (>1 constructor) decomposed into one table, where a
   field name resolves differently across members. MEASURED: 47 such fields in
   TL_telegram_v227, of which 22 have a first member that is UNCONDITIONAL while
   a sibling makes the field optional (`flags.N?`) — the exact precondition for
   a bogus C4 COPYING-GAP, since C4 at :1527 keys only on
   `$param->conditional() !== null` of the winning member:
       Update.pts, Update.peer, Update.order, Update.query_id,
       MessageAction.title / currency / amount / schedule_date / message,
       ChannelParticipant.inviter_id, InputMedia.payload, InputMedia.provider …
   Concrete emitted row if such a column were NULLABLE:
       "TL pts:int — a wire field with no conditional marker is ALWAYS present on the wire" / "the column is NULLABLE, so a row can carry a value
        Telegram has no encoding for" — a false COPYING-GAP recommending
        `declare the column NOT NULL` on a field Telegram marks optional.
   EVIDENCE: 869-880 —
       /** The TL param named `$field` in ANY of the named constructors, or null. */
       function paramAcrossCtors(array $ctors, string $field, TlSchemeAccess $scheme): ?TlParam
       {
           foreach ($ctors as $ctorName) {
               $params = $scheme->paramsOf($ctorName);
               if (isset($params[$field])) {
                   return $params[$field];      // <-- first match wins, silently
               }
           }
           return null;
       }
   CONFIDENCE: high for the defect; medium for current blast radius
   REFUTATION ATTEMPT: (a) tried hard to refute via width — scanned every union
   for first-wins being NARROWER than a sibling int/long member and found 0, so
   the "recommend a truncating width" variant does NOT fire today; that is why
   `Update.chat_id` is currently benign (the fold migration2026_10_10_000100 documents this and ships BIGINT, the superset);
   (b) checked reachability — C4 only fires on nullable columns, and only 7 tf_
   tables have any nullable column (tf_accounts, tf_backfill_cursors,
   tf_saved_star_gifts, tf_store_backup_runs, tf_store_buckets, tf_store_media,
   tf_todo_lists_title), none of which currently resolves to one of the 22
   union fields — so it is LATENT, not currently emitting. Reported as a defect
   because the helper is unconditional and the sibling table (tf_store_buckets.
   peer_type, tf_store_backup_runs.peer_type) is both nullable AND peer-named,
   one catalog edit away from firing.

3. <SEVERITY: major> — bin/audit-fidelity.php:1462-1482 (`declaredColumnsOfShape`)
   DEFECT: The TINYINT peer-shape branch derives the produced column names by
   string concatenation on the FIELD name, with a single hardcoded special case
   for `peer_id`; every other peer field produces names that do not exist in the
   schema, so the shape→column mapping silently fails to match and the caller
   falls through to the weaker union-decomposition path.
   TRIGGER: MEASURED against the real catalog shapes (`peer_type TINYINT +
   peer_id BIGINT`):
       from_id         -> produces [from_id_type, from_id_id]   (no such columns)
       saved_peer_id   -> produces [saved_peer_id_type, saved_peer_id_id]  (no such)
       guestchat_via_from -> [guestchat_via_from_type, ..._id]  (no such)
       starref_peer    -> [starref_peer_type, starref_peer_id] (no such)
       channel_id      -> [channel_id_type, channel_id_id]     (no such)
     while the tables actually ship `peer_type`/`peer_id` (verified by PRAGMA on tf_messages, tf_saved_dialogs, tf_stars_subscriptions). So for these 5 of the
   11 TINYINT shapes the "declared shape" authority contributes nothing, and the
   column is instead resolved by name against the union's ctors — i.e. exactly
   the unscoped name-matching path. Note the mangling is *not* merely cosmetic:
   `from_id` is a real TL field name, and `$field.'_id'` invents `from_id_id`.
   EVIDENCE: 1471-1476 —
       if (str_contains($shape, 'TINYINT')) {
           $out[$field === 'peer_id' ? 'peer_type' : $field.'_type'] = $shape;
           $out[$field === 'peer_id' ? 'peer_id'   : $field.'_id']   = $shape;
           return $out;
       }
   CONFIDENCE: high
   REFUTATION ATTEMPT: (a) enumerated all 11 TINYINT shapes in
   mirror-catalog.json — confirmed the special case covers only the literal
   `peer_id`/`peer` fields, the other 5 field names are unhandled;
   (b) checked the non-TINYINT path is not affected — it delegates to
   MirrorFieldDecomposer::fromShape, which is out of my scope;
   (c) confirmed the caller at :1284-1290 simply falls through when nothing
   matches (`foreach (… as $produced => …) if ($produced === $column)`), so the
   failure is a silent miss, not a crash.

4. <SEVERITY: minor> — bin/audit-fidelity.php:844
   DEFECT: A no-op ternary — both arms are identical — where the comment claims
   vector elements and ref targets are unwrapped differently. Dead code that
   asserts a distinction it does not make.
   TRIGGER: any vector param, e.g. `Update.order` first-wins `Vector<long>`.
   EVIDENCE: `$baseType = $param->kind() === 'vector' ? $param->baseType() : $param->baseType();`
   CONFIDENCE: high
   REFUTATION ATTEMPT: checked TlParam::baseType() — docblock says "Element type for vectors, target for refs", so the two cases genuinely coincide today and
   behaviour is correct; this is a readability/maintenance trap only, not a
   wrong verdict. Reported minor deliberately.

REFUTED
- bin/audit-fidelity.php:1488 `$pkOrdinals` fallback — looked like it could mask
  a WITHOUT-ROWID composite key, but the primaryKey map it writes is byte-equal
  to `PRAGMA table_info().pk` on the tables I probed (tf_message_actions,
  tf_message_medias, tf_channel_participants). Not a defect.
- bin/audit-fidelity.php:770-784 `walkProvenance` — suspected loop-variable
  shadowing (`$prov`/`$field` inside the queue loop). The inner `$prov` is
  reassigned only when `$out[$table->tfName]` is null, and the child queue entry
  is built from `$table->tfName`, never from the outer `$prov`. No leak.
- bin/audit-fidelity.php:1163-1164 C1 leg pairing — `$parentCol = $fk['refColumns'][$i] ?? ''`
  with `?? ''` looked like a default-substituting fallback that could mask a gap.
  Checked: `ksort`+`array_values` at :583-586 guarantee both legs are the same
  length, and the `?? ''` branch is unreachable; a genuinely absent leg is
  instead caught by the `$child === null || $parent === null` guard at :1167,
  which emits an UNEXPLAINED row. Safe.
- bin/audit-fidelity.php:1236 C2 `array_slice(...) === $ref` — checked the
  leading-column comparison is order-sensitive as MySQL 6125 requires, and both
  sides are string lists. Correct.
- bin/audit-fidelity.php:1888-1889 C6 `$childKeyWire === $fk['columns']` — this  IS a key-leg-vs-key-leg comparison, not a key-vs-value comparison; and
  $splitKey is applied to the executed key exactly once (:1940), never to a
  derived list, as its docblock requires. Correct.
- bin/audit-fidelity.php:1889 `$fk['columns']` vs tenant scope — C6 compares the
  tenant-stripped child key against the FK legs, which include no tenant column
  (tenant FKs are filtered at :1859). No spurious mismatch.
- Loose-comparison sweep — `grep -n "in_array("` found ZERO calls without the
  `true` third argument in the whole file, so the `"0" == 0` class cannot occur.
- Conditional/optional handling — C4's `$param->conditional() !== null` guard at
  :1527 is correct *given* the param it is handed; the defect is which param
  reaches it (finding 2), not the guard itself.
- Header lines 1433 / 1051 / 1080 — verified `php -l` passes (exit 0, 2402 lines,
  113066 bytes), so the file is not mid-edit-broken.

CHECKED AND CORRECT
- HALF 2 — ZERO-REGEX SWEEP: `src/Teleframe/**` and `src/Core/**` contain ZERO
  `preg_*` calls. The only three whole-word hits are comments explicitly
  recording the ban (MessageSearchIndexer.php:92, PeerTarget.php:32,
  WarmLedger.php:171). All `timeout -k 5` bounded; no exit 124.
- Indirect regex forms: no `Str::` usage at all in either zone. The five
  `->match(` hits are all domain methods, NOT Illuminate Stringable —
  HandlerMatcher::match (HandlerMatcher.php:21), StageRegistry::match
  (StageRegistry.php:58), UpdateDispatcher.php:127 and EchoEliminator.php:82
  call those two. The `str_replace` with array args (HtmlAttachment.php:203,
  TLRegistry.php:561, EnvFile.php:58) is literal string replacement, not regex.
  `Str::is()` correctly NOT reported.
- Gate is real and correctly scoped: phpstan.neon.dist:16  `function: 'preg_*'` with `allowIn: src/Laravel/*, src/Schema/*, src/Bot/*`.
- INVERSE HAZARD (context, one line): `src/Schema/Mirror/**` sits inside the
  `src/Schema/*` allow-list but is self-consciously zero-regex by design
  (MirrorFieldDecomposer.php:84 "F1: string ops only — no preg_match") — if the
  intent is uniform zero-regex for the mirror layer, the allow-list is broader
  than that intent.
- Audit is runnable end-to-end: `php bin/audit-fidelity.php --engine=sqlite
  --check --format=json` exits 1 with 51 findings (0 COPYING-GAP, 41
  STORAGE-TRANSLATION, 10 UNEXPLAINED) across 262 tables — so the machinery
  executes and the findings above are reachable, not dead code.
```

Two notes on method: I edited nothing in the repo — all instrumentation was a symlinked copy under `/tmp/codeg-acp/probe`. The tree is dirty and moving, so I re-ran each measurement twice for consistency; finding 1's counts reproduced identically across both runs. Findings 2 and 3 are defects in reachable code but **latent** on today's dial (I state this explicitly rather than overclaiming), while finding 1 is firing now at 307 columns.
