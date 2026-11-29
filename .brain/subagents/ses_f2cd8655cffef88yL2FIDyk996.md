# Subagent report `ses_f2cd8655cffef88yL2FIDyk996`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2cd924a9ffek4L8MLf8ku4P2a`
- title: Survey specs + plans docs (@explore subagent)
- started: 2026-09-24T11:23:03Z
- messages: 8
- tokens in/out/reasoning: 50807/8915/0

---

All searches are complete. Here is the compact structured report.

---

# Doc Survey — data-core metamodel design thinking in `docs/`

**Headline finding:** The data-core discovery (data + constraints → obligations → indication → application, OO not YAML, auto-generated validators/requests/events) exists in **exactly two files**: the raw verbatim and the goals index. **Zero** specs/plans under `docs/superpowers/` dated 2026-09-09 or later mention it. The only "metamodel" vocabulary in `docs/superpowers/` refers to the *existing schema-generator metamodel* (TL → migrations/models/DTOs/factories) — a different, already-shipped concept. Your gap-analysis spec would be the first document to map the discovery onto the repo.

---

## 1. `docs/superpowers/specs/2026-09-07-teleframe-vision-verbatim.md` (220 lines, upstream truth)

- **Purpose:** Owner's raw verbatim (2026-09-07) — "Laravel for Telegram": Telegram updates are first-class requests ("uprates") with routing, validators, middleware, Eloquent identity bindings; two-layer separation (truth mirror vs. responding layer); 12-layer navigation index (intake/mirror, uprate routing, loop prevention, validators, identity, services, miniapp, auth trio, bot map, keyboards, templates, stage machine).
- **Data-core vocabulary:** **None.** No "data core", "semantic gate", "declaration/indication/application layer", "obligation", or "metamodel". Layer vocabulary is the 12-item framework-layer index (lines 200–215) + "uprate", "two-layer separation", "loop prevention".
- **Relevance to your spec:** the vision doc is the parent-layer philosophy the 09-09 discovery references ("semantic gates in the same parent dir"), but contains none of the data-core language itself. Your spec should cite it as the upstream vision, not as prior data-core design.

## 2. `docs/superpowers/specs/2026-09-07-framework-layers-gap-analysis.md` (179 lines)

- **Purpose:** Gap-mining for framework layers I–V (uprate routing/loop prevention, identity bindings, keyboards, message templates, stage machine), each with Laravel→exists→gap tables, frictions, OPEN QUESTIONS Q1–Q20 + rulings.
- **Data-core vocabulary:** **None in the data-core sense.** It uses "constraint(s)" only in the route-matching sense (line 22: "no constraints, no chat-type/account scoping"; global hard constraints 1–8) and "declaration" only for *route* declarations (line 20: "code never declares routes"; line 55/147: "in-code declarations compiled INTO Redis hash"). No declaration/indication/application layer stack, no obligations.
- **Relevance:** confirms the repo has no dev-facing declarative vocabulary today — your spec's "declare data + constraints" is a brand-new axis on top of this.

## 3. All `docs/` grep hits for the discovery vocabulary

**"semantic gate" (exact phrase) — 3 hits, all in discovery docs:**
- `docs/verbatim-goals.md:627` — "the user pointed at 'semantic gates in the same parent dir' on 09-09"; notes no 09-09+ spec/plan for the metamodel exists, grep 0 hits for validator/Request/Event auto-gen in `src/`
- `docs/verbatim/2026-09-09-app-core-design.md:82` and `:119` — "i think the thing we found is more related to the semantic gates in the same parent dir but i am not sure still aobut where to sotre it"

**"data core" / "data-core" — 5 hits:**
- `docs/verbatim-goals.md:620` ("requests/validators/events auto-shaped from the data core"), `:626` ("where the data core dictates")
- `docs/verbatim/2026-09-09-app-core-design.md:73`, `:110` ("our first abestration layer of data core and uper levels are a new combination")

**"metamodel" — 5 hits (2 distinct meanings!):**
- Data-core sense: `docs/verbatim-goals.md:612, 614, 623` (Cycle-9 index: "Data-core metamodel", "the OO metamodel… classes for DataDeclaration/Constraint/Obligation/Indication")
- **Schema-generator sense (NOT the discovery):** `docs/superpowers/specs/2026-09-07-teleframe-unification-design.md:86` ("mirror metamodel → migrations/models/DTOs/factories") and `docs/superpowers/plans/2026-09-08-phase2-module-merge.md:23,128` ("generator metamodel" — referenced as a runtime dependency of Ingest). These are the existing shipped pipeline your spec should build *on*, not duplicate.

**"obligation" — 6 hits:**
- `docs/verbatim-goals.md:614, 616, 620` ("core obligations drive validation, requests, events"; "data plus constraints makes the core obligations…")
- `docs/verbatim/2026-09-09-app-core-design.md:79, 116` ("data plus constraints makes the core obligations and the app logic forms from core obligations"), `:140` ("the data and constraint is declaration and obligation is indication")

**"declaration" / "indication" — 20 hits; discovery-relevant ones:**
- `docs/verbatim-goals.md:620, 622, 623` (the objective + gap-writeup mapping "declaration/indication/application layers" onto the repo; first-wave: "extend the existing regenerator to emit validators/requests/events from the TL mirror declarations")
- `docs/verbatim/2026-09-09-app-core-design.md:70/107` (gaps = "constraint declarations"), `:79/116` (pass from "dexlaration laeyr to indication laeyr"), `:140` (data+constraint = declaration, obligation = indication, "maybe some other words in english that ends with ation… like observation"), `:143` ("the exact chain that links these entities from the declaration to indication to application"), `:158` ("declaration→indication→application" chain; "requests validator events all of them by following this clue can be shape automaticaly")
- Unrelated senses: route declarations (`framework-layers-gap-analysis.md:20,55,147`, `uprate-router-design.md:28`), TL type-variable declarations (`zero-regex-hardening.md:58,236`, `method-layer-schema-pipeline.md:5`), stage-machine mis-declaration (`phase5e/design:57/211`)

**"application layer" — 1 hit:** `docs/verbatim-goals.md:622` only.

**Sanity check:** grep of `docs/superpowers/` alone for `semantic gate|data core|data-core|obligation|declaration layer|indication layer` → **zero hits**. All discovery vocabulary lives outside `docs/superpowers/`.

## 4. `docs/superpowers/plans/2026-09-07-master-roadmap.md` (136 lines)

- **Purpose:** Phase 0–4 substrate + framework layers 5a–5g roadmap, each ticked done.
- **Section headings:** Phase 0 Standalone Foundation · Phase 1 Schema Upgrade Pipeline · Phase 2 Module Merge · Phase 3 Handler Substrate · Phase 4 Laravel Thin Bridge · Phase 5a Uprate Router + Loop Prevention · 5b Identity & Laravel Bindings · 5c Keyboard Objects · 5d Message Templates · 5e Stage Machine · 5f Bot Map · 5g Mini-App Hosting · Autonomy protocol · Roadmap rules.
- **Data-core/metamodel/generation wave:** **None.** The roadmap's "declaration" is route-declaration only (5a). No data-core, no metamodel, no validator/Request/Event generation wave. Your spec is unplanned territory — no roadmap slot reserved.

## 5. The three Telegram-mirror plans (heads) — what they delivered

- **`plans/2026-09-09-telegram-id-mirror-and-relations.md`** (573 lines, ✅ COMPLETE): canonical int64 peer longs (`PeerIdTool`), denormalized `account_id` + per-account `(account_id, peer, tl_id)` uniques, `AccountScope` isolation, generated `belongsTo`/`hasMany` relations, content-addressed index names. Delivered: **ids, tenancy, relations, indexes** through the TL→migration→model regenerator.
- **`plans/2026-09-10-telegram-mirror-schema-implementation.md`** (114 lines, ✅): replaced UUID/CTI with Telegram-native IDs — one table per TL constructor, global-ID types (`id:long`) as PKs, scoped-ID composite uniques, `constructorTable()`. Delivered: **native-ID migration generation**.
- **`plans/2026-09-11-telegram-mirror-nf5-generator.md`** (2191 lines): deterministic `teleframe:mirror` generator (`Nf5Catalog` → `Nf5TableResolver` → `Nf5MigrationWriter`/`Nf5ModelWriter`) emitting NF5 migrations + models. Delivered: **full NF5 migration/model generation** (zero nullable/JSON/blob, `(account_id, id)` PKs).

**Net:** the shipped generator covers schema→**migration→model/DTO/factory** only — never validators/requests/events. That is the exact seam your spec extends.

## 6. The two mirror-schema design specs (heads) — principles

- **`specs/2026-09-10-telegram-mirror-schema-design.md`** (622 lines, **Status: SUPERSEDED** 2026-09-11): TDLib-style domain tables (~15) with extracted columns + `tl_data JSONB`; ID strategy table (global vs scoped).
- **`specs/2026-09-11-telegram-mirror-schema-nf5-design.md`** (1017 lines, **Active**): full NF5 relational mirror — zero JSON/blob/NULLable; three-layer classification (36 tables / 102 child / 463 ephemeral); "every datum's meaning is absolute given its existence" (row exists = fact exists); NF5 normalization. Wire Layer 227 / catalog 229 gap intentional.
- **Relevance:** NF5's "existence-based meaning" is philosophically adjacent to your data-core notion (constraints ⟶ what must exist), but the spec itself uses none of the data-core vocabulary. Worth citing as the closest existing "declare it and meaning follows" pattern.

## 7. Late (2026-09-09+) specs/plans mentioning the data-core — **none**

Checked per the greps above (all `docs/` + `docs/superpowers/` subdir, case variants) plus `specs/2026-09-20-telegram-store-design.md` head (TStore: chunking/sealed-or-raw/MinIO/facade — no data-core mention). Confirmed by `verbatim-goals.md:627`: "The index has NO entry quoting any 2026-09-09 slice; no spec/plan dated 09-09+ for the metamodel exists." The **09-09+ files that do exist** (credential-vault 09-09, phase3-handler-substrate 09-09, live-readiness 09-09, mirror plans 09-09/10/11, tdlib analysis 09-10/11, sql-extraction 09-12, schema-forensic 09-13, nf5-reverse-engineering 09-14, control-layer/tstore/relay 09-20/21) never use the discovery vocabulary.

---

## Bottom line for your gap-analysis spec

| What exists | Where |
|---|---|
| The philosophy (verbatim, 09-09): data+constraints → core obligations; declaration → indication → application chain; requests/validators/events auto-shape; OO not YAML; "ask me after" gate | `docs/verbatim/2026-09-09-app-core-design.md` (esp. lines 70, 73, 79, 107, 110, 116, 140, 143, 158) |
| The forward-looking cycle definition (objective, mission plan, success criteria, "no spec exists yet" reality) | `docs/verbatim-goals.md:612-627` (Cycle 9) |
| Upstream vision (no data-core vocabulary) | `docs/superpowers/specs/2026-09-07-teleframe-vision-verbatim.md` |
| Layer gap analysis to build upon (route-constraint sense only) | `docs/superpowers/specs/2026-09-07-framework-layers-gap-analysis.md` |
| The existing generation pipeline your spec extends (schema → migration/model/DTO/factory) | unification-design.md:86, phase2-module-merge.md:23/128, mirror plans 09-09/10/11, NF5 specs 09-10/11 |
| The "semantic gates" the user alluded to | only `verbatim-goals.md:627` + `verbatim/2026-09-09-app-core-design.md:82/119` — no other doc names them; the goals index interprets them as the 09-07 vision + semantics docs in `docs/superpowers/specs/` |

No existing design document to reference or duplicate for the data-core metamodel — you are writing the first one. The verbatim + Cycle-9 index (esp. the mission plan at `verbatim-goals.md:621-626`) are the documents your spec should cite as upstream, and the mirror/Nf5 generator plans are the concrete extension points ("extend the existing regenerator to emit validators/requests/events from the TL mirror declarations" — `verbatim-goals.md:623`).
