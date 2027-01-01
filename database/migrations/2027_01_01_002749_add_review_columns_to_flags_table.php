<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A report is open until a moderator records what they decided.
     */
    public function up(): void
    {
        Schema::table('flags', function (Blueprint $table) {
            $table->string('outcome')->nullable();
            $table->timestamp('reviewed_at')->nullable()->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('flags', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['outcome', 'reviewed_at', 'review_note']);
        });
    }
};
