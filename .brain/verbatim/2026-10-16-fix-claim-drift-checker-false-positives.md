In /home/codeh/Documents/projects/teleframe, fix the FALSE POSITIVES in bin/check-claim-drift.php. This is more important than any feature: a doc-drift gate that cries wolf trains the operator to switch it off, which is strictly worse than not having it. I ran it and judged the output myself.

RUN IT: `timeout -k 5 180 php bin/check-claim-drift.php --path=docs` currently reports "16 claim(s) flagged, 90 suppressed". I checked the first six and at least these are WRONG — the claim is true and the tree agrees, the checker just matched the wrong thing:

1. `docs/decisions.md:272` — claim: "`tf_updates` has **no surrogate primary key** … there is no `id()` column". The checker reported `method:id — method id() is implemented at src/Core/Methods/Generated/Users.php:42`. FALSE: that `id()` is an unrelated method; the claim is about COLUMNS ON A TABLE.
2. `docs/schema/decomposition-footprint.md:40` — claim: "There is no reachable MySQL or Postgres server in this environment: `command -v mysql mysqld psql` returned exit code 127". The checker reported `path:tests/MySql/MySqlTestCase.php — the file exists`. FALSE: a test FILE existing says nothing about a reachable SERVER.
3. `docs/schema/fidelity-audit.md:114-116` — claim: "`acked`/`acked_at` … are absent from every TL source". The checker reported `path:src/Schema/schema/sources/mtproto.tl — the file exists`. FALSE: the claim is that a FIELD is absent from those files; the checker's subject was the FILES.

ROOT CAUSE: the checker resolves "there is no X" / "X is absent from Y" by asking whether X or Y exists ANYWHERE, instead of resolving the claim's SUBJECT inside the scope its own sentence names. Global existence is the wrong question.

REQUIRED FIX — make the check scope-aware, and prefer silence over a wrong flag:
- For the "absent from <path>" family: the subject is the thing said to be absent and the scope is the named path. Verify the SUBJECT is absent from THAT path. If you cannot extract the subject confidently, suppress with a counted reason — never flag a guess.
- For "there is no X" where X is a bare identifier with no resolvable scope (e.g. a column on a named table, or a command on PATH), you must NOT check global existence of X. Either resolve the scope properly or suppress.
- Keep the "silence is auditable" property: every suppression must still be counted and listed by reason.

ALSO FIX, separately: line ~75 references an undefined constant `EXIT_UNMEASABLE`, reported by the language server. Define it with a sane exit-code value consistent with the file's other exit codes (read them first) or remove the reference.

PROOF, pasted, and this is the acceptance bar: after your fix, re-run `timeout -k 5 180 php bin/check-claim-drift.php --path=docs` and show that the three claims above are NO LONGER flagged while the suppressed counters explain each. Then show it STILL catches a real one: make a temporary copy of a docs file containing a claim you know is false (for example a file that names a class which genuinely does not exist), run the checker against that copy with `--path=`, and paste it being flagged. Finally paste the RED case: a claim that is true must stay silent. All three directions, pasted. If after your fix the tool still cannot tell a true claim from a false one, SAY SO and recommend whether it should ship at all — that is an acceptable answer and better than shipping noise.

Own ONLY bin/check-claim-drift.php. Do not commit.

Write .brain/evidence/2026-10-15-claim-drift-false-positives.md and reply with only: the new flagged count, whether the three named claims are still flagged (yes/no each), and one line on whether the tool discriminates true from false claims.

I'll start by reading the checker and understanding its current logic.

Now let me verify the root causes and judge each of the 16 findings.

Root causes confirmed. Let me record the plan, then implement.

Now the implementation. First the header contract and the new noun-kind tables:
