<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pages')->updateOrInsert(
            ['slug' => 'partenaires'],
            [
                'slug' => 'partenaires',
                'title' => json_encode([
                    'fr' => 'Partenaires — OAAT',
                    'en' => 'Partners — OAAT',
                ]),
                'body' => json_encode([
                    'fr' => "<p>L'OAAT conduit ses projets avec des agences des Nations Unies, des organisations de coopération et des ONG. Découvrez quelques-uns des partenaires qui ont réalisé des projets avec nous.</p>",
                    'en' => '<p>OAAT carries out its projects with United Nations agencies, cooperation organisations and NGOs. Meet some of the partners who have delivered projects with us.</p>',
                ]),
                'meta_title' => json_encode([
                    'fr' => 'Partenaires — OAAT',
                    'en' => 'Partners — OAAT',
                ]),
                'meta_description' => json_encode([
                    'fr' => "Les partenaires de l'OAAT : agences des Nations Unies, bailleurs, ONG et institutions locales, projets menés ensemble depuis 1994, et façons de devenir partenaire.",
                    'en' => "OAAT's partners: United Nations agencies, funders, NGOs and local institutions, projects carried out together since 1994, and ways to become a partner.",
                ]),
            ]
        );
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'partenaires')->delete();
    }
};