<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute une colonne "theme" à la table des documents.
     *
     * À la différence de "type" (la nature du document : rapport, attestation,
     * étude…), "theme" décrit son sujet transversal (institution, conformité
     * légale et fiscale, droits humains). Il alimente le filtre « Thème » (#th)
     * de la page publique Documents.
     *
     * La valeur est stockée sous forme de chaîne et castée vers l'enum
     * DocumentTheme dans le modèle. La colonne est nullable : un document
     * sans thème reste possible (aucun thème = filtre non appliqué).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('documents', 'theme')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->string('theme', 20)->nullable()->after('type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('documents', 'theme')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->dropColumn('theme');
            });
        }
    }
};
