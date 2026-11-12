READ-ONLY AUDIT of a PHP/Laravel library at /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file in that repo. No git write commands. You may write throwaway probe scripts ONLY under /tmp. Do NOT run the FULL test suite (running a single small targeted test file is allowed if needed, with a timeout, but prefer reading).

TRACK: LIVE-RUN / TEST PROVENANCE for tests/Passport/.

QUESTION 1 — Does ANY test or fixture in tests/Passport/ represent a REAL OBSERVED Telegram response, or are all fixtures hand-built / spec-derived?

Read in full (they were named as key files):
  - tests/Passport/SpecCredentialFactory.php
  - tests/Passport/PassportElementFactory.php
  - tests/Passport/PassportSpecConformanceTest.php
Also look for any fixture that reads a recorded JSON/array payload:
  - search tests/ for `file_get_contents`, `json_decode`, `*.json` fixture files, `__DIR__` + data path, `fixtures`, `recorded`, `sample`, `fixture`
  - list any data/fixture files: `find tests -iname '*.json' -o -iname '*fixture*' -o -iname '*recorded*'`
For each fixture source you find, report EXACTLY where the values originate: hard-coded PHP arrays? derived from a TL schema file (e.g. src/Schema/)? transcribed from public Telegram docs by hand? copied from a real capture (and is there any provenance comment saying so)?

QUESTION 2 — Is there any OPT-IN FLAG / ENV VAR that would fund a LIVE run against real Telegram?

Grep all of tests/Passport/ for env access:
  - `getenv`, `env(`, `$_ENV`, `$_SERVER`, `TELEFRAME_`, `putenv`
List EVERY env var referenced in tests/Passport/ with file:line and the verbatim line. Then compare against the repo's known live-gate env vars mentioned in AGENTS.md (e.g. `TELEFRAME_PG`, `TELEFRAME_MYSQL`) and any live-credential convention (check AGENTS.md and docs for what a "live gate" looks like in this repo).
Verdict: is there a live-gated Passport test, or is Passport entirely offline/spec-derived? If a live gate exists, quote its guard line exactly. If not, say explicitly "no env-gated live passport test exists" and show the (empty or credential-free) result of your grep.

QUESTION 3 — cross-check: does any test claim end-to-end behaviour against real Telegram? Look at tests/Passport/PassportDecryptorE2eTest.php specifically — read it and report what "E2e" means there: is it E2E against a real Telegram server, or E2E through the local decrypt pipeline with a synthetic vector? Quote the evidence (a `markTestSkipped`, a hard-coded ciphertext blob, a comment claiming real-world provenance, etc.).

REPORT FORMAT — compact:
- Q1: per-fixture-source table: `path:line` + verbatim evidence + verdict (HAND-BUILT / SPEC-DERIVED / RECORDED-FROM-LIVE)
- Q2: list of env vars found (or "none"), plus the verdict on a live-gated passport test
- Q3: what "E2e" actually means in PassportDecryptorE2eTest.php, with quotes
- Explicit list of what you VERIFIED by reading vs what you could not determine.
Never invent a line number — open the file and cite the real one.

I'll start by mapping the directory and reading the named files.

No fixture/data files under `tests/Passport/`. Reading the three named files in full.

Both factories are explicitly spec-derived. Now the conformance test and the E2e test, plus the env grep.

Important: `PassportSpecConformanceTest.php:27` claims tests "failed against real Telegram data". Now the env grep and payload-source searches.

One file does read from disk — `PassportDocsLoginClaimTest.php`. Reading it, plus the MTProto claims test's fixture sourcing.

Verifying the referenced source files exist and hunting for any hard-coded ciphertext blob (a recorded vector).

Checking whether the spec doc claims any real capture, and the repo's live-gate convention for contrast.

One last check — the C3 correction, which relates to the "failed against real Telegram data" claim.

# AUDIT — `tests/Passport/` live-run / test provenance

## Q1 — Fixture provenance table

No `.json`, `*fixture*`, `*recorded*`, or `*sample*` file exists anywhere under `tests/Passport/`. All payload values originate from one of four sources.

| path:line | verbatim evidence | verdict |
|---|---|---|
| `tests/Passport/SpecCredentialFactory.php:17` | ` * factory, derived from `docs/reference/telegram-passport-official.md` and` | **SPEC-DERIVED** |
| `tests/Passport/SpecCredentialFactory.php:41-42` | ` * Zero regex; plain PHP; nothing is written to disk and no key is committed —` / ` * every keypair here is generated per test run.` | **SPEC-DERIVED** (keys minted per run, `:55-77`) |
| `tests/Passport/SpecCredentialFactory.php:210` | `return chr($length).random_bytes($length - 1).$json;` | **HAND-BUILT** (padding synthesized, not recorded) |
| `tests/Passport/SpecCredentialFactory.php:264` | ` * key/iv → encrypt) is upstream's own order, transcribed literally.` | **SPEC-DERIVED** |
| `tests/Passport/PassportElementFactory.php:22-24` | ` * So the shape is built here, in ONE place, from the Bot API field` / ` * documentation (vendored at `src/Schema/schema/sources/botapi-spec.json`):` | **SPEC-DERIVED** (vendored spec; file confirmed present, 970 KB) |
| `tests/Passport/PassportElementFactory.php:46` | ` * Zero regex; plain PHP; no keys, no disk, no container.` | **SPEC-DERIVED** |
| `tests/Passport/PassportSpecConformanceTest.php:14-15` | `` * `docs/reference/telegram-passport-official.md`, with fixtures transcribed`` / ` * from upstream's own words.` | **SPEC-DERIVED** |
| `tests/Passport/PassportSpecConformanceTest.php:17-19` | ` * The rule this file exists to enforce: a fixture is built from the SPEC, and` / ` * where the spec and the implementation disagree the fixture is RIGHT and the` / ` * implementation is wrong.` | **SPEC-DERIVED** |
| `tests/Passport/PassportSpecConformanceTest.php:391-401` | PersonalDetails fixture: `'first_name' => 'Marie', 'last_name' => 'Curie', … 'first_name_native' => 'Мария'` | **HAND-BUILT** (illustrative values, not a real user's) |
| `tests/Passport/MtprotoPassportClaimsTest.php:48-56` | ` * THE POLARITY RULE, inherited from `SpecCredentialFactory`: fixtures are built` / ` * from the specification, … assembled from the GENERATED schema types … (`MessageActionSecureValuesSentMeData` (api.tl:167 …)` | **SPEC-DERIVED** (generated TL schema types, `src/Schema/Generated/`) |
| `tests/Passport/MtprotoPassportClaimsTest.php:74-78` | ` * a real `peerUser` `user_id` …` / `private const SENDER_TG_ID = 1724372757;` | **HAND-BUILT** — "real" means *correct MTProto spelling*, not an observed sender |
| `tests/Passport/PassportDocsLoginClaimTest.php:40,43` | `$path = dirname(__DIR__, 2).'/'.$relative;` / `return (string) file_get_contents($path);` | **DOC-READ** — the only disk read in the suite; asserts on `docs/*.md` prose, **not** a captured Telegram payload |

**RECORDED-FROM-LIVE: none.** Verified by three independent greps: zero base64 literals ≥40 chars (no recorded ciphertext blob), zero `curl_`/`fsockopen`/`stream_socket_client`/`https://api.telegram`, and zero fixture-data files in the directory.

## Q2 — Env-gated live run

```
$ grep -rnE "getenv\(|[^a-zA-Z_]env\(|\$_ENV|\$_SERVER|TELEFRAME_|putenv\(|markTestSkipped|markTestIncomplete" tests/Passport/
NO MATCHES AT ALL
```

**Env vars referenced in `tests/Passport/`: NONE.** Not `TELEFRAME_PG`, not `TELEFRAME_MYSQL`, not anything. Not even a `markTestSkipped` — so there is no guard line to quote, because no test can be skipped.

**Verdict: no env-gated live passport test exists.** Passport is entirely offline/spec-derived. This is consistent with the repo convention in `AGENTS.md:59` (`tests never require real credentials; live gates are opt-in`) and `AGENTS.md:88-89`, where the only two live gates are the `tests/Pg` and `tests/MySql` DB tracks. `tests/Passport/` is not gated at all — it simply never asks for the outside world.

## Q3 — What "E2e" actually means in `PassportDecryptorE2eTest.php`

**E2E through the local decrypt pipeline with a synthetic vector. Not E2E against a Telegram server.**

The file's own header, `tests/Passport/PassportDecryptorE2eTest.php:12-16`:
> ` * The REAL crypto round-trip: a throwaway RSA keypair is generated at test`
> ` * time (openssl, nothing committed), a fixture passport payload is sealed`
> ` * into the Telegram credential envelope with {@see SpecCredentialFactory} —`
> ` * transcribed from upstream's build order, NOT copied from the implementation`

"E2e" scopes **the crypto algorithm only**: both sides of the seal/unseal (fixture encrypts, `PassportDecryptor` decrypts) run in-process. The payload at `:39-45` is a hand-built array (`'first_name' => 'Ada', 'last_name' => 'Lovelace'`, `'nonce' => 'aabbccddeeff00112233445566778899'`). No network, no `markTestSkipped`, no capture. `E2e` here means "the full decrypt pipeline including RSA-OAEP, key derivation and padding", **not** "end-to-end against Telegram".

---

## ⚠️ One finding worth your attention

`tests/Passport/PassportSpecConformanceTest.php:26-30` asserts live-world provenance that no artifact in the repo supports:

```
 * Every test here names the step it proves, and the three that failed against
 * real Telegram data are marked BEFORE-THIS-FIX:
 *
 *   §3.4 the 32–255 byte padding is stripped.           (BEFORE-THIS-FIX)
 *   §3   AES-CBC carries no implicit block padding.       (BEFORE-THIS-FIX)
```

Two problems:
1. **"the three"** — only two items are marked in the list that follows.
2. **"failed against real Telegram data"** — the upstream reference this file defers to says the opposite about how the defect was found. `docs/reference/telegram-passport-official.md:184-187` (correction C3): *"That mis-reading was implemented (twice, in two successive revisions) and was caught only because a test was written to pin the invented-coordinate"*. And `:14-17` attributes C3 to *"implementing against this file and finding the implementation unreachable from real Telegram"* — a determination made from the vendored Bot API type, not from a capture. My grep for capture language in that doc (`captur|observed|recorded from|dump|sniff|replayed|actual response`) returned **NONE**.

So the fixtures are spec-derived — which is fine and is the stated design — but one comment overclaims a live capture that never happened. Every other file in the directory is honest about being spec-only.

## VERIFIED vs NOT DETERMINED

**Verified by reading/grep (primary sources, real line numbers):** all three named files read in full; every row of the Q1 table; the empty env grep; the absence of any fixture/JSON data file under `tests/Passport/`; the three negative greps (base64 blobs, network calls, `markTestSkipped`); the existence and provenance headers of both `docs/reference/telegram-passport-official.md` and `src/Schema/schema/sources/botapi-spec.json`; the `AGENTS.md:59`/`:88-89` live-gate convention; the `BEFORE-THIS-FIX` marker count.

**Could not determine:**
- **Whether a real capture ever existed outside this repo.** My evidence is internal-only; if Telegram data was ever pasted into a commit, a branch, or an issue tracker, it is not reachable from `tests/Passport/` as it stands.
- **The git history behind the "failed against real Telegram data" line** — whether a capture predates the current fixtures. I made no git write commands and did not run `git log -S`, so I cannot say whether that comment is a stale memory of genuine live testing or a figure of speech.
- **The 21 other Passport test files in full.** I read the named files in full, grepped all 33 files for env/fixture/network evidence, and read targeted sections of two others. I did not individually trace the fixture construction in `PassportLoginServiceTest.php`, `PassportIdentityIntakeTest.php` (928 lines), `SecureValueTraversalTest.php` (650) or `MtprotoPassportClaimsTest.php` (867). Their headers all assert spec-derived polarity and none tripped any of my provenance greps, but I did not verify each fixture by hand.

No files were modified, created, or deleted in the repo; no git write commands were run; no tests were executed.
