<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pages')->updateOrInsert(
            ['slug' => 'actualites'],
            [
                'slug' => 'actualites',
                'title' => json_encode([
                    'fr' => 'Actualités',
                    'en' => 'News',
                ]),
                'body' => json_encode([
                    'fr' => "Réalisations, partenariats et événements : l'action de l'OAAT à l'Est de la RD Congo, de 1995 à aujourd'hui.",
                    'en' => 'Achievements, partnerships and events: OAAT\'s work in eastern DR Congo, from 1995 to today.',
                ]),
                'meta_title' => json_encode([
                    'fr' => 'Actualités — OAAT',
                    'en' => 'News — OAAT',
                ]),
                'meta_description' => json_encode([
                    'fr' => "Suivez les actualités de l'OAAT : réalisations, partenariats et événements à l'Est de la RD Congo.",
                    'en' => 'Follow OAAT news: achievements, partnerships and events in eastern DR Congo.',
                ]),
            ],
        );
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'actualites')->delete();
    }
};
