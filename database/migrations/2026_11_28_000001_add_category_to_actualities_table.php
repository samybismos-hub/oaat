<?php

use App\Enums\ActualityCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute une colonne "category" à la table des actualités.
     *
     * Cette colonne permet de classer les actualités par famille de contenu
     * (communiqué, événement, projet, rapport…). La valeur est stockée sous
     * forme de chaîne et castée vers l'enum ActualityCategory dans le modèle.
     *
     * La colonne est nullable : une actualité non classée reste possible
     * (aucune catégorie = filtre "Toutes" sur le site public).
     */
    public function up(): void
    {
        Schema::table('actualities', function (Blueprint $table) {
            $table->string('category', 50)->nullable()->index()->after('body');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('actualities', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};