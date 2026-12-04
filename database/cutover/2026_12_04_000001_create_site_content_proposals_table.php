<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Words of the public pages that an English Editor rewrote, waiting for the English Checker (or the Admin)
 * to approve them (Site content). One row per line ("text:<page or *>:<fingerprint>", as in site_contents);
 * nothing here shows to visitors. Approving copies the words into site_contents and deletes the row;
 * rejecting, or the editor taking it back, deletes it. Safe to run more than once.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_content_proposals')) {
            return;
        }

        Schema::create('site_content_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('slot', 100)->unique();
            // The page the line is on ("*" for the menu, header and footer) and the words it had, so it can be put on the page.
            $table->string('page', 200);
            $table->text('original');
            $table->text('value');
            $table->unsignedBigInteger('proposed_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_content_proposals');
    }
};
