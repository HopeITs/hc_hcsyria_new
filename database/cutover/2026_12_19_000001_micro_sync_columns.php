<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * What keeping a project in step with the Micro needs.
 *
 *  - projects.micro_names_hash: a fingerprint of the project's name and its beneficiary's name as the Micro
 *    wrote them when the story was imported (or last reviewed). The names on the site are translated, so a
 *    change of them in the Micro can only be told from a fingerprint, as for the story and the skills
 *    (micro_text_hash).
 *  - logs.user_id may be empty: a change the Micro made to a fact of a project (the number of family members,
 *    the donor ...) is written by the nightly sync, not by a person, and the log says "from Micro".
 *
 * Safe to run more than once.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'micro_names_hash')) {
            Schema::table('projects', function (Blueprint $table): void {
                $table->string('micro_names_hash', 64)->nullable();
            });
        }

        $column = collect(Schema::getColumns('logs'))->firstWhere('name', 'user_id');

        if ($column !== null && ! $column['nullable']) {
            Schema::table('logs', function (Blueprint $table): void {
                $table->integer('user_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('projects', 'micro_names_hash')) {
            Schema::table('projects', function (Blueprint $table): void {
                $table->dropColumn('micro_names_hash');
            });
        }

        // Rows the sync wrote have no one to belong to; they go with the column's nullability.
        DB::table('logs')->whereNull('user_id')->delete();

        Schema::table('logs', function (Blueprint $table): void {
            $table->integer('user_id')->nullable(false)->change();
        });
    }
};
