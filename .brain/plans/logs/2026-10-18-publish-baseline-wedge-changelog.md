# Changelog — 2026-10-18 — the publish-baseline wedge (goal 46.82)

## What changed in the repository

| SHA | what |
|---|---|
| `298259f7` | `gate:` the publish baseline was searched inside a 50-commit window, and the answer expired |
| `25e62b73` | `verbatim:` goal 46.82 — the mirror is wedged and every CI gate has been dark for three days |

## Files, and who owned each

- `.gitlab-ci.yml` — the resolution block now calls `bin/resolve-publish-baseline.sh`.
  The FATAL, the HEAD fallback and the blob comparison are **unchanged**.
- `bin/resolve-publish-baseline.sh` — **new.** The resolution, out of the YAML where
  nothing could test it. Declared candidate → content verification → search
  fallback → `UNRESOLVED`.
- `bin/verify-publish-baseline.sh` — **new.** The three-case gate.
- `.brain/verbatim-goals.md` — goal 46.82, written then check-marked with evidence.

## Measured, in order

1. mirror red: pipeline 2350 / job 12358, exit 1, 168 paths of "content drift".
2. window red: `repro-baseline.sh 400` → `RESOLVED at candidate #56`, window 50.
3. the answer was already written: `git log -1 --format=%s public/main` names
   `fb114972…` — the same sha the 56-candidate search found.
4. green: resolver returns `source: declared` with no search at all.
5. TAMPER red: declared sha **rejected on content**, search exhausted, exit 1.
6. the job's own block run verbatim: `content drift: 168 → 0`, gate passes.
7. mirror green: pipeline 2351 `publish-public` **success**, `public/main`
   `421482c8..a3b36be2` — a fast-forward.
8. GitHub alive: `security` success 54s, `db-tracks` success 2m56s,
   `fidelity-audit` success 2m32s, `verify-php` running.

## What was NOT done, and why

- **No force push, no direct push to `public`.** The remote's push URL is
  `DISABLED://…` on purpose. The fix went through `origin`, which is the sanctioned
  path.
- **No change to the FATAL.** Making the gate pass by making it weaker is a
  regression, and the TAMPER case exists to prove the gate still bites.
- **The two operator goal texts lost from the archive were not "restored".** The
  review file that holds them truncates at ~95 characters and the source database is
  permission-denied on this host, so the full text is unrecoverable. Carried forward
  as goal 46.83 as a permanent, recorded loss rather than a task.
