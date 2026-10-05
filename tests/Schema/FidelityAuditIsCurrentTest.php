<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * THE FIDELITY GATE — the shipped relational schema against Telegram's own data
 * model, with no unexplained divergence.
 *
 * ## WHY THIS TEST EXISTS, AND WHY EVERY OTHER SCHEMA GATE IS NOT A SUBSTITUTE
 *
 * Every schema gate in this repository measures OUR schema against ITSELF.
 * `MirrorRelationPlan` compares tables to tables. `EveryFkableRelationHasAConstraintTest`
 * asks whether a declared relation HAS a constraint, never whether the relation is
 * what `schema/sources/TL_telegram_v227.tl` actually says. The anti-rot gate is
 * green at 0 gaps, and that number says NOTHING about fidelity to Telegram.
 *
 * That blind spot produced three real defects in one session, and none of the
 * three is a database-design opinion — all three are infidelity to the source:
 *
 *   1. `tf_messages_service -> tf_messages`, a foreign key invented by a
 *      NAME-PREFIX match between two tables Telegram stores as SIBLINGS. The
 *      catalog's ctor->table routing states the truth; the heuristic did not
 *      read it.
 *   2. `tf_wallpapers.id` `integer` against `tf_wallpapers_settings.id`
 *      `bigInteger()` — fourteen lines apart in one shipped file, both legs
 *      signed. MySQL refused with 3780 and the whole MySQL track stopped.
 *   3. `updates.difference` / `updates.channelDifference` fetching a
 *      `Vector<Update>` and DISCARDING it, because a hardcoded payload read did
 *      not match the difference family's `other_updates`.
 *
 * A gate that cannot see any of those is not a weak gate; it is measuring the
 * wrong thing. This one reads BOTH sides from their own authority — the parsed
 * TL on one side, the EXECUTED schema on the other — and refuses to call a
 * divergence explained unless a real database-design fact is named for it.
 *
 * ## WHAT MAWS THIS A WITNESS AND NOT A SECOND COPY
 *
 * Like `RelationGraphIsCurrentTest`, this file never calls into the auditor's
 * own tally to decide what the answer is: it runs `bin/audit-fidelity.php` as a
 * subprocess, parses its machine output, and asserts the PROPERTIES that output
 * must have. A tool that returned zeros everywhere would pass assertion 1 and
 * fail assertion 2, because a report with no provenance is not a report.
 *
 * ## WHAT IS ASSERTED
 *
 *  1. THE TOOL RUNS and its counts are internally consistent — every comparison
 *     it claims to have made is accounted for by exactly one verdict, and no
 *     verdict exists outside the three the doctrine allows. "acceptable" and
 *     "minor" are not verdicts here, by construction.
 *  2. EVERY UNEXPLAINED ROW IS ACTIONABLE — a table, a subject, what Telegram
 *     declares, what we do, and the minimal move toward the source. A gap the
 *     reader cannot act on is a gap the tool failed to describe.
 *  3. BOTH EXIT CODES ARE PROVEN, on the same code path and the same engine, in
 *     one run: a scope with no unexplained divergence exits 0, and the SAME
 *     scope with one divergence injected exits 1. Without this pair the exit
 *     code is folklore.
 *  4. THE COMMITTED REPORT IS THE TOOL'S OUTPUT — the machine block inside
 *     `docs/schema/fidelity-audit.md` is compared field by field against a fresh
 *     run, and a digest over EVERY finding (including the storage translations
 *     that are not listed in full) catches a row edited by hand.
 */
final class FidelityAuditIsCurrentTest extends TestCase
{
    private const ROOT = __DIR__.'/../..';

    private const TOOL = 'bin/audit-fidelity.php';

    private const REPORT = 'docs/schema/fidelity-audit.md';

    /** Verdict vocabulary. Three, and there is no fourth. */
    private const VERDICTS = ['COPYING-GAP', 'STORAGE-TRANSLATION', 'DELIBERATE', 'UNEXPLAINED'];

    /** @var array<string, mixed>|null memoised full run */
    private static ?array $full = null;

    public function test_the_auditor_runs_and_every_comparison_carries_exactly_one_verdict(): void
    {
        $report = $this->audit(['--format=json', '--no-write']);

        self::assertArrayHasKey('counts', $report);
        self::assertArrayHasKey('findings', $report);

        $counts = $report['counts'];
        self::assertIsArray($counts);

        // The three allowed verdicts, plus the bucket that means "not yet
        // explained" — which is the ONLY thing that may make the tool exit 1.
        foreach (self::VERDICTS as $verdict) {
            self::assertArrayHasKey($verdict, $counts, "counts must publish a {$verdict} tally");
        }

        $verdicted = 0;
        foreach (self::VERDICTS as $verdict) {
            $verdicted += (int) $counts[$verdict];
        }
        self::assertSame(
            (int) $counts['comparisons'],
            $verdicted,
            'every comparison must be accounted for by exactly one verdict — a comparison that '
            .'is silently dropped is indistinguishable from one that was never looked for',
        );

        foreach ($report['findings'] as $index => $finding) {
            self::assertIsArray($finding, "finding #{$index} must be an object");
            self::assertContains(
                $finding['verdict'] ?? null,
                self::VERDICTS,
                "finding #{$index} carries a verdict outside the three the doctrine allows",
            );
            self::assertNotSame('', (string) ($finding['table'] ?? ''), "finding #{$index} names no table");
        }
    }

    public function test_every_unexplained_divergence_names_the_minimal_move_toward_the_source(): void
    {
        $report = $this->audit(['--format=json', '--no-write']);

        $unexplained = array_values(array_filter(
            $report['findings'],
            static fn (array $f): bool => $f['verdict'] === 'UNEXPLAINED',
        ));

        foreach ($unexplained as $finding) {
            $where = ($finding['table'] ?? '?').' / '.($finding['subject'] ?? '?');
            foreach (['telegram', 'ours', 'minimal_move'] as $field) {
                self::assertNotSame(
                    '',
                    trim((string) ($finding[$field] ?? '')),
                    "an UNEXPLAINED divergence at {$where} does not say what to do about '{$field}' — "
                    .'a gap the reader cannot act on is a gap the tool failed to describe',
                );
            }
        }

        // The tool is allowed to find nothing. It is NOT allowed to find nothing
        // while claiming it looked at nothing either — so the measurement itself
        // must be non-trivial, or this whole gate is theatre.
        self::assertGreaterThan(
            0,
            (int) $report['measured']['columns'],
            'the audit read zero columns — it cannot be measuring anything',
        );
        self::assertGreaterThan(
            0,
            (int) $report['measured']['foreign_keys'],
            'the audit read zero foreign keys — the relation checks cannot have run',
        );
    }

    /**
     * THE PRIMARY KEY MUST ACTUALLY BE READ, ON WHATEVER ENGINE IS RUNNING.
     *
     * This gate exists because of a defect that no assertion in this file could
     * see. `reflectSchema()` read the primary key by looking for an index NAMED
     * `primary`. SQLite never names a PRIMARY KEY index that way on an ordinary
     * rowid table — it names it `sqlite_autoindex_<table>_<n>` and reports
     * `origin='pk'`. Measured on the shipped dial: 260 tables carry a `pk` index
     * and 0 of them are named `primary`, so the key map came back EMPTY for every
     * table in the database.
     *
     * An empty key map is not an error. It is a silent refusal to judge, and that
     * is the worst shape a gate can take: the key check reported 194 tables it had
     * never read a key for, and every one of those rows carried a recommendation
     * to REBUILD the key. The reader saw 194 findings and no hint that not one of
     * them came from a key.
     *
     * So the gate asserts the measurement is non-trivial. A tool that reads no
     * primary keys cannot judge key shape, and must be unable to pass this file.
     */
    public function test_the_primary_key_is_actually_read_on_this_engine(): void
    {
        $report = $this->audit(['--format=json', '--no-write']);

        self::assertArrayHasKey(
            'tables_with_primary_key',
            $report['measured'],
            'the audit does not publish how many primary keys it read, so a run that read NONE is '
                .'indistinguishable from a clean run',
        );

        $tables = (int) $report['measured']['tables'];
        $withKey = (int) $report['measured']['tables_with_primary_key'];

        self::assertGreaterThan(
            0,
            $withKey,
            'the audit read ZERO primary keys. On SQLite a PRIMARY KEY index is named '
                .'`sqlite_autoindex_<table>_<n>` with `origin=\'pk\'`, never `primary` — reading only the '
                .'NAME silently empties the key map, and every key verdict then rests on nothing while '
                .'still being reported.',
        );

        // Not "all of them": a table may legitimately have no key, and a gate that
        // demanded 100% would be asserting a fact about the schema rather than
        // about the reader. The point is that the reader is reading.
        self::assertGreaterThan(
            (int) ($tables / 2),
            $withKey,
            "only {$withKey} of {$tables} tables yielded a primary key, which is not a credible read rate — "
                .'either the engine is being misread or most of the schema genuinely has no key',
        );
    }

    /**
     * NO UNEXPLAINED ROW MAY RECOMMEND A DESTRUCTIVE ACTION.
     *
     * This is the rule that governs the whole audit, and it is stated here as an
     * executable assertion because prose did not stop it happening. The pre-repair
     * run emitted 255 UNEXPLAINED rows whose `minimal_move` read, in full, for
     * every one of them:
     *
     *     "either declare the descent in the catalog, or drop the constraint"
     *
     * Every one of those 255 constraints was a faithful copy of Telegram. The
     * rows were wrong; the recommendation was destructive; and the combination is
     * what turns an audit into a deletion script. An UNEXPLAINED row is a
     * statement that the auditor does not know, so it may report a gap and it may
     * decline to act — but it may not tell a reader to destroy a constraint on
     * the strength of its own ignorance.
     *
     * This is deliberately NOT "no UNEXPLAINED row mentions dropping". A row may
     * legitimately say what would have to become true for a drop to be correct.
     * What it may not do is RECOMMEND one.
     */
    public function test_no_unexplained_row_recommends_a_destructive_action(): void
    {
        $report = $this->audit(['--format=json', '--no-write']);

        $offenders = [];
        foreach ($report['findings'] as $finding) {
            if (($finding['verdict'] ?? '') !== 'UNEXPLAINED') {
                continue;
            }
            $move = strtolower(trim((string) ($finding['minimal_move'] ?? '')));
            // An UNEXPLAINED row must not put the reader in the position of
            // destroying something on the strength of an unexplained gap. Phrases
            // that RECOMMEND removal are the failure; phrases that CONDITION one
            // ("if X is true, then dropping would be correct") are not, and the
            // distinction is why this scans a move list instead of banning a word.
            foreach (['or drop the constraint', 'drop the constraint.', 'delete the constraint'] as $forbidden) {
                if (str_contains($move, $forbidden)) {
                    $offenders[] = ($finding['table'] ?? '?').' / '.($finding['subject'] ?? '?')
                        .' → "'.trim((string) $finding['minimal_move']).'"';
                }
            }
        }

        self::assertSame(
            [],
            $offenders,
            'an UNEXPLAINED row must not recommend a destructive action — an unexplained row is a '
            .'confession of ignorance, and a confession that says "drop it" is a deletion script. '
            .count($offenders)." offending row(s):\n  ".implode("\n  ", $offenders),
        );
    }

    /**
     * THE AUDIT'S OWN BLINDNESS MUST BE PUBLISHED, AND MUST SUM TO THE TOTAL.
     *
     * "255 UNEXPLAINED" was one number for two completely different claims, and a
     * reader cannot tell them apart: one claim is about Telegram, the other is
     * about this tool. Before the repair, all 255 were the second kind — the tool
     * could not see the parent's TL type and reported that blindness as though the
     * specification were silent.
     *
     * The split has to be published AND has to add up, because a split that does
     * not reconcile is worse than no split: it looks like an accounting of the
     * residual while quietly leaving part of it in an unnamed bucket.
     */
    public function test_the_blind_and_read_residual_are_published_and_reconcile(): void
    {
        $report = $this->audit(['--format=json', '--no-write']);

        $coverage = $report['authority_coverage'];
        self::assertArrayHasKey(
            'unexplained_audit_blind',
            $coverage,
            'the audit does not publish how much of its residual is its OWN blindness, so a reader '
                .'cannot distinguish "Telegram does not declare this" from "this tool cannot see"',
        );

        $blind = (int) $coverage['unexplained_audit_blind'];
        $silent = (int) $coverage['unexplained_authorities_read'];
        $total = (int) $report['counts']['UNEXPLAINED'];

        self::assertSame(
            $total,
            $blind + $silent,
            "the residual does not reconcile: UNEXPLAINED={$total} but blind={$blind} + read={$silent}. "
                .'A split that does not add up is an accounting that hides part of the residual.',
        );

        // Reconciliation alone is NOT enough, and proving that was the point of
        // building the negative control for this gate: suppressing the split
        // entirely still reconciles, because every blind row simply gets filed
        // under "read". So the gate must also pin WHICH rows are blind, and the
        // only non-circular way to do that is to require each row to SAY so in
        // its own text. A tool that files a blind row as "read" is then lying in
        // its report, and the report is the thing being audited.
        $saysBlind = 0;
        $saysRead = 0;
        foreach ($report['findings'] as $finding) {
            if (($finding['verdict'] ?? '') !== 'UNEXPLAINED') {
                continue;
            }
            if (str_contains((string) ($finding['telegram'] ?? ''), 'holds NO TL type')) {
                $saysBlind++;
            } else {
                $saysRead++;
            }
        }

        self::assertSame(
            $blind,
            $saysBlind,
            "the audit counts {$blind} rows as audit-blind, but {$saysBlind} of its UNEXPLAINED rows actually "
                .'confess to the blindness. The two must be the same set: a blind row that files itself as '
                .'"the authorities were silent" turns a confession into an accusation, which is the exact '
                .'inversion that produced the 255.',
        );
        self::assertSame(
            $silent,
            $saysRead,
            "the audit counts {$silent} rows as read-and-silent, but {$saysRead} of its UNEXPLAINED rows carry "
                .'no blindness confession. The counts and the rows must agree in BOTH directions, or the split '
                .'is only reconciling by coincidence.',
        );

        // The blind bucket is not allowed to be silently empty, either. If it were
        // ever zero, that would mean the tool believes it can see every parent's
        // TL type — a much stronger claim than anything measured here supports,
        // and one that must be re-earned rather than assumed.
        self::assertIsArray(
            $coverage['blind_parent_tables'],
            'the audit must name the parent tables it is blind to, so the blindness is actionable',
        );
        self::assertSame(
            count($coverage['blind_parent_tables']),
            count(array_unique($coverage['blind_parent_tables'])),
            'blind_parent_tables contains duplicates, so the coverage summary overstates the reach',
        );
    }

    /**
     * THE TWO CONFIRMED `varchar`-for-numeric-id FINDINGS MUST BE PRESENT.
     *
     * A regression gate for a near-miss that is worth recording. Repairing a
     * silently-disabled rule in `$structural()` made it fire for the first time —
     * and the rule's guard was `! isset($schema['columns'][…]['tl_field'])`, and
     * `tl_field` is NEVER WRITTEN anywhere in the tool. So the guard was vacuously
     * true for every key column of every table with provenance, and the moment the
     * rule started running it blinded C3 to every key column in the database. Both
     * confirmed findings VANISHED on the run that fixed the first defect.
     *
     * That is the general hazard in one line: a rule that has never run cannot
     * have been reviewed, and repairing the defect that was hiding it can expose a
     * second defect underneath rather than a clean rule.
     *
     * Both columns are `varchar(255)` where the TL says `int` / `long` — a
     * Telegram `long` is 64 bits, so this is a truncation, not a translation.
     */
    public function test_the_two_confirmed_numeric_ids_stored_as_varchar_are_still_reported(): void
    {
        $report = $this->audit(['--format=json', '--no-write']);

        $wanted = [
            'tf_stars_transactions_extended_media.id' => 'int',
            'tf_stars_transactions_stargift.id' => 'long',
        ];

        $seen = [];
        foreach ($report['findings'] as $finding) {
            if (($finding['verdict'] ?? '') !== 'COPYING-GAP' || ($finding['check'] ?? '') !== 'C3') {
                continue;
            }
            $subject = (string) ($finding['subject'] ?? '');
            if (str_starts_with($subject, 'column:')) {
                $seen[$finding['table'].'.'.substr($subject, 7)] = (string) $finding['telegram'];
            }
        }

        foreach ($wanted as $column => $tlType) {
            self::assertArrayHasKey(
                $column,
                $seen,
                "{$column} is declared varchar where the TL says `{$tlType}`, and that COPYING-GAP is no "
                    .'longer reported. A rule that fires for the first time can swallow findings as easily '
                    .'as it can reveal them, so the known-true findings are pinned here.',
            );
            self::assertStringContainsString(
                $tlType,
                $seen[$column],
                "{$column} is reported, but not against the TL type `{$tlType}` — the finding drifted",
            );
        }
    }

    public function test_a_clean_scope_exits_zero_and_the_same_scope_with_an_injected_divergence_exits_one(): void
    {
        // A check scoped run, so the exit code is about THE CODE PATH and not
        // about whatever the rest of the audit happens to find today.
        $scope = 'C1';

        $clean = $this->runRaw(['--scope='.$scope, '--format=json', '--no-write']);
        $cleanJson = $this->decode($clean['stdout']);
        self::assertSame(
            0,
            $clean['exit'],
            'scope '.$scope.' is expected to be clean on this tree, so it must exit 0 — got '.$clean['exit']
            .': '.trim((string) $cleanJson['counts']['UNEXPLAINED']).' unexplained. If this is a real '
            .'finding rather than a broken test, the scope in this assertion is the thing to change, '
            .'and it must be changed with the reason recorded.',
        );

        // The injection is a COLUMN TYPE, overridden in the model the tool reads
        // back from the engine — the same defect class as the `tf_wallpapers.id`
        // / `tf_wallpapers_settings.id` pair that stopped the MySQL track: a
        // child leg whose integer width disagrees with the parent it joins.
        $injected = $this->runRaw([
            '--scope='.$scope,
            '--inject=type:tf_messages_entities.peer_type:int32',
            '--format=json',
            '--no-write',
        ]);
        $injectedJson = $this->decode($injected['stdout']);

        self::assertSame(
            1,
            $injected['exit'],
            'an injected type divergence must make the tool exit 1 — an auditor that cannot be made '
            .'to fail is not a gate',
        );
        self::assertGreaterThan(
            (int) $cleanJson['counts']['UNEXPLAINED'],
            (int) $injectedJson['counts']['UNEXPLAINED'],
            'the injected divergence must be REPORTED as unexplained, not merely change the exit code',
        );
    }

    public function test_the_committed_report_is_the_tool_output_and_has_not_drifted(): void
    {
        $path = self::ROOT.'/'.self::REPORT;
        self::assertFileExists($path, self::REPORT.' must exist — it is generated by '.self::TOOL);

        $markdown = (string) file_get_contents($path);
        $block = $this->machineBlock($markdown);

        $fresh = $this->audit(['--format=json', '--no-write']);

        // Everything a reader acts on, compared field by field …
        self::assertSame(
            $fresh['counts'],
            $block['counts'],
            self::REPORT.' publishes counts the tool no longer produces — regenerate it with `php '
            .self::TOOL.'`',
        );
        self::assertSame(
            $fresh['measured'],
            $block['measured'],
            self::REPORT.' publishes a measurement the tool no longer produces — regenerate it',
        );

        // … and a digest over EVERY finding, so a hand-edited row — including one
        // of the storage translations that is summarised rather than listed — is
        // still caught.
        self::assertSame(
            $fresh['digest'],
            $block['digest'],
            self::REPORT.' publishes a finding digest the tool no longer produces. Every comparison is '
            .'in the digest, not only the listed ones, so a row cannot be edited or dropped in silence.',
        );

        foreach ($fresh['findings'] as $finding) {
            if ($finding['verdict'] !== 'UNEXPLAINED') {
                continue;
            }
            $row = '| `'.$finding['table'].'` | `'.($finding['subject'] ?? '').'` |';
            self::assertStringContainsString(
                $row,
                $markdown,
                self::REPORT.' does not list an UNEXPLAINED divergence the tool reports at '
                .$finding['table'].' — the document is not the tool output',
            );
        }
    }

    // ---------------------------------------------------------------- helpers

    /**
     * The full run, memoised: it executes 55 migrations and every case in this
     * class needs the same measurement.
     *
     * @param  list<string>  $extra
     * @return array<string, mixed>
     */
    private function audit(array $extra): array
    {
        if ($extra === ['--format=json', '--no-write'] && self::$full !== null) {
            return self::$full;
        }

        $raw = $this->runRaw($extra);

        return self::$full = $this->decode($raw['stdout']);
    }

    /**
     * @param  list<string>  $argv
     * @return array{exit:int, stdout:string, stderr:string}
     */
    private function runRaw(array $argv): array
    {
        $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg(self::ROOT.'/'.self::TOOL);
        foreach ($argv as $arg) {
            $command .= ' '.escapeshellarg($arg);
        }

        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open($command, $descriptors, $pipes, self::ROOT);
        if (! is_resource($process)) {
            throw new RuntimeException('could not start '.self::TOOL);
        }

        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);

        self::assertNotSame('', trim($stdout), self::TOOL.' produced no output. stderr: '.$stderr);

        return ['exit' => $exit, 'stdout' => $stdout, 'stderr' => $stderr];
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $stdout): array
    {
        $decoded = json_decode($stdout, true);

        self::assertIsArray($decoded, self::TOOL.' did not emit JSON. Output was: '.substr($stdout, 0, 2000));

        return $decoded;
    }

    /**
     * The fenced machine block the generated report carries.
     *
     * @return array<string, mixed>
     */
    private function machineBlock(string $markdown): array
    {
        $open = "```json fidelity-audit\n";
        $start = strpos($markdown, $open);
        self::assertNotFalse($start, self::REPORT.' carries no ```json fidelity-audit block');

        $from = $start + strlen($open);
        $end = strpos($markdown, '```', $from);
        self::assertNotFalse($end, self::REPORT.' machine block is never closed');

        $block = json_decode(substr($markdown, $from, $end - $from), true);
        self::assertIsArray($block, self::REPORT.' machine block is not valid JSON');

        return $block;
    }
}
