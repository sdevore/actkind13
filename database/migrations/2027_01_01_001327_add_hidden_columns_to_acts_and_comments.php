<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['acts', 'comments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->timestamp('hidden_at')->nullable()->index();
                $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('hidden_reason')->nullable();
                $table->unsignedBigInteger('unhidden_after_flag_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['acts', 'comments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('hidden_by');
                $table->dropColumn(['hidden_at', 'hidden_reason', 'unhidden_after_flag_id']);
            });
        }
    }
};
