# VERBATIM COVERAGE — 2026-10-17 re-read after context compaction

Per `brain-verbatim` Rule 2, the goal must be re-derived from the archive after compaction. This
records **what was read and what was not**, because a stated partial read is honest and a silent
truncation is the failure.

## The archive, measured before reading

```
wc -l .brain/verbatim/*.md   →  94,374 lines
du -sb .brain/verbatim        →  10,334,816 bytes
```

**94,374 lines / 10.3 MB does not fit a context window.** The partial-read fallback in Rule 2 applies:
read the index plus the named blocks, and record the remainder as skipped. The operator independently
reported reading 64,555 lines and not all of them.

## READ, this session, in full or as named

| location | lines | what it established |
|---|---|---|
| `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:1-77` | 1-77 (whole file) | The six capabilities, in the operator's order, verbatim: V1.1 notification/logger core, V1.2 telegram-as-backup, V1.3 Laravel DB auto-dump + hash backup, V1.4 mtproto-all **"both for user and bot"**, V1.5 Passport login, V1.6 bot/user app framework **"just give me a facade in codes to call for what i want from it"** |
| `.brain/verbatim/2026-09-25-notes.md:7794` | 7790-7800 | The integration driver: *"we need to make package ready as I explained in the verbatims and since i need it to get integrated into other project i need you to organize task to reach that state"* |
| `.brain/verbatim-goals.md:1332+` | 1332-1380 | The tracked score table, its scoring method, and per-capability blockers |

## SKIPPED, and stated as skipped

The remaining ~94,000 lines, including `2026-10-01-nf5-integrity-first-and-v1-v2-boundary.md` and the
other 60+ dated notes. **Not read this session.** They are not summarised or assumed anywhere in this
cycle's conclusions.

## What the re-read changed about the work

Two things, both of which the derived artefacts had drifted from:

1. **The definition of done is reachability, not internal scoring.** `verbatim-goals.md` records that
   readiness judged from inside this repo is *"currently UNANSWERABLE"* — because the ask is that the
   package **installs and boots in a real host app**. Every score this cycle (86/78/78/82/84/81) is an
   internal measurement and cannot answer the operator's question on its own.

2. **V1.4 is a reachability hole.** The operator's V1.4 is explicitly **"both for user and bot"**.
   `bin/prove-host-install.php` proves `user()` and `bot()` *throw when unconfigured* — a refusal
   check — but has **no section proving the mtproto surface is reachable**. Every other capability has
   one: Notify (V1.1), TStore (V1.2), StoreBackup (V1.3), Passport (V1.5), TelegramApp (V1.6).

## A ledger discrepancy worth recording

`verbatim-goals.md` carries scores **V1.1 96 · V1.2 88 · V1.3 90 · V1.4 89 · V1.5 82 · V1.6 88**.
This cycle's independent audits measured **86 · 78 · 78 · 82 · 84 · 81**.

The gap is not only drift: the archive's own history shows three of those six scores going **down** on
re-score, each time because *"the recorded blocker was the wrong one"* — V1.3 was marked down for
replacing a loud refusal with a **silent green** for a workflow nothing implemented; V1.4 and V1.6 the
same. So the tracked table is not a floor that only rises; it is a record of re-measurement that has
already punished recorded claims. Any score in it should be read as *last measured*, never as
*established*.