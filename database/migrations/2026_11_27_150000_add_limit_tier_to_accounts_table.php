<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->unsignedTinyInteger('limit_tier')->default(1);
            $table->unsignedTinyInteger('limit_upgrade_requested_tier')->nullable();
            $table->timestamp('limit_upgrade_requested_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['limit_tier', 'limit_upgrade_requested_tier', 'limit_upgrade_requested_at']);
        });
    }
};
