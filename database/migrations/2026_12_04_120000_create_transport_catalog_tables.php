<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Catalogue des billets SunuBRT et TER, saisi dans le back-office. Le prix
// dépend du nombre de zones parcourues : chaque gare a une zone, et un tarif
// par classe et par nombre de zones (un tarif unique = toutes les gares en
// zone 1). Tables vides à la création : aucun tarif n'est inventé.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_lines', function (Blueprint $table) {
            $table->id();
            $table->string('operator');
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transport_stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_line_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('zone')->default(1);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transport_fares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_line_id')->constrained()->cascadeOnDelete();
            $table->string('ticket_class');
            $table->string('class_label');
            $table->unsignedSmallInteger('zones');
            $table->unsignedInteger('price_xof');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['transport_line_id', 'ticket_class', 'zones']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_fares');
        Schema::dropIfExists('transport_stations');
        Schema::dropIfExists('transport_lines');
    }
};
