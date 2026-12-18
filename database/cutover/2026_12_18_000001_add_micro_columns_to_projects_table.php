<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What a project remembers about the story it was imported from, and what the
 * dashboard told the Micro when it sent the story back. Nothing here shows to
 * visitors.
 *
 *  - micro_imported_at: when the story was imported from the Micro.
 *  - micro_text_hash: a fingerprint of the story and the skills as they were
 *    imported, so a later edit in the Micro can be told from an unchanged text.
 *  - micro_return_note, micro_return_at: why the story was sent back, and when.
 *    The Micro reads these two by name; without them it ignores a return.
 *
 * Safe to run more than once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            if (! Schema::hasColumn('projects', 'micro_imported_at')) {
                $table->dateTime('micro_imported_at')->nullable();
            }
            if (! Schema::hasColumn('projects', 'micro_text_hash')) {
                $table->string('micro_text_hash', 64)->nullable();
            }
            if (! Schema::hasColumn('projects', 'micro_return_note')) {
                $table->text('micro_return_note')->nullable();
            }
            if (! Schema::hasColumn('projects', 'micro_return_at')) {
                $table->dateTime('micro_return_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            foreach (['micro_imported_at', 'micro_text_hash', 'micro_return_note', 'micro_return_at'] as $column) {
                if (Schema::hasColumn('projects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
