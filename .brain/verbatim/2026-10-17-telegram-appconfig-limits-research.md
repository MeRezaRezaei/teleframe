TARGETED ROUND-2 RESEARCH. Write ONE file and stop. Keep it tight.

TOOL CONSTRAINT — READ CAREFULLY. On this host:
- `firecrawl scrape "<url>" -o .firecrawl/<name>.md` WORKS. This is your only reliable tool.
- `firecrawl search` returns "No results found" with empty JSON. `firecrawl developer` returns 404. Both are BROKEN. DO NOT WASTE TURNS ON THEM.
So: work from the exact URLs below. If a URL 404s, note it and move on.

THE NEW INFORMATION THAT DRIVES THIS ROUND: our gap analysis proved a defect in our own code —
`src/Teleframe/Notify/CapabilityTable.php` HARDCODES message limits:
  'text_message' => base 4096, unit 'chars'
  'caption'      => base 1024, unit 'chars'
  'media_album'  => 10, 'file_upload_bot' => 50 MiB, 'file_upload_mtproto' => 2 GiB
and `src/Teleframe/Notify/CapabilityCheck.php:32,46` measures with `mb_strlen` (CODEPOINTS) when
the real unit is UTF-16 CODE UNITS. We proved 4096 astral emoji pass our gate as exactly 4096 but are
8192 UTF-16 units = 2x over the real cap, so a send we approve is rejected server-side.

THE HYPOTHESIS TO TEST: Telegram itself publishes these limits, at runtime, in `appConfig` — so a
package that hardcodes them is wrong twice over (wrong unit AND stale numbers). If true, the correct
design is "read limits from appConfig, fall back to a documented default only when appConfig is
unavailable" — not a hardcoded table.

SCRAPE THESE (all known-good Telegram doc URLs):
  https://core.telegram.org/api/config
  https://core.telegram.org/api/entities
  https://core.telegram.org/bots/api
  https://core.telegram.org/bots/features
  https://core.telegram.org/bots/faq
ALSO: grep the captures already on disk — do NOT re-scrape what exists:
  `cd /home/codeh/Documents/projects/teleframe && ls .firecrawl/ | grep -iE "config|entities|faq|features"`
then grep those files for config field names. Existing sibling evidence you should read and NOT
duplicate: `.brain/evidence/2026-10-17-research-limits-bans.md` and
`.brain/evidence/2026-10-17-research-content-media.md`.

THE QUESTION: enumerate EVERY appConfig field that carries a limit relevant to a messaging client —
message length, caption length, media album size, file upload size, message entity count/length,
recent stickers, etc. For each: the exact field name, its type, what it bounds, and the URL.
Then answer: is appConfig reachable at RUNTIME by a client, and when (auth key created? on demand?),
so a library can read it instead of hardcoding?

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-appconfig-limits.md`:
1. A table of every limit-bearing appConfig field: field name | type | what it bounds | default if absent | source.
2. A section **"Which hardcoded limits in our CapabilityTable should become appConfig reads"** — go row by row through our 8 rows and mark each HARDCODE-OK / SHOULD-BE-CONFIG / CONFIG-ALREADY-EXISTS. Cite the field name that makes it configurable.
3. A section on the **UTF-16 unit question specifically**: does appConfig express lengths in UTF-16 code units, characters, or something else? If the docs do not say, say so explicitly — that is a real finding, not a failure.
4. Close with the falsifiable rule a package must follow.

RULES: every claim traces to a URL or a file you read. Mark anything you cannot source as UNSOURCED — never fill a gap from memory. Distinguish what is DOCUMENTED from what is INFERRED. Write ONLY your one file; do not touch `.firecrawl/` or sibling evidence files; do not commit.

Reply with only: how many limit-bearing appConfig fields you found, how many of our 8 rows could read from config, whether the unit is documented, and the 3 best URLs.

I'll start by checking what captures already exist on disk, then scrape only what's missing.

Captures already exist (`core-config.md`, `core-entities.md`, `bot-features.md`, `core-bot-faq.md`). No re-scrape needed. Grepping them now.

The config page publishes the **full appConfig defaults list**. Extracting it.

Key finding forming: `message_length_max` is in **help.Config**, not appConfig. Verifying.

Major finding: docs say **UTF-8**, not UTF-16. Checking help.Config field descriptions and the entities page.

Decisive: docs say **UTF-8 for caps, UTF-16 for entity offsets**. Now checking help.Config descriptions, runtime reachability, and album/upload limits.

All evidence in hand. Writing the deliverable.

One file written, nothing else touched, nothing committed.

**Limit-bearing appConfig fields found:** **45** limit-bearing fields relevant to a messaging client (plus 3 more present but entitlement/strings, not caps). Most important: `caption_length_limit_default/_premium`, `about_length_limit_*`, `story_caption_length_limit_*`, `quote_length_max`, `message_animated_emoji_max`, `upload_max_fileparts_default/_premium`. Telegram publishes the **complete defaults object verbatim** (~440 lines) plus an explicit mandate to fall back to it.

**Of our 8 rows readable from config: 3.** `caption` → appConfig `caption_length_limit_default` (and `help.Config.caption_length_max`). `text_message` → `help.Config.message_length_max` — **no appConfig key exists at all**, so the brief's "read it from appConfig" is wrong for the single most important row. `file_upload_mtproto` → derivable from `upload_max_fileparts_*` × `524288`: 4000×524288 ≈ 2 GiB and 8000×524288 ≈ 4 GiB, reproducing our hardcoded 2 GiB ×2 premium multiplier *exactly*. `media_album`, `file_upload_bot`, `send_rate`, `per_chat_rate` → HARDCODE-OK (Telegram documents them as *not* in appConfig; a Bot API client has no route to appConfig — zero hits across all three bot doc captures). `topic_budget` → UNSOURCED.

**Unit: documented, and it refutes the brief.** Caps are documented **UTF-8** (`"The maximum UTF-8 length of media captions…"`) while entity offsets are documented **UTF-16 code units** (`"…counting the number of UTF-16 code units (**not** code points)"`). The defect is real — `mb_strlen` is wrong under both — but the overshoot is **4×**, not 2× (16384 UTF-8 bytes, not 8192 UTF-16 units). Two units in one send; no single fix covers both.

**3 best URLs:** `core.telegram.org/api/config` (the defaults object + the mandatory-fallback rule + the carve-out listing what appConfig deliberately omits), `core.telegram.org/api/entities` (the UTF-16 rule, verbatim, with the counting algorithm), `core.telegram.org/bots/features` (the 20/50 MB vs Unlimited/2000 MB table — the transport-scoped upload limit).
