<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Message affiché à l'achat (ex. règle de validité communiquée par
// l'opérateur). Saisi dans le back-office : l'app n'en invente aucun.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transport_lines', function (Blueprint $table) {
            $table->string('notice', 300)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('transport_lines', function (Blueprint $table) {
            $table->dropColumn('notice');
        });
    }
};
