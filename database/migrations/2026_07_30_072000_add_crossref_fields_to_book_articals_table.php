<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('book_articals', function (Blueprint $table) {
            $table->string('crossref_status')->default('not_submitted'); // not_submitted, queued, success, failed
            $table->string('crossref_batch_id')->nullable();
            $table->text('crossref_error')->nullable();
            $table->timestamp('crossref_submitted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('book_articals', function (Blueprint $table) {
            $table->dropColumn(['crossref_status', 'crossref_batch_id', 'crossref_error', 'crossref_submitted_at']);
        });
    }
};
