READ-ONLY AUDIT of a PHP/Laravel library at /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file in that repo. No git write commands. You may write throwaway probe scripts ONLY under /tmp. Do NOT run the full test suite.

TRACK: ZERO-REGEX COMPLIANCE for src/Teleframe/Passport/.

The repo has a hard rule (stated in AGENTS.md): `preg_*()` is BANNED in `src/` outside an allow-list (`src/Laravel/*`, `src/Schema/*`, `src/Bot/*` are allowed). `src/Teleframe/Handler/**` and `src/Core/**` are STRICTLY zero-regex. This audit must verify `src/Teleframe/Passport/` is zero-regex.

Run and REPORT the VERBATIM OUTPUT of these searches (copy the actual command output, do not paraphrase):

1. Regex-function calls under src/Teleframe/Passport/:
   `rg -n 'preg_[a-z_]+' src/Teleframe/Passport/`  (use `grep -rnE 'preg_(match|match_all|replace|replace_callback|replace_callback_array|split|split_callback|quote|grep|filter|gsub|replace_callbacks)\b' src/Teleframe/Passport/` if ripgrep is unavailable, or use whichever search tool is available — but report the exact command AND its output)
   Cover ALL preg_* variants, including: preg_match, preg_match_all, preg_replace, preg_replace_callback, preg_replace_callback_array, preg_split, preg_quote, preg_grep, preg_filter, preg_last_error, preg_replace_callbacks, and the /e-modifier usage.

2. Also check for indirect/dynamic regex invocation:
   - `call_user_func` with a 'preg_' string
   - variable functions built from strings containing preg_
   - `rtrim`/string-built patterns passed to any wrapper named like a regex helper
   - grep for the literal substring `preg_` anywhere (even inside comments or strings) under src/Teleframe/Passport/

3. VERIFY THE GATE ITSELF: find how the repo mechanically enforces this. Look for a phpstan config (phpstan.neon / phpstan.neon.dist / phpstan.dist.neon) and read the `disallowedFunctionCalls` rule the AGENTS.md mentions. Report `path:line` + the verbatim config lines showing which paths are excluded and which pattern is banned. Confirm whether `src/Teleframe/Passport/` is inside the enforced (non-excluded) set.

4. Optionally run the mechanical gate on just this path if it is cheap and scoped — e.g. a phpstan run limited to that directory — with a `timeout` (e.g. `timeout -k 5 180 vendor/bin/phpstan analyse src/Teleframe/Passport --no-progress`). If the run is too slow, incomplete, or errors out, report that honestly rather than claiming a pass.

5. COUNT the files scanned: `ls src/Teleframe/Passport/*.php | wc -l` so the reader knows the coverage of the audit.

REPORT FORMAT — compact:
- VERDICT: COMPLIANT (0 hits) / NON-COMPLIANT (list every hit) / INCONCLUSIVE
- The exact commands run and their verbatim output (especially any hit, with `path:line` and the quoted offending line)
- The phpstan gate config with `path:line` + verbatim lines, confirming this path is enforced
- Result of the scoped phpstan run (or an honest note that it could not be run / was inconclusive)
- File count covered.
Never invent a line number or invent command output — paste what the tool actually returned.

I'll start by orienting in the repo and locating the target directory and gate config.

The directory exists. Now let me check tooling and run the core searches.

`rg` 15.1.0 available, 50 files, no subdirectories. Now the core searches:

Zero hits — but `rg` respects `.gitignore` by default. Let me verify nothing is being skipped, and run the indirect-invocation checks.

Zero `preg_` hits across every variant and search mode. The `$onLogin(...)` hits are closure invocations, not string-built functions — and since the literal substring `preg_` appears **zero times** in the directory, no indirect path can exist. Now the gate config:

Gate confirmed. Now the scoped phpstan run:

Dependencies are installed (phpstan + the disallowed-calls extension). Running the scoped gate with a timeout:

Scoped run passes. Now a **negative control** to prove the rule actually fires (so "No errors" isn't a silent no-op), plus verification I modified nothing:

Negative control fired — the rule is live. Let me confirm the dirty files are pre-existing (not mine) and fix an exit-code artifact in my own probe:

## VERDICT: **COMPLIANT** — 0 hits

### 1. Regex-function calls — all zero

`rg` 15.1.0 was available, so I ran the primary command as specified:

```
$ rg -n 'preg_[a-z_]+' src/Teleframe/Passport/
--- exit: 1 --- (no output — 0 matches)
```

Explicit all-variant enumeration (covers `preg_match`, `preg_match_all`, `preg_replace`, `preg_replace_callback`, `preg_replace_callback_array`, `preg_split`, `preg_quote`, `preg_grep`, `preg_filter`, `preg_last_error`):

```
$ rg -n --no-heading -w -e preg_match -e preg_match_all -e preg_replace -e preg_replace_callback \
    -e preg_replace_callback_array -e preg_split -e preg_quote -e preg_grep -e preg_filter \
    -e preg_last_error src/Teleframe/Passport/
--- exit: 1 ---        (no output)
```

`grep -E` fallback from the spec — also clean:

```
$ grep -rnE 'preg_(match|match_all|replace|replace_callback|replace_callback_array|split|split_callback|quote|grep|filter|gsub|replace_callbacks)\b' src/Teleframe/Passport/
--- exit: 1 ---        (no output)
```

I did **not** rely on defaults blindly: `rg` honors `.gitignore`, so I confirmed coverage wasn't being hidden.

```
$ git check-ignore -v src/Teleframe/Passport/*.php
(exit 1; empty = none ignored)

$ rg -n --no-ignore --hidden -i 'preg_' src/Teleframe/Passport/
--- exit: 1 ---        (no output)

$ grep -rnF 'preg_' src/Teleframe/Passport/          # literal substring, any context
--- exit: 1 ---        (no output)
```

The literal substring `preg_` does not occur **anywhere** in the directory — not in code, comments, strings, or heredocs. That is the strongest form of the check: it forecloses the `/e`-modifier and any remaining preg variant without needing to enumerate them.

### 2. Indirect/dynamic invocation — none reachable

```
$ rg -n --no-ignore -e 'call_user_func' -e '\$\w+\s*\(' -e 'create_function' -e 'eval\s*\(' \
       -e 'assert\s*\(' -e 'Closure::fromCallable' src/Teleframe/Passport/
src/Teleframe/Passport/RedisAtomicCacheStore.php:91:        return self::unwrap($this->eval($this->prefixed($key)));
src/Teleframe/Passport/RedisAtomicCacheStore.php:171:    private function eval(string $key): mixed
src/Teleframe/Passport/RedisAtomicCacheStore.php:194:        $raw = $connection->eval(self::GETDEL_SCRIPT, 1, $key);
src/Teleframe/Passport/PassportWireLogin.php:119:            $onLogin($user);
src/Teleframe/Passport/PassportAnonymousLoginService.php:429:            $onLogin($user);
src/Teleframe/Passport/PassportValueValidator.php:47:     *  - a §5 type is present but not in $allowedTypes (refused); or
src/Teleframe/Passport/PassportLoginService.php:139:     * Issue a fresh one-time nonce bound to $userId (the host starts the
src/Teleframe/Passport/PassportLoginService.php:308:            $onLogin($user);
```

All benign, and none is regex: the three `eval` hits are the **Lua** `EVAL` Redis command plus a same-named private helper for `GETDEL_SCRIPT` — not PHP `eval` on a code string. The `$onLogin($user)` hits are invocations of a closure parameter. `call_user_func` / `create_function` / `assert`: no hits. No `rtrim`-built or variable-assembled patterns. Since the string `preg_` never appears, no string-built dynamic function could reach one either.

### 3. The gate — `src/Teleframe/Passport/` is enforced

`phpstan.neon.dist` (the only phpstan config; `composer.json:87` runs `stan` against it):

```
6:    paths:
7:        - src
8:    excludePaths:
...
12:        - src/Schema/Generated/**
13:        - src/Laravel/Migrations/**
14:    disallowedFunctionCalls:
15:        -
16:            function: 'preg_*'
17:            message: 'Regex is banned in the core teleframe engine. Use tokenizer or string funcs.'
18:            allowIn:
19:                - src/Laravel/*
20:                - src/Schema/*
21:                - src/Bot/*
```

Analysis covers `src` wholesale (`paths`, line 7). The only exclusions are `src/Schema/Generated/**` and `src/Laravel/Migrations/**` (12–13), and the only `allowIn` carve-outs are `src/Laravel/*`, `src/Schema/*`, `src/Bot/*` (19–21). **`src/Teleframe/Passport/` is in neither list — it is inside the enforced set.** I verified this positively rather than by absence-of-evidence.

### 4. Scoped phpstan run — PASS, plus a negative control

```
$ timeout -k 5 180 vendor/bin/phpstan analyse -c phpstan.neon.dist src/Teleframe/Passport --no-progress
=== BEGIN VERBATIM OUTPUT ===

 [OK] No errors

=== END VERBATIM OUTPUT ===
```

To prove that `[OK]` isn't a silent no-op (misconfig, unloaded extension, wrong level), I ran a control file containing one `preg_match` at `/tmp/tf-audit-probe/Probe.php`:

```
  Line   /tmp/tf-audit-probe/Probe.php
 ------ ----------------------------------------------------------------
  7      Calling preg_match() is forbidden, Regex is banned in the core
         teleframe engine. Use tokenizer or string funcs. [preg_match()
         matches preg_*()]
         🪪  disallowed.function
 ------ ----------------------------------------------------------------

 [ERROR] Found 1 error
```

The rule genuinely fires. True exit codes (my first probe printed `echo`'s status, not phpstan's — corrected):

```
negative control (preg_match present) exit = 1  [expect 1]
Passport directory exit = 0  [expect 0]
```

So: control fails, target passes — the PASS is meaningful.

### 5. Coverage

```
$ ls src/Teleframe/Passport/*.php | wc -l
50
```
50 files / 7,034 lines, flat directory (no subdirectories), 100% scanned by every command above.

### Read-only compliance

No file in the repo was created, modified, or deleted; no git write commands. All probe output confined to `/tmp/tf-audit-probe/Probe.php`. `git status --porcelain -- src/Teleframe/Passport/` is **empty** — the track is clean. The working tree does show unrelated pre-existing modifications (`.brain/*`, `src/Laravel/*`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, etc.) that predate this session and are outside my scope; I left them untouched.

**Conclusion:** `src/Teleframe/Passport/` is zero-regex. Statically clean, mechanically gated, and the gate demonstrably works.
