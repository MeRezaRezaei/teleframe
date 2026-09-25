<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * tf_accounts — the DB-backed runtime account registry (Cycle-4 RFC: Option
 * A): the live "which Telegram account/bot does the daemon drive" answer.
 * config('teleframe.daemon.accounts') stays the BOOTSTRAP seed; this table
 * becomes the registry the daemon re-reads on a reload.
 *
 * id is the Telegram account_id (NOT auto-increment). kind is 'account' or
 * 'bot'. session_ref is an OPAQUE reference into the vault/host session
 * resolver — never a session string, credentials never touch this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tf_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('label', 255);
            $table->unsignedSmallInteger('dc_id')->default(2);
            $table->unsignedSmallInteger('port')->nullable();
            $table->string('kind', 16);
            $table->string('session_ref', 255);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index('kind');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tf_accounts');
    }
};
