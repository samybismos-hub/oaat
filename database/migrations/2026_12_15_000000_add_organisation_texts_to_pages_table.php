<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Textes éditoriaux de la page Organisation qui vivaient encore dans la vue.
 *
 *  - vision  : carte « Vision » (HTML de l'éditeur riche)
 *  - mission : carte « Mission » (HTML de l'éditeur riche)
 *
 * La présentation de la page n'a pas de colonne dédiée : elle vit dans `body`,
 * édité avec l'éditeur riche de Filament (titres, paragraphes, listes).
 * Les sous-titres des sections « Reconnaissance » et « Zones » restent, pour
 * l'instant, des textes d'interface écrits dans la vue.
 *
 * Ces colonnes sont traduisibles (voir Page::#[Translatable]) et nullables :
 * une colonne vide n'affiche rien — jamais un texte codé en dur.
 *
 * ATTENTION à l'horodatage : cette migration doit s'exécuter AVANT
 * `2026_12_16_000000_provision_system_pages`, qui insère les pages système avec
 * les clés de SystemPages (dont vision/mission). Un horodatage postérieur
 * ferait échouer l'amorçage sur une base fraîche.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pages', 'vision')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->json('vision')->nullable()->after('zones');
                $table->json('mission')->nullable()->after('vision');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('pages', 'vision')) {
            return;
        }

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['vision', 'mission']);
        });
    }
};
