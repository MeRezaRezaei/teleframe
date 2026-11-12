READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Use `/tmp` for any probe script. Every command must carry a timeout: `timeout -k 5 20 <cmd>` (duration right after the flags).

CHILD LEVEL: L3. Do EXACTLY the narrow thing asked. Do NOT re-plan, widen scope, fix anything, or spawn subagents.

GOAL: measure FLAG-COLUMN COVERAGE of the mirror. Telegram TL constructors are flag-gated: `message#... flags:# ... media_unread:flags.5?true`. A mirror column that omits a flag-gated field loses that Telegram fact PERMANENTLY and invisibly.

Sources of truth:
- TL scheme text: `src/Schema/schema/sources/api_full.tl` (do NOT modify). Parse it with a python script in /tmp.
- The mirror catalog: `src/Schema/schema/mirror-catalog.json` — the `base`, `bools`, `children` arrays per table.
- The shipped DDL: `src/Laravel/Migrations/*.php` (read only).

TASK:
1. Write a /tmp python parser for `api_full.tl`. Extract, for the constructors `message`, `messageService`, `user`, `chat`, `channel`, `peerUser`, `dialog`, `chatFull`, `userFull`, `channelFull`: every parameter, and mark which are flag-gated (`flags.N?true`, `flags2.N?Vector<...>`, `flags3.N?int`) with its gate.
2. For each of the four main ones (`message`, `user`, `chat`, `channel`), produce a DIFF: every TL parameter vs the mirror columns for the corresponding table (`tf_messages` (+ its children `tf_messages_*`), `tf_users` (+ `tf_users_*`), `tf_chats` (+ children), `tf_channels` (+ children)). Note: some TL fields are legitimately modelled as a 1:N child table rather than a column — count those as COVERED, but say so explicitly.
3. Report the OMISSIONS: TL params with NO column anywhere in that table's family. For each, quote the `api_full.tl:line` and say exactly which Telegram fact is lost (e.g. "`Message.legacy_flags`" or "`User.bot_api_username`" or "`Channel.join_request`").
4. Count them: how many flag-gated fields per ctor are covered vs omitted.
5. Cross-check the LIVE DB read-only to show the loss is real: MySQL 127.0.0.1, db `teleframe`, user `teleframe`, password in `/home/me/Documents/projects/teleframe-app/.env` (read it, NEVER print). READ-ONLY only (`SHOW COLUMNS`, `SELECT`). E.g. show `tf_messages` columns and note which omission means a value Telegram sent has nowhere to live.
6. Sanity-check the catalog's `bools` arrays: does a `bools` entry that is NOT actually a flag-gated param in the TL text exist (a fabricated boolean)? Report any.

DELIVER (deliver incrementally as you prove each — don't batch):
- A compact diff table per ctor: covered / modelled-as-child / OMITTED.
- The ranked list of omitted flag fields by Telegram importance.
- MEASURED counts + the blast radius of each omission.
Mark every claim MEASURED (file:line or query) or INFERRED. A clean negative is a real result — do not pad.

I'll start by probing the sources of truth before writing the parser.

Sources confirmed. Writing the TL parser now.

**Increment 1 delivered — parser MEASURED.** `/tmp/tlparse.py` → `/tmp/tl_ctors.json`:

| ctor | tl line | params | flag-gated | bool | vector | value |
|---|---|---|---|---|---|---|
| message | `api_full.tl:121` | 51 | 45 | 15 | 2 | 28 |
| messageService | `:122` | 17 | 12 | 7 | 0 | 5 |
| user | `:89` | 52 | 49 | 30 | 2 | 17 |
| chat | `:102` | 16 | 9 | 6 | 0 | 3 |
| channel | `:104` | 51 | 45 | 28 | 2 | 15 |
| peerUser | `:73` | 1 | 0 | 0 | 0 | 0 |
| dialog | `:212` | 17 | 7 | 3 | 0 | 4 |
| chatFull | `:107` | 21 | 16 | 3 | 2 | 11 |
| userFull | `:263` | 60 | 54 | 20 | 0 | 34 |
| channelFull | `:108` | 69 | 58 | 21 | 2 | 35 |

Now the catalog + DDL side.

`tf_channels` is **ABSENT from the catalog** (`tf_chats.ctors` includes `channel`). Let me check the shipped DDL, which is the real authority.

Now the DDL extractor (migrations = shipped truth) + DB cross-check.

The 20k-char window bleeds into the next table. Fixing with brace matching.

Now the diff engine.
