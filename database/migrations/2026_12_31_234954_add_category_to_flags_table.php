<?php

use App\Enums\FlagReason;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reports now carry a guideline category, and the free-text details are optional.
     */
    public function up(): void
    {
        Schema::table('flags', function (Blueprint $table) {
            $table->string('category')->default(FlagReason::OTHER->value);
            $table->text('reason')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('flags', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
