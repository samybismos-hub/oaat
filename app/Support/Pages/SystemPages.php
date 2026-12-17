<?php

namespace App\Support\Pages;

/**
 * Squelette des pages dites « système » : ce sont les pages dont l'adresse est
 * utilisée par la navigation du site public (voir App\Models\Page::SYSTEM_SLUGS).
 *
 * SOURCE UNIQUE, mais volontairement minimale : ce fichier ne décrit que la
 * STRUCTURE d'une page — slug, titre et métadonnées SEO, c'est-à-dire ce qui
 * serait vrai pour n'importe quel client de ce socle. Aucun fait client
 * (histoire, fondateur, reconnaissances, zones, compétences, chiffres) n'y
 * figure : voir la règle et le tableau complet dans PATTERNS §20.
 *
 * Deux mécanismes le consomment, avec deux sémantiques d'écriture :
 *
 *  - App\Support\Pages\SystemPageProvisioner (déploiement : migration
 *    d'amorçage et commande `oaat:pages`) : `firstOrCreate()`. Le squelette
 *    n'est écrit qu'une fois, jamais réécrit : les corrections faites par le
 *    client dans Filament sont préservées.
 *  - Database\Seeders\PageSeeder (développement et CI uniquement) :
 *    `updateOrCreate()`. Le squelette est remis en place.
 *
 * Le CONTENU éditorial du client vit dans database/data/client/pages.json et
 * est appliqué par `php artisan oaat:import-client` (remplissage
 * seul-si-vide). Ne jamais dupliquer ce contenu dans une migration, un seeder
 * ou une vue.
 */
final class SystemPages
{
    /**
     * Définition des pages système, dans l'ordre d'affichage.
     *
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            [
                'slug' => 'accueil',
                'title' => [
                    'fr' => 'Bienvenue à l\'OAAT',
                    'en' => 'Welcome to OAAT',
                ],
                'body' => [
                    'fr' => "<p>L'Organisation Africaine pour l'Aménagement des Territoires (OAAT) est une organisation sans but lucratif qui intervient à l'Est de la République Démocratique du Congo depuis 1995.</p><p>Elle œuvre pour la résilience des communautés, la stabilité socio-économique et culturelle ainsi que la paix durable dans la région des Grands Lacs.</p>",
                    'en' => '<p>The African Organisation for Land Planning (OAAT) is a non-profit organisation working in eastern Democratic Republic of Congo since 1995.</p><p>It works for community resilience, socio-economic and cultural stability, and lasting peace in the Great Lakes region.</p>',
                ],
            ],
            [
                'slug' => 'organisation',
                'title' => [
                    'fr' => "L'Organisation",
                    'en' => 'The Organisation',
                ],
                // Squelette uniquement : ni body, ni vision/mission, ni timeline,
                // ni reconnaissances, ni zones. Ces faits client arrivent par
                // `oaat:import-client` (database/data/client/pages.json).
                'meta_title' => [
                    'fr' => "L'Organisation — OAAT",
                    'en' => 'The Organisation — OAAT',
                ],
                'meta_description' => [
                    'fr' => "Présentation de l'OAAT : son histoire, son fondateur, sa reconnaissance officielle et ses zones d'intervention.",
                    'en' => 'About OAAT: its history, founder, official recognition and areas of intervention.',
                ],
            ],
            [
                'slug' => 'projets',
                'title' => [
                    'fr' => 'Projets - OAAT',
                    'en' => 'Projects - OAAT',
                ],
                'body' => [
                    'fr' => 'Trente ans de réalisations aux côtés des communautés, avec les agences des Nations Unies et des ONG internationales, et des projets prêts à être financés.',
                    'en' => 'Thirty years of achievements alongside communities, with UN agencies and international NGOs, and projects ready for funding.',
                ],
            ],
            [
                'slug' => 'domaines',
                'title' => [
                    'fr' => 'Domaines d’intervention',
                    'en' => 'Areas of intervention',
                ],
                'body' => [
                    'fr' => 'Neuf domaines d’action pour répondre aux besoins des populations de l’Est de la RD Congo, de la santé à la formation aux métiers.',
                    'en' => 'Nine areas of action to meet the needs of the people of eastern DR Congo, from health to vocational training.',
                ],
                'meta_title' => [
                    'fr' => 'Domaines d’intervention — OAAT',
                    'en' => 'Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => "Les neuf domaines d'intervention de l'OAAT : santé, sécurité alimentaire, logistique, éducation, eau et assainissement, genre, protection, environnement et formation aux métiers.",
                    'en' => 'The nine areas of intervention of OAAT: health, food security, logistics, education, water and sanitation, gender, protection, environment and vocational training.',
                ],
                // Les compétences transversales sont un fait client (sessions de
                // formation datées) : elles arrivent par `oaat:import-client`.
            ],
            [
                'slug' => 'partenaires',
                'title' => [
                    'fr' => 'Partenaires — OAAT',
                    'en' => 'Partners — OAAT',
                ],
                'body' => [
                    'fr' => "<p>L'OAAT conduit ses projets avec des agences des Nations Unies, des organisations de coopération et des ONG. Découvrez quelques-uns des partenaires qui ont réalisé des projets avec nous.</p>",
                    'en' => '<p>OAAT carries out its projects with United Nations agencies, cooperation organisations and NGOs. Meet some of the partners who have delivered projects with us.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Partenaires — OAAT',
                    'en' => 'Partners — OAAT',
                ],
                'meta_description' => [
                    'fr' => "Les partenaires de l'OAAT : agences des Nations Unies, bailleurs, ONG et institutions locales, projets menés ensemble depuis 1994, et façons de devenir partenaire.",
                    'en' => "OAAT's partners: United Nations agencies, funders, NGOs and local institutions, projects carried out together since 1994, and ways to become a partner.",
                ],
            ],
            [
                'slug' => 'actualites',
                'title' => [
                    'fr' => 'Actualités',
                    'en' => 'News',
                ],
                'body' => [
                    'fr' => "Réalisations, partenariats et événements : l'action de l'OAAT à l'Est de la RD Congo, de 1995 à aujourd'hui.",
                    'en' => 'Achievements, partnerships and events: OAAT\'s work in eastern DR Congo, from 1995 to today.',
                ],
                'meta_title' => [
                    'fr' => 'Actualités — OAAT',
                    'en' => 'News — OAAT',
                ],
                'meta_description' => [
                    'fr' => "Suivez les actualités de l'OAAT : réalisations, partenariats et événements à l'Est de la RD Congo.",
                    'en' => 'Follow OAAT news: achievements, partnerships and events in eastern DR Congo.',
                ],
            ],
            [
                'slug' => 'documents',
                'title' => [
                    'fr' => 'Documents — OAAT',
                    'en' => 'Documents — OAAT',
                ],
                'body' => [
                    'fr' => "Rapports, attestations, études et documents officiels de l'OAAT, à télécharger librement.",
                    'en' => 'Reports, certificates, studies and official documents of OAAT, available for download.',
                ],
                'meta_title' => [
                    'fr' => 'Documents & publications — OAAT',
                    'en' => 'Documents & publications — OAAT',
                ],
                'meta_description' => [
                    'fr' => "Rapports d'activité, attestations, études, documents officiels et publications de l'OAAT à télécharger.",
                    'en' => 'Activity reports, certificates, studies, official documents and publications of OAAT to download.',
                ],
            ],
        ];
    }

    /**
     * Liste des adresses (slugs) des pages système.
     *
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_column(self::definitions(), 'slug');
    }
}
