<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Suivi d'une opération PI-SPI : `end2endId` est l'identifiant commun aux deux
// participants et à la BCEAO (35 caractères), `txId` celui lu dans un QR Code
// (25 au plus). Pas d'unicité : deux clients IPCash peuvent être les deux
// bouts d'une même opération.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('pispi_end_to_end_id', 35)->nullable()->index();
            $table->string('pispi_tx_id', 25)->nullable()->index();
            $table->string('counterparty_participant_name')->nullable();
            $table->string('counterparty_country_code', 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['pispi_end_to_end_id']);
            $table->dropIndex(['pispi_tx_id']);
            $table->dropColumn([
                'pispi_end_to_end_id',
                'pispi_tx_id',
                'counterparty_participant_name',
                'counterparty_country_code',
            ]);
        });
    }
};
