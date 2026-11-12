Repo: /home/me/Documents/projects/teleframe (Teleframe, PHP 8.3, Laravel package, PHPUnit 12).

DO NOT COMMIT. This is a MEASUREMENT + EVIDENCE task, not an implementation task. You produce a decision pack; you do not change product behaviour. You may create ONE new test file if and only if it is a pure pin of current behaviour (see step 5).

IMPORTANT: another agent session is concurrently editing these — DO NOT TOUCH, not yours:
`bin/export-public-repo.sh`, `src/Teleframe/Store/StoreService.php`, `src/Teleframe/Store/TelegramStoreChannel.php`, `tests/Support/FakeStoreApi.php`.

## Context
This package speaks MTProto **Layer 227** on the wire, while its schema catalog is **Layer 229**. This gap is DELIBERATE and must never be "fixed" by editing the layer constant.

Consequence: some Layer-229 methods cannot exist on a Layer-227 wire. A live-gate report (`tests/Live/LiveLayerGapReportTest.php`, already committed) enumerates **23 such methods** — the "layer gap". Today the project deliberately REFUSES them before any I/O and reports them WITHOUT a verdict, because deciding whether to widen the wire or accept the gap is a **product decision reserved for the operator**, not an engineering one.

Your job: turn that open product question into a decision the operator can actually make, by measuring which of the 23 are PROBE-ABLE and which are structurally impossible.

## What "probe-able" means here
A method is probe-able if a Layer-227 client could plausibly receive and decode a response to it — i.e. the method's response TYPE exists in the Layer-227 schema the wire actually speaks. If the response type does not exist at Layer 227, no probe can ever settle it and it is NOT probe-able.

## Steps
1. Read `tests/Live/LiveLayerGapReportTest.php` to find how the 23 are enumerated and named. Do not re-derive the list from scratch if it is already pinned there — read it, and confirm the count is 23.
2. For EACH of the 23, determine the method's declared response type from the schema catalog: `src/Schema/schema/methods-mtproto.json` (or the `.tl` sources under `src/Schema/schema/sources/`). The catalog is Layer 229.
3. Determine whether that response type is PRESENT at Layer 227. Look for a machine-readable layer marker in the schema (grep for `227`, `228`, `229`, `layer` under `src/Schema/`), and for the committed dialect/sources that correspond to 227. If the repo carries more than one dialect or a `.tl` source per layer, use it as the authority. If it does NOT record which types are layer-gated, say so explicitly and derive presence by comparing against whatever per-layer source exists — do NOT guess.
4. Classify all 23 into two buckets, with evidence per method:
   - **PROBE-ABLE** — response type exists at Layer 227, so a real account could exercise it and get a real answer.
   - **NOT PROBE-ABLE** — response type absent at Layer 227, so the method cannot exist on this wire at all.
   Known prior claim to CHECK, not trust: the `communities.*` and `ephemeral.*` families do not exist at Layer 227 (so not probe-able), while `messages.*` and `auth.*FirebasePnv*` do (so probe-able). Verify or refute this with evidence.
5. If — and only if — you can do it as a pure pin of today's behaviour with no behaviour change, add ONE file `tests/Schema/SchemaLayerGapCatalogTest.php` that asserts: the layer constant on the wire is 227, the catalog is 229, and the 23-method gap list matches what the catalog+source produce. If any of that turns out to be awkward to assert without inventing new production API, SKIP the file and say why — a skipped test is fine, a contrived one is not.
6. Write a short markdown decision pack at `docs/schema/layer-gap-decision-pack.md` (this path is yours to create). It must contain: the one-paragraph statement of the problem; the 23-row table (method, response type, probe-able yes/no, evidence); the counts; and a clear statement of what each choice costs — (a) accept the gap (documented, refused at runtime, no wire change) versus (b) widen the wire toward 229 (what that breaks: the deliberate 227-vs-229 split, the `EncryptedConnection::LAYER` constant, and every existing Layer 227 deployment). End with the decision the evidence supports, but frame it as a recommendation for the operator, not a decision you made.

## Hard rules
- NEVER change `EncryptedConnection::LAYER`, the layer constant anywhere, or any production behaviour. This task is measurement only.
- NEVER hand-edit `@generated` files under `src/Schema/Generated/**`. You may READ them.
- Every command carries a real `timeout -k 5 <secs>` prefix, sized to real duration.
- NEVER run the full suite and never `composer verify`.
- Do not claim a method is probe-able without naming the evidence that shows its response type at 227. An honest "the repo does not record this" is a correct and valuable answer.

## Return
Concise report: the 23-row classification table; the two counts; whether the `communities.*`/`ephemeral.*` vs `messages.*`/`auth.*FirebasePnv*` split held up; the exact evidence source you used for layer membership; whether you added the pin file or skipped it and why; and the path to the decision pack.

I'll start by reading the live-gap report to see how the 23 are enumerated.

The list is pinned there. Now the authority — `WireSchemaCoverage`.

Layer markers found. Now measure per-method data.

Type-name casing is the issue — `.tl` declares lowercase ctors. Re-running normalized.

Verifying the surprising results directly against the sources.

Normalization bug: stripping the namespace made `messages.sendMessage` collide with `ephemeral.sendMessage`. Re-keying by full dotted name.

`ReportResult`/`WebViewResult` showing "absent from BOTH" is suspicious. Checking their base declarations.

Base namespaces are declared via variants, not as bare ctors. Refining to resolve a namespace by any ctor returning it.

Checking whether any of the 23 request ids reappear at 227 under a different name (the real "layer moved" signal).

Now checking whether the layer arithmetic is already pinned anywhere, before deciding on the test file.
