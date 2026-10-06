<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * Base class for generated NF5 mirror parent tables.
 * Composite natural key (account_id + TL id); Eloquent treats 'id' as key
 * and AccountScoped guards account isolation. No timestamps (state projection).
 *
 * ## WHY THE TENANT PIN LIVES ON THIS CLASS AND NOT IN THE GENERATED MODELS
 *
 * Every relation built by a model on this base constrains every LEG of its
 * DECLARED foreign key, the tenant leg included. That is done here rather than
 * in the 265 emitted files because `SchemaRegenerator::wipe()` deletes
 * `src/Schema/Generated/Models` wholesale — a security property placed only
 * there is erased by a documented command (D-028). On the base class, the
 * generator's only obligation is to keep emitting `extends TfMirrorModel`, so
 * regeneration cannot remove the guarantee.
 *
 * Note that `AccountScoped` does NOT supply this: `AccountScope::apply()` is a
 * no-op unless an account context is active, and nothing in `src/` ever sets one
 * (D-027), so the global scope does not filter. The relation carries the leg
 * because the relation is the only place it can be carried.
 *
 * @see PinsDeclaredForeignKeyLegs
 */
abstract class TfMirrorModel extends Model
{
    use PinsDeclaredForeignKeyLegs;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $primaryKey = 'id';

    public $timestamps = false;
}
