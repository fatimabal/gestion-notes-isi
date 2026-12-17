<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aligne la table notes avec ce que NoteController enregistre.
     * Chaque ajout est ignoré si la colonne existe déjà.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('notes', 'type')) {
            Schema::table('notes', function (Blueprint $table) {
                $table->string('type')->nullable();
            });
        }

        if (! Schema::hasColumn('notes', 'statut')) {
            Schema::table('notes', function (Blueprint $table) {
                $table->string('statut')->default('brouillon');
            });
        }

        if (! Schema::hasColumn('notes', 'coefficient')) {
            Schema::table('notes', function (Blueprint $table) {
                $table->integer('coefficient')->default(1);
            });
        }

        // Une note saisie par l'enseignant n'est pas liée à une évaluation
        Schema::table('notes', function (Blueprint $table) {
            $table->unsignedBigInteger('evaluation_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Pas de retour arrière : supprimer ces colonnes effacerait des données.
    }
};