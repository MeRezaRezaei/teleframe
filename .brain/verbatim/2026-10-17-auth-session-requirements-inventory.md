SYNTHESIS TASK — the raw research is ALREADY captured on disk. Your job is ONLY to read it and write one requirements inventory. DO NOT SCRAPE ANYTHING. Write the file and stop.

WHY THIS LANE IS BEING REDONE: an earlier agent did this exact research, captured 37 files, then died before writing anything up. A second agent was dispatched to write it up and also died. The captures survived; the inventory never got written. Do not re-scrape — the material is all there.

TOOL: you need none. This is a read-and-write task over existing files.

THE MATERIAL — 37 captures, 1.7 MB, in `/home/codeh/Documents/projects/teleframe/.firecrawl/authsess/`:
  api-datacenter.md, api-methods.md, api-updates.md, api-updates2.md, api-srp.md, api-srp2.md,
  api-users.md, api-config.md, api-connected-business-bots.md, auth_password.md, and ~27 more
Also `/home/codeh/Documents/projects/teleframe/.firecrawl/s01-dc-migration.json`
Run `ls -la /home/codeh/Documents/projects/teleframe/.firecrawl/authsess/` for the full list.
NOTE: some captures are 404 boilerplate stubs (~1.2 KB of nav chrome). Check file size and content; EXCLUDE the stubs and say how many you excluded.

READ FIRST so you do not duplicate sibling work — all in `/home/codeh/Documents/projects/teleframe/.brain/evidence/`:
  2026-10-17-research-delivery.md               (delivery/ordering — covers update_id, pts/qts/seq)
  2026-10-17-research-limits-bans.md
  2026-10-17-research-content-media.md
  2026-10-17-research-framework-lessons.md  and  -round2.md
  2026-10-17-research-gap-repair.md             (the getDifference protocol)
DO NOT re-cover any of those. Your domain is AUTHENTICATION, SESSIONS and MULTI-DC movement.

DOMAIN:
- MTProto auth keys, DCs, and what "migrate to DC N" actually means; the DcMigrationException class of problem (FILE_MIGRATE_X / USER_MIGRATE_X).
- Session strings / session files: how derived, what invalidates one, why they are bearer credentials, the leak risk.
- User vs bot vs business accounts: which MTProto features a bot structurally CANNOT reach; what breaks when code assumes a bot can do a user action.
- 2FA / password (SRP); account-recovery and "session revoked from another device".
- Bot tokens: revocation, numeric id vs @username, and the rule that a bot cannot message a user who never started it.
- Privacy mode / privacy scope in groups: a bot does not receive messages it was not sent — and what a consuming app must do about messages it never sees.
- Multi-account, and the credential-singleton constraint: two independent frameworks document that using one session from two IPs or two processes is a REVOCATION, not a degraded mode (mtcute.dev/guide/topics/storage; docs.pyrogram.org/faq/sqlite3-operationalerror-…).

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-auth-session.md`, a REQUIREMENTS INVENTORY. Each requirement: what it is, WHY it exists (the concrete failure it prevents), what correct behaviour is, and a source (capture filename + the URL it came from).

MUST INCLUDE:
1. A section **"Bot API reaches X that MTProto does not / and MTProto reaches X that the Bot API does not"** — a package claiming to cover the Telegram side of ANY app must state which surface it speaks.
2. The credential-singleton constraint stated as a falsifiable requirement, with both corroborating sources.
3. **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only.
4. An explicit list of what you could NOT verify from the captures.

RULES: every claim traces to a capture you actually read, or to a URL. Mark anything unsourced as UNSOURCED rather than asserting it. Prefer Telegram's own docs for guarantees; label community/blog claims as such. Do NOT modify any file other than your one deliverable. Do not commit.

Reply with only: how many of the 37 captures you read, how many were 404 stubs, the number of requirements produced, the single most commonly-missed auth/session guarantee, and the 3 best source URLs.

I'll start by inventorying the captures and reading the sibling evidence files to avoid duplication.

Now let me read the sibling evidence files' structure to avoid duplication.

All 37 files inspected. Writing the inventory.

Written to `.brain/evidence/2026-10-17-research-auth-session.md` (114 KB). Nothing else touched, nothing committed — the only untracked file is the deliverable; the `M src/…` entries predate this session.

**Reported figures:**

- **Captures read: 26 of 37** (37 files = 35 `.md` + 2 `.json` search envelopes; I also read `s01-dc-migration.json`).
- **404 stubs excluded: 9** — `api-methods.md`, `api-srp2.md`, `api-users.md`, `auth_password.md`, `bots-pprivacy.md`, `bots-privacy-legacy.md`, `core-api-2fa.md`, `mtproto-pfs.md` (eight Telegram nav+footer shells, each with an identical 1105-char footer-only body) and `pyrogram-sessions.md` (19 bytes, `404 page not found`). Two of those are real losses: **PFS and `/api/methods` have no primary capture** — §13.1 says so.
- **Requirements produced: 57** (R-01…R-57, contiguous; R-12 is the blockquoted credential-singleton box), plus **47 falsifiable guarantees** in §11.
- **Most commonly-missed auth/session guarantee:** that **a bot's presence in a group is not membership of its message stream** — privacy mode is a *server-side filter applied before delivery*, on by default, and turning it off requires *re-adding the bot*. So "no update arrived" is never evidence that a message does not exist, and with two privacy-enabled bots in one group (each message reaches only one, replies win) absence is ambiguous by construction. Every package in the domain reports this as a broken bot.

**3 best source URLs:**
1. `https://core.telegram.org/api/datacenter#parallel-sessions` — the singleton, `tmp_sessions`, PFS coupling, media exemption, authorization transfer, `USER_MIGRATE_X`. Carries six of the fifty-seven requirements on one page.
2. `https://core.telegram.org/api/errors#406-not-acceptable` — the `AUTH_KEY_DUPLICATED` definition including "same or different IP addresses" and the *session ≠ MTProto session* distinction; `#303-see-other` alongside it.
3. `https://core.telegram.org/api/auth` — authorization-by-omission, the five distinct 401s, `otherwise_relogin_days`, the `updateNewAuthorization` confirmation protocol, `future_auth_token`, the `SentCodeType` union, `invalidateSignInCodes`, and the frozen-account pair.

Two things worth flagging rather than burying: **the Bot API's single-consumer constraint is nowhere in the 762 KB `botsapi.md`** — I grepped for `409`, "simultaneous", "terminated by other getUpdates"; the only `409` hits are the substring `1-4096 characters`. It is real, but it is community knowledge, not a Telegram guarantee, and §13.2 marks it `[C]`. And **R-57's lease mechanism is entirely `[U]`** — the constraint is documented three times over by Telegram, the remedy is my design conclusion.
