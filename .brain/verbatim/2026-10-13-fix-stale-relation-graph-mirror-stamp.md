FIX lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

Your exclusive files: `bin/generate-relation-graph.php`, `tests/Schema/RelationGraphIsCurrentTest.php`, and the generated `docs/schema/mirror-relation-graph.md`. Touch NOTHING else.

CI failure, verbatim:
```
2) MeRezaRezaei\Teleframe\Tests\Schema\RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run
STALE: docs/schema/mirror-relation-graph.md does not match the executed schema.
Run: php bin/generate-relation-graph.php
Failed asserting that 1 is identical to 0.
```

ROOT CAUSE — confirm this hypothesis before fixing, because the obvious reading is wrong:
The document's second line is `<!-- measured at commit 7a06e62b -->`. `bin/generate-relation-graph.php` (~lines 587-608) derives that stamp from `git log --format=%h -1 -- src/Laravel/Migrations/`. **7a06e62b is a PRIVATE-repository commit SHA.** On the public mirror — which is the tree CI actually runs — `git log` over that path returns the last *publish* commit instead, so a fresh run stamps a different SHA, and the byte comparison fails forever.

Verify both halves:
- `head -2 docs/schema/mirror-relation-graph.md`
- `timeout -k 5 20 git log --format=%h -1 -- src/Laravel/Migrations/` (private repo)
- and reason about what the mirror produces: `timeout -k 5 60 gh api "repos/MeRezaRezaei/teleframe/commits?path=src/Laravel/Migrations&per_page=1" --jq '.[0].sha[0:8]'`

THE UNDERLYING CLASS, stated so you fix the class and not the instance: **a test that asserts on a private-repository artifact cannot pass on the public mirror.** This is the same shape as `tests/Credentials/RepositoryGuardTest.php`, which asserts on `.credential-guard-baseline` — a file the manifest forbids publishing — and was fixed by branching on the artifact's existence and asserting the honest invariant per branch. **Read that file and its git history first; it is the precedent.** A grep for one more instance is part of the job.

FIX — decide the shape yourself, justify it in one line, implement it. Recommendation:
- **Make the stamp a function of CONTENT, not of history.** A digest over the executed migration set (paths + blob SHAs, or the same migration-file list the generator already builds) is reproducible on BOTH trees, because it depends on the schema rather than on a commit that exists in only one of them. It is also a *better* provenance statement: "measured against exactly this migration set" rather than "measured at some commit that may or may not still be the one that produced it."
- Alternatives you may consider and must justify against that one: excluding the stamp line from the byte comparison; or branching the gate the way `RepositoryGuardTest` does.

REQUIREMENTS:
1. Whatever you choose, the gate must be able to be green on the mirror AND still detect real drift. **Prove both directions** — that is the whole point, and a fix that only makes it green is worse than the bug.
2. **To prove the mirror case you need a clone of the public tree.** `timeout -k 5 300 git clone --depth=50 --single-branch --branch main https://github.com/MeRezaRezaei/teleframe.git /tmp/opencode/mirror-clone` then run the generator and the gate inside that clone (it has `tests/`, `src/`, `schema/` published). Report what it does there. This is the decisive evidence and you must include it.
3. Then regenerate the document in THIS repo from a clean tree and confirm the gate is green here too. Check `git status --short` first — the tree must be clean apart from what you are about to regenerate.
4. One test class per file: edit in place, do not create a file.

VERIFY, quoting real output:
- the mirror clone run (green there?)
- this repo: `php bin/generate-relation-graph.php` then `timeout -k 5 600 vendor/bin/phpunit --colors=never --no-coverage tests/Schema/RelationGraphIsCurrentTest.php 2>&1 | tail -12`
- negative proof: perturb something real (e.g. touch a migration's whitespace, or temporarily rename a migration file), regenerate, and show the gate goes RED naming the change — then restore and show green again. Quote both. **A gate never observed failing is not a gate.**
- `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress bin/generate-relation-graph.php tests/Schema/RelationGraphIsCurrentTest.php`

HARD RULES: Never hand-edit the generated document — regenerate it. Do NOT touch `src/**`, `tests/Schema/FidelityAuditIsCurrentTest.php`, `.gitlab-ci.yml`, `composer.json`. Every command needs `timeout -k 5 <secs>`. Do NOT commit and do NOT push.

Return: your hypothesis confirmation (both halves), the option you chose and why (1 line), the mirror-clone result, the negative test, and per-command exit code + last 3 lines.

I'll start by confirming the hypothesis.

Hypothesis confirmed both halves. Now the precedent.

Now the pre-fix mirror reproduction:

Exactly two lines differ — both the SHA. Now the fix.

Now pin the property in the test so the class cannot return:

Now the negative proof. First, real schema drift:
