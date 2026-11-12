Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/TlSchemeKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/Generator/Model/TlScheme.php (8 escaped mutants).

INPUT DOSSIER: /tmp/mutation-worktree/schema-core/Generator/Model/TlScheme.php.md. Also read the real source and grep -rl 'TlScheme' tests/ for existing coverage so you do not duplicate it.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- No inline code comments. A file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Fast: no network, no DB, no sleeps.

VERIFY (mandatory, paste verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/TlSchemeKillsTest.php 2>/tmp/lane-tlscheme.err; echo "rc=$?"; stat -c%s /tmp/lane-tlscheme.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/tlscheme-inf/infection.json5, logs under /tmp/tlscheme-inf/, "phpUnit": {"configDir": "/tmp/tlscheme-inf"}, phpunit.xml there listing only /home/codeh/Documents/projects/teleframe/tests/Schema/TlSchemeKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/tlscheme-inf/infection.json5 --threads=2 --filter=Model/TlScheme.php
Read summary.json. If >900s, abandon and report phpunit only.

REPORT BACK:
1) file created + test/assertion count
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + reason
5) `git status --porcelain` shows ONLY your one new test file from your work

analysis<|message|>Let me look at parser.
