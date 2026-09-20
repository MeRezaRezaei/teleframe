#!/usr/bin/env python3
"""
build-verbatim-teleframe.py — reproducible teleframe verbatim extractor.

Re-generates docs/verbatim/YYYY-MM-DD-<slug>.md + docs/verbatim.md from the
opencode chat store, per the ruling in docs/verbatim-coverage.md:
  - verbatim = role=user text parts of main-agent sessions (build/goal/codeg)
    for this repo, across the 4 teleframe dirs PLUS the recorded
    teleframe-origin sessions (projects/tele / /home/me);
  - byte-for-byte from the DB (CRLF preserved, never normalized);
  - dedupe same (timestamp, text); grouped by UTC day; globally chronological
    (session groups ordered by first entry, entries within a session by time);
  - EXCLUDED: subagent dispatch prompts (agent general/explore/goal-verify),
    synthetic control-plane text (synthetic=1), <pty_exited> process-exit
    blocks, and the 2 known agent-authored dispatch-prompt fingerprints.

Run:  python3 bin/build-verbatim-teleframe.py            # -> docs/verbatim
Regen check (no tree churn):
  VERBATIM_OUT=/tmp/verbatim-regen python3 bin/build-verbatim-teleframe.py
  diff -r docs/verbatim /tmp/verbatim-regen && diff docs/verbatim.md \
       <(VERBATIM_OUT=/tmp/verbatim-regen python3 bin/build-verbatim-teleframe.py 2>/dev/null; cat /tmp/verbatim-regen/../verbatim.md)

The coverage ledger (docs/verbatim-coverage.md) is curated — not regenerated.
"""

import json, collections, os, sqlite3, sys
from datetime import datetime, timezone

DB = os.environ.get("VERBATIM_DB", "/home/me/.local/share/opencode/opencode.db")
ROOT = os.environ.get("VERBATIM_ROOT", "/home/me/Documents/projects/teleframe")
VDIR = os.environ.get("VERBATIM_OUT", f"{ROOT}/docs/verbatim")

# The 4 committed teleframe dirs + the teleframe-origin sessions recorded in
# the coverage ledger §1 (origin sessions live under projects/tele and /home/me;
# those dirs are NOT included wholesale — only these explicit session ids).
DIRS = (
    "/home/me/Documents/projects/teleframe",
    "/home/me/Documents/projects/teleframe-psr3",
    "/home/me/Documents/projects/teleframe-automation-6-run-47",
    "/home/me/Documents/projects/teleframe-automation-7-run-48",
)
ORIGIN_SESSIONS = (
    "ses_f9ab17d2dffeE25uU23KgOsezU",  # 2026-09-03 teleframe origin (/home/me)
    "ses_f948ee367ffey08taryQQ1z2r9",  # 2026-09-04..09-09 long-running (projects/tele)
    "ses_f7a16fc6cffeg8j8XYpSxbkYv7",  # 2026-09-09 app-core design (projects/tele)
    "ses_f79ac6da8ffezUnmLsR9DjrpBV",  # 2026-09-09 fork #2 (projects/tele)
)
MAIN_AGENTS = (
    "build",
    "goal",
    "codeg",
)  # general/explore/goal-verify = subagent dispatch

# Exclusions applied post-extraction (ruling §5): machine/agent text that the
# extraction filters cannot see (role=user + not synthetic), removed 2026-09-20.
PTY_BLOCK = "<pty_exited>"
DISPATCH_FINGERPRINTS = (
    "You are an autonomous engineering agent",
    "You are the opencode agent running the opencode-zen/big-pickle",
)

con = sqlite3.connect(f"file:{DB}?mode=ro", uri=True)
dir_placeholders = ",".join("?" * len(DIRS))
agent_placeholders = ",".join("?" * len(MAIN_AGENTS))
rows = []
for sid, agent, title, mt, data in con.execute(
    f"""
    SELECT s.id, s.agent, s.title, p.time_created, p.data
    FROM part p
    JOIN message m ON m.id = p.message_id
    JOIN session s ON s.id = m.session_id
    WHERE ( s.directory IN ({dir_placeholders})
            OR s.id IN ({",".join("?" * len(ORIGIN_SESSIONS))}) )
      AND json_extract(p.data,'$.type') = 'text'
      AND json_extract(m.data,'$.role') = 'user'
      AND COALESCE(json_extract(p.data,'$.synthetic'),0) != 1
      AND s.agent IN ({agent_placeholders})
    ORDER BY p.time_created
    """,
    (*DIRS, *ORIGIN_SESSIONS, *MAIN_AGENTS),
):
    txt = ""
    try:
        txt = json.loads(data).get("text", "")
    except Exception:
        continue
    if not txt or not txt.strip():
        continue
    if PTY_BLOCK in txt or txt.startswith(DISPATCH_FINGERPRINTS):
        continue
    rows.append(dict(sid=sid, agent=agent, title=title, mt=int(mt), txt=txt))
con.close()

sess_rows = collections.defaultdict(list)
for r in rows:
    sess_rows[r["sid"]].append(r)

session_meta = {}
for r in rows:
    if r["sid"] not in session_meta:
        session_meta[r["sid"]] = dict(
            agent=r["agent"],
            title=r["title"],
            created=datetime.fromtimestamp(r["mt"] / 1000, timezone.utc),
        )


# fork detection: identical full text-set -> same canonical (dedup join)
def sig(sid):
    return tuple(sorted(r["txt"] for r in sess_rows[sid]))


seen = {}
forks = collections.defaultdict(list)
canonical = set()
for sid in sorted(sess_rows, key=lambda s: session_meta[s]["created"]):
    s = sig(sid)
    if s in seen:
        forks[seen[s]].append(sid)
    else:
        seen[s] = sid
        canonical.add(sid)

keep = []
for sid in canonical:
    group = list(sess_rows[sid])
    for fid in forks[sid]:
        group += sess_rows[fid]
    seen_pairs = set()
    for r in sorted(group, key=lambda r: r["mt"]):
        k = (r["mt"], r["txt"])
        if k in seen_pairs:
            continue
        seen_pairs.add(k)
        keep.append(
            dict(
                sid=sid,
                agent=session_meta[sid]["agent"],
                title=session_meta[sid]["title"],
                mt=r["mt"],
                txt=r["txt"],
            )
        )

by_date = collections.OrderedDict()
for r in keep:
    d = datetime.fromtimestamp(r["mt"] / 1000, timezone.utc).strftime("%Y-%m-%d")
    by_date.setdefault(d, []).append(r)

desc = {
    "2026-09-03": "teleframe-origin",
    "2026-09-04": "package-decomposition",
    "2026-09-05": "engine-extraction",
    "2026-09-06": "teleframe-naming-and-merge",
    "2026-09-07": "teleclient-merge",
    "2026-09-08": "consolidation",
    "2026-09-09": "app-core-design",
    "2026-09-12": "telegram-relational-migrations-and-package-structure",
    "2026-09-13": "framework-vision-and-skill-seeding",
    "2026-09-14": "nf5-schema-remediation-and-progress-rally",
    "2026-09-15": "mysql-truth-false-positive-fix-and-domain-curation",
    "2026-09-16": "parallel-subagent-speedup-and-deep-wire-psr3",
    "2026-09-17": "update-state-backfill-full-history",
    "2026-09-18": "gap-sweep-queries-depth-and-proxy-tunneling",
    "2026-09-19": "os-stop-resume",
    "2026-09-20": "verbatim-history-rebuild-and-control-layer",
}

os.makedirs(VDIR, exist_ok=True)
day_files = []
for d, rs in sorted(by_date.items()):
    slug = desc.get(d, "notes")
    fn = f"{VDIR}/{d}-{slug}.md"
    # session groups ordered by first entry time (globally chronological);
    # entries within a session by time — matches the committed layout.
    sess_order = sorted(
        set(r["sid"] for r in rs),
        key=lambda s: min(r["mt"] for r in rs if r["sid"] == s),
    )
    L = []
    L.append(f"# Verbatim — {d} ({slug.replace('-', ' ')})")
    L.append("")
    L.append(
        "> Source: user (role=user) text parts from main-agent sessions (build/goal/codeg) in opencode for this repo "
        "(directories: teleframe, teleframe-psr3, teleframe-automation-6-run-47, teleframe-automation-7-run-48, "
        "plus the teleframe-origin sessions under projects/tele and /home/me). Extracted 2026-09-20 from "
        "`~/.local/share/opencode/opencode.db` (read-only). Stored byte-for-byte; nothing paraphrased or trimmed. "
        "Spelling left as the user wrote it."
    )
    L.append("")
    L.append(
        f"**Sessions in this day:** {len(sess_order)} · **verbatim entries:** {len(rs)}"
    )
    L.append("")
    for sid in sess_order:
        meta = session_meta[sid]
        L.append(f"## Session: {meta['title']}")
        L.append(f"- opencode session id: `{sid}`")
        L.append(
            f"- agent: `{meta['agent']}` · created: {meta['created'].strftime('%Y-%m-%d %H:%M:%S')} UTC"
        )
        if sid in forks and forks[sid]:
            fl = ", ".join(f"`{x}`" for x in forks[sid])
            L.append(
                f"- NOTE: {len(forks[sid])} fork copy(ies) with identical content skipped — see coverage ledger ({fl})"
            )
        L.append("")
        for r in sorted([x for x in rs if x["sid"] == sid], key=lambda r: r["mt"]):
            t = datetime.fromtimestamp(r["mt"] / 1000, timezone.utc).strftime(
                "%H:%M:%S UTC"
            )
            L.append(f"`{t}`")
            L.append("> " + r["txt"].replace("\n", "\n> "))
            L.append("")
    with open(fn, "w") as f:
        f.write("\n".join(L))
    day_files.append((d, fn))
    print("day:", d, os.path.basename(fn), len(rs), "entries")

# docs/verbatim.md — rolling index + latest day full copy (matches the committed prose)
latest_d = max(by_date)
latest_slug = desc.get(latest_d, "notes")
with open(f"{VDIR}/{latest_d}-{latest_slug}.md") as f:
    latest_body = f.read()
H = []
H.append("# Project Verbatim (rolling history) — teleframe")
H.append("")
H.append(
    "> The user's raw words are the fixed point of the work. Full history lives in "
    "`docs/verbatim/YYYY-MM-DD-<slug>.md`. The latest day is copied in full below. "
    "See `docs/verbatim-coverage.md` for the source inventory and coverage ledger."
)
H.append("")
H.append(
    "> Repo-side verbatim (pre-dates the chat extraction era): `docs/verbatims/teleframe-vision.md` — the "
    "framework vision (Laravel patterns copied into a Telegram framework), committed 2026-09-13 as "
    "`6be43eb5`. It is the earliest raw vision; the chat extraction below spans 2026-09-03 → 2026-09-20 "
    "(extended 2026-09-20 to the teleframe-origin sessions; see the coverage ledger)."
)
H.append("")
H.append("## History index")
H.append("")
H.append("| Date | File | Verbatim entries |")
H.append("|---|---|---|")
for d, fn in sorted(day_files):
    H.append(f"| {d} | `docs/verbatim/{os.path.basename(fn)}` | {len(by_date[d])} |")
H.append("")
H.append(f"## Latest verbatim — {latest_d} (full copy)")
H.append("")
index_md = "\n".join(H) + "\n" + latest_body
verbatim_md_path = os.environ.get("VERBATIM_MD_OUT", f"{ROOT}/docs/verbatim.md")
with open(verbatim_md_path, "w") as f:
    f.write(index_md)

print(
    "total canonical entries:",
    len(keep),
    "| groups:",
    len(canonical),
    "| days:",
    len(by_date),
)
