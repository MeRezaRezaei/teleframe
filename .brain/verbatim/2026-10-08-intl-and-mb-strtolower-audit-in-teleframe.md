You are an L3 research agent (parent: `nfc-normalisation`, an L2 agent). REPO: /home/me/Documents/projects/teleframe, branch main.

YOU ARE **READ-ONLY**. Do NOT edit, create, or delete ANY file. Do NOT run git commands that mutate state (no add/commit/checkout/stash/reset). Do NOT run composer install/update. Another agent is editing files concurrently — your only job is to REPORT FACTS I MEASURED, with real quoted command output.

FIRST ACTION (before any research): append one row to the tail of `/home/me/Documents/projects/teleframe/docs/agent-registry.md` using shell append (`cat >> file <<'ROW'`). Use exactly this row, substituting your own id/start time:
`| **intl-and-casefold-audit** | L3 | execution | nfc-normalisation (L2) | read-only audit: intl availability, composer.json ext block, house degrade pattern, mb_strtolower locale hazard | <ISO8601 now> | in progress |`
Do this with ONE `cat >> ... <<'ROW'` heredoc. If it fails, continue and note it in your report.

Every command bounded with `timeout -k 5 <secs> <cmd>` (10-40s). Exit 124 is a NAMED FAILURE you report, never a silent retry.

## YOUR FOUR RESEARCH TASKS

### 1. intl availability, measured
Run and QUOTE the real output of each:
- `php -r 'echo extension_loaded("intl") ? "intl YES" : "intl NO", PHP_EOL; echo class_exists("Normalizer") ? "Normalizer YES" : "Normalizer NO", PHP_EOL; echo (new Normalizer)->getRawDecomposition("e\u{0301}") === "" ? "" : "";' 2>&1` (or a simpler safe variant if the last part errors — report what you actually ran)
- `php -r 'echo PHP_VERSION, PHP_EOL; echo INTL_ICU_VERSION ?? "n/a", PHP_EOL;' 2>&1`
- `php -m 2>/dev/null | grep -i -E "intl|mbstring|iconv" `
- Demonstrate actual normalisation behaviour and LENGTH CHANGE, which I need for byte-arithmetic reasoning:
  - `php -r 'require "vendor/autoload.php"; $a="\u{00E9}"; $b="e\u{0301}"; echo "pre bytes=".strlen($a)." chars=".mb_strlen($a,"UTF-8"),PHP_EOL; echo "dec bytes=".strlen($b)." chars=".mb_strlen($b,"UTF-8"),PHP_EOL; $na=Normalizer::normalize($a,Normalizer::FORM_C); $nb=Normalizer::normalize($b,Normalizer::FORM_C); echo "nfc(pre)=".bin2hex($na)." nfc(dec)=".bin2hex($nb)." equal=".var_export($na===$nb,true),PHP_EOL;' 2>&1`
  - Also test a case where NFC changes CHARACTER COUNT but not bytes trivially, and a Hangul or similar, to characterise length change.
  - Test: does `Normalizer::normalize` ever return FALSE (invalid UTF-8 input)? `php -r 'var_dump(Normalizer::normalize("\xC3\x28", Normalizer::FORM_C));' 2>&1` — report exactly what it returns.
  - Test whether normalize is IDEMPOTENT (normalize(normalize(x)) === normalize(x)) on a mixed sample.

### 2. composer.json — the exact `require` block and where `ext-intl` belongs
- Print the full `require` block of `/home/me/Documents/projects/teleframe/composer.json` verbatim.
- Confirm whether `ext-intl` is already mentioned ANYWHERE in composer.json (require, require-dev, suggest, conflict) — grep it.
- Report the exact alphabetical position `ext-intl` must occupy among the ext-* entries, and show the surrounding lines with line numbers.
- Report the `suggest` block verbatim if present.
- Report the composer.json schema/version constraints that might matter (`config.platform`, `minimum-stability`, etc.).
- Check whether the repo has a phpstan config that asserts something about composer.json or platform requirements — look for `phpstan.neon*`, and grep for `ext-intl` / `platform` across config files and `bin/`.

### 3. The house pattern for a missing-extension dependency
- Read `/home/me/Documents/projects/teleframe/src/Laravel/Store/Queue/AmqpUploadQueue.php` and report EXACTLY how it degrades/refuses when ext-amqp is absent: quote the guard code (with file:line), the exception type and message thrown, and whether it fails at construction, at arm time, or at first use.
- Find every OTHER place in `src/` that guards on a missing PHP extension (grep for `extension_loaded`, `class_exists` on extension classes). List file:line and a one-line summary of each pattern.
- Report whether the repo prefers hard-require (composer require) or guarded-degradation ANYWHERE ELSE, so I can see the real convention. Quote the evidence.

### 4. The `mb_strtolower` locale hazard — measured, not guessed
- List EVERY call site of `mb_strtolower` in `src/` with file:line and the exact argument list (note whether an explicit encoding is passed, and whether a locale is passed via `setlocale` anywhere).
- Grep for `setlocale` in `src/`, `bin/`, `phpunit.xml*`, `.gitlab-ci.yml` — report every hit. This determines whether a Turkish locale could ever be active.
- MEASURE the performance claim: time 20,000 iterations of `mb_strtolower` under the current locale vs a Turkish locale, and quote real numbers. Use something like:
  `php -r '...'` that loops `str_repeat("İstanbul",1)` etc. Actually simplest reliable measurement: for locale in C, tr_TR.UTF-8, de_DE.UTF-8 — run N=200000 iterations of `mb_strtolower($s,"UTF-8")` on a fixed string, capture microtime, print. Only include locales that actually exist on this host (check `locale -a` output). If tr_TR.UTF-8 is not available on the host, SAY SO explicitly and report what locales ARE available rather than fabricating a number.
- Report whether `mb_strtolower` performs Unicode CASE FOLDING or only lowercasing — specifically test: does `mb_strtolower("İ", "UTF-8")` equal `"i̇"` (i + combining dot above)? And is `mb_strtolower` idempotent on `I` (Turkish dotted capital I)? Quote real output. State plainly whether it is equivalent to `Normalizer` + casefold or something else.

## RETURN FORMAT
A compact report. For EVERY factual claim, the exact command you ran and its quoted output. If something failed or was unavailable, say so explicitly — a fabricated number is far worse than an honest "could not measure". Do not speculate beyond what you measured. Do not propose code changes; I make those decisions.
