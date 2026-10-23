<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan;

/**
 * The payload families of three facts that shipped with no intra-mirror
 * constraint: `tf_dialogs`, `tf_message_actions` and `tf_message_medias`.
 *
 * ## WHAT THIS CLOSES, AND WHY IT WAS STILL OPEN
 *
 * `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` derives its
 * work list from `MirrorRelationPlan`, which resolves a parent by the LONGEST
 * table-name prefix whose primary key covers the child's. Two of the children
 * here are keyed `(account_id, peer_type, peer_id, <fact>_id)` — a key that
 * carries NO column literally named `id` — while the parent's key is the same
 * four columns. The old classifier required the string `id` among the legs as a
 * proxy for "the parent key survives", so these relations were filed
 * `polymorphic` and never reached the obligation list, even though the parent
 * key was fully present. That proxy is corrected in `MirrorRelationPlan`
 * (the `$coversParentKey` test), and the obligation list it now publishes is
 * the list this file lands.
 *
 * ## MEASURED, ON THIS TREE, 2026-10-23
 *
 * After the classifier correction, the gate listed EIGHT relations. All eight
 * are genuine single-ctor payloads of the root they name and are keyed
 * identically to it:
 *
 *   tf_dialogs_draft              → tf_dialogs
 *   tf_dialogs_folder             → tf_dialogs
 *   tf_dialogs_folder_id          → tf_dialogs
 *   tf_dialogs_notify_settings    → tf_dialogs
 *   tf_dialogs_pts                → tf_dialogs
 *   tf_dialogs_ttl_period         → tf_dialogs
 *   tf_message_actions_users      → tf_message_actions
 *   tf_message_medias_ttl_seconds → tf_message_medias
 *
 * ONE OF THEM HAD A SECOND, FALSE PARENT, and it is recorded here because it is
 * the same longest-prefix hazard one level up: `tf_dialogs_folder_id` is
 * `tf_dialogs` + the scalar field `folder_id` (it has no `constructor` column),
 * but it is ALSO `tf_dialogs_folder` + `id`, so the longest-prefix rule resolved
 * it to `tf_dialogs_folder` in addition to (not instead of) its real obligation.
 * A table named `<parent>_id` cannot be a child rows-table of `<parent>` — that
 * name is already `<parent>`'s key — so `MirrorRelationPlan::reflect()` now
 * skips that candidate and resolves the table to `tf_dialogs`, where it is
 * constrained with its siblings. The obligation itself did not disappear; its
 * PARENT was corrected. It is fixed at the classifier rather than refused here,
 * because a refusal list would leave the misclassification intact for every
 * future consumer of the plan.
 *
 * ## ON DELETE CASCADE IS DERIVED, NOT CHOSEN PER TABLE
 *
 * A payload row has no life outside the fact it decomposes from:
 * `MirrorFactDecomposer::decomposeChildren()` writes the children from the
 * parent row, and a re-delivered fact with a shorter field vector must take its
 * dropped children with it or they are orphaned under a re-placed parent. That
 * is the same derivation `2026_09_14_299999`, `2026_10_04_000800`,
 * `2026_10_04_000890` and `2026_10_18_000100` apply.
 *
 * ## THE LEGS ARE THE PARENT'S KEY
 *
 * A foreign key must reference a unique index on the parent. The plan
 * intersects the parent's primary key with the child's real columns, so a child
 * whose key is a strict superset (`tf_message_actions_users` adds `position`)
 * yields the parent's key and no MySQL 6125. No column is widened or narrowed
 * to make a constraint fit.
 *
 * ## ADDITIVE, AND NO SHIPPED MIGRATION IS EDITED
 *
 * The create migrations (`2026_09_14_200004`, `2026_09_29_000100`) are shipped
 * and already recorded as applied on real installs; an in-place edit would
 * leave those installs unconstrained forever. The add happens here, in a new
 * file, the same convention as the other FK-family migrations.
 *
 * ## WHY sqlite IS NOT THE GATE
 *
 * sqlite has no `ALTER TABLE … ADD CONSTRAINT` and cannot `dropForeign()` by
 * name, so `down()` REFUSES on a driver that cannot express ownership — the
 * same refusal `2026_10_04_000700`, `…_000800`, `…_000890` and
 * `2026_10_18_000100` make, rather than dropping another migration's
 * constraints or reporting a rollback that changed nothing. The target-engine
 * proof is the MySQL lane.
 */
return new class extends Migration
{
    /**
     * The three facts whose payloads this file constrains. Descendants are
     * DISCOVERED from the plan; only the roots are named.
     */
    private const FAMILY_ROOTS = [
        'tf_dialogs' => true,
        'tf_message_actions' => true,
        'tf_message_medias' => true,
    ];

    /**
     * The suffix every constraint this file creates carries.
     *
     * Length: MySQL caps an identifier at 64 characters. The longest child here
     * is `tf_message_medias_ttl_seconds` (30) and the suffix is 18
     * (`_payload_parent_fk`), so the longest name is 48 — measured, not
     * assumed, because a name that is too long passes every sqlite test and is
     * refused on the first real ALTER (error 1059).
     *
     * Uniqueness: it must not collide with `_acc_tenant_fk`
     * (`2026_10_04_000700`), `_msg_parent_fk` (`…_000800`), `_stars_parent_fk`
     * (`…_000890`) or `_declared_parent_fk` (`2026_10_18_000100`). A shared
     * suffix is what once made a `down()` unable to tell whose constraints it
     * held.
     */
    private const CONSTRAINT_SUFFIX = '_payload_parent_fk';

    /**
     * Relations in these families that are REFUSED, with the reason.
     *
     * MEASURED EMPTY: every discovered relation has the parent's key as an
     * exact prefix of its own and no table here carried a pre-existing
     * constraint to its root (the only constraint on them is the tenant link).
     * Kept as a filter so the list is load-bearing the moment a refusal is
     * added, and so a future reader can see that the false PARENT of
     * `tf_dialogs_folder_id` was removed at the classifier rather than
     * silently omitted here.
     *
     * @var array<string, string>
     */
    private const REFUSED = [];

    public function up(): void
    {
        foreach (self::FAMILY_ROOTS as $root => $_) {
            if (! Schema::hasTable($root)) {
                return;
            }
        }

        foreach ($this->familyRelations() as $relation) {
            if ($this->existingConstraint($relation) !== null) {
                continue;
            }

            Schema::table($relation['child'], function (Blueprint $blueprint) use ($relation): void {
                self::payloadLink($blueprint, $relation);
            });
        }
    }

    public function down(): void
    {
        foreach (self::FAMILY_ROOTS as $root => $_) {
            if (! Schema::hasTable($root)) {
                return;
            }
        }

        foreach ($this->familyRelations() as $relation) {
            $declared = $this->existingConstraint($relation);

            if ($declared === null) {
                continue;
            }

            if (! is_string($declared['name'] ?? null) || $declared['name'] === '') {
                throw new RuntimeException(sprintf(
                    'this driver records no foreign key constraint names, so down() cannot tell which of %s\'s '
                    .'constraints belong to this migration (suffix %s) and which belong to '
                    .'2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php (_acc_tenant_fk) or to '
                    .'another family migration. Refusing rather than guessing: dropping them all would silently '
                    .'remove another migration\'s constraints, and dropping none would report a successful '
                    .'rollback that changed nothing. Roll back on MySQL, where constraints are named, or remove '
                    .'them by hand.',
                    $relation['child'],
                    self::CONSTRAINT_SUFFIX,
                ));
            }

            if ($declared['name'] !== $relation['child'].self::CONSTRAINT_SUFFIX) {
                continue;
            }

            Schema::table($relation['child'], function (Blueprint $blueprint) use ($declared): void {
                $blueprint->dropForeign($declared['name']);
            });
        }
    }

    /**
     * THE ONE LINK HELPER, so the legs and the on-delete rule live in one place.
     *
     * @param  array{child:string, parent:string, columns:list<string>, reason:string}  $relation
     */
    private static function payloadLink(Blueprint $table, array $relation): void
    {
        $table->foreign($relation['columns'], $relation['child'].self::CONSTRAINT_SUFFIX)
            ->references($relation['columns'])
            ->on($relation['parent'])
            ->cascadeOnDelete();
    }

    /**
     * Every relation in these families, DISCOVERED from the same plan the gate
     * reads. No hand-written table list and no hand-written leg list decides
     * what gets constrained; `grep -n 'foreign(' ` below the helper finds ONE
     * call site.
     *
     * Membership is "the parent IS one of the roots", not a name prefix: the
     * payloads of these three facts are direct children, and a prefixed
     * descendant would be a grandchild whose own parent already carries the
     * constraint.
     *
     * @return list<array{child:string, parent:string, columns:list<string>, reason:string}>
     */
    private function familyRelations(): array
    {
        $relations = [];

        foreach (MirrorRelationPlan::fromConnection(Schema::getConnection())->singleParent() as $relation) {
            if (! isset(self::FAMILY_ROOTS[$relation['parent']])) {
                continue;
            }

            if (isset(self::REFUSED[$relation['child']])) {
                continue;
            }

            $relations[] = $relation;
        }

        return $relations;
    }

    /**
     * The constraint this relation would create, if one is ALREADY declared.
     *
     * Read from the executed schema so a re-run is a no-op rather than a
     * duplicate-constraint error, and so an install that already carries the
     * constraint keeps it.
     *
     * @param  array{child:string, parent:string, columns:list<string>, reason:string}  $relation
     * @return array<string, mixed>|null
     */
    private function existingConstraint(array $relation): ?array
    {
        foreach (Schema::getConnection()->getSchemaBuilder()->getForeignKeys($relation['child']) as $foreign) {
            if ((string) ($foreign['foreign_table'] ?? '') !== $relation['parent']) {
                continue;
            }

            $legs = array_map('strval', $foreign['foreign_columns'] ?? []);
            if ($legs !== $relation['columns']) {
                continue;
            }

            return $foreign;
        }

        return null;
    }
};
