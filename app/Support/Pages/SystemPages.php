<?php

namespace App\Support\Pages;

/**
 * Contenu de référence des pages dites « système » : ce sont les pages dont
 * l'adresse est utilisée par la navigation du site public (voir
 * App\Models\Page::SYSTEM_SLUGS).
 *
 * SOURCE UNIQUE. Ce fichier est consommé par deux mécanismes, avec deux
 * sémantiques d'écriture volontairement différentes :
 *
 *  - App\Support\Pages\SystemPageProvisioner (déploiement : migration
 *    d'amorçage et commande `oaat:pages`) : `firstOrCreate()`. Le contenu
 *    n'est écrit qu'une fois, jamais réécrit : les corrections faites par le
 *    client dans Filament sont préservées.
 *  - Database\Seeders\PageSeeder (développement et CI uniquement) :
 *    `updateOrCreate()`. Le contenu de référence est remis en place.
 *
 * Ne jamais dupliquer ce contenu dans une migration ou dans un autre seeder.
 */
final class SystemPages
{
    /**
     * Définition complète des pages système, dans l'ordre d'affichage.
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
                // La présentation de la page est un contenu riche : un titre,
                // deux paragraphes et une liste, rendus dans la vue avec les
                // variantes Tailwind [&>h2]:… [&>p]:… [&>ul]:… (aucun balisage
                // dans le Blade). Le premier paragraphe sert aussi de sous-titre
                // au hero (_hero_simple via Page::introText) et d'encadré
                // « À propos » des fiches d'actualité.
                'body' => [
                    'fr' => <<<'HTML'
<h2>Une organisation née du besoin de reconstruire</h2>
<p>L'OAAT est une organisation sans but lucratif qui intervient à l'Est de la RD Congo depuis 1995. Après une dizaine d'années de conflits armés, la région a sombré dans l'instabilité socio-économique et culturelle, avec de lourdes conséquences pour les communautés et leurs infrastructures.</p>
<p>Un groupe d'acteurs soucieux de l'avenir de la région y mène des réflexions avec la société civile du Sud-Kivu et les membres des clusters. Leur question : quelle approche pour un processus de paix inclusif, qui améliore les infrastructures et facilite la mobilité des personnes et de leurs biens ?</p>
<ul><li>Impulser la résilience dans les communautés bénéficiaires, pour qu'elles s'approprient les résultats et les capitalisent en développement durable.</li><li>Bâtir avec les communautés des stratégies de stabilité socio-économique et culturelle et de paix durable dans la région des Grands Lacs.</li></ul>
HTML,
                    'en' => <<<'HTML'
<h2>An organisation born from the need to rebuild</h2>
<p>OAAT is a non-profit organisation working in eastern DR Congo since 1995. After about ten years of armed conflict, the region sank into socio-economic and cultural instability, with severe consequences for communities and their infrastructure.</p>
<p>A group of committed actors reflects with South Kivu civil society and cluster members. Their question: what approach can deliver an inclusive peace process that improves infrastructure and eases the movement of people and goods?</p>
<ul><li>Foster resilience in beneficiary communities so they own the results and turn them into lasting development.</li><li>Build with communities strategies for socio-economic and cultural stability and lasting peace in the Great Lakes region.</li></ul>
HTML,
                ],
                'timeline' => [
                    'fr' => [
                        ['year' => '1995', 'title' => 'EAU, Espace et Aménagement Urbain', 'description' => "Fondée le 10 mai 1995 à l'initiative de l'Ingénieur Roger MANEMA CIRHAHINGIRWA, sous le nom d'ONG EAU (Espace et Aménagement Urbain)."],
                        ['year' => '2004', 'title' => 'EAUR, Urbain et Rural', 'description' => "L'assemblée générale du 4 janvier 2004 ajoute la dimension rurale au nom de l'organisation qui devient EAUR (Espace et Aménagement Urbain et Rural)."],
                        ['year' => '2006-2009', 'title' => 'Reconnaissance et projets avec l\'ONU', 'description' => 'Autorisation de fonctionnement (2006), identification MINIPLAN (2007), enregistrement (2009) ; ponts et routes avec le PNUD, eau potable avec le Pooled Fund.'],
                        ['year' => '2013', 'title' => 'OAAT, Organisation Africaine pour l\'Aménagement des Territoires', 'description' => "À la demande de ses partenaires, l'organisation élargit son rayon d'action et adopte son nom actuel : Organisation Africaine pour l'Aménagement des Territoires (OAAT)."],
                        ['year' => '2016-2024', 'title' => 'Ouverture régionale et nouvelles réalisations', 'description' => 'Forum sur le carbone à Kigali (IPBS, NAMA Facility, UNFCCC), ateliers SAFE à Kigali et Nairobi ; entrepôt de riz, pisciculture avec la FAO, école de Karhale et foyer social de Saké.'],
                    ],
                    'en' => [
                        ['year' => '1995', 'title' => 'Water, Space and Urban Development', 'description' => 'Founded on 10 May 1995 on the initiative of Engineer Roger MANEMA CIRHAHINGIRWA, under the name EAU NGO (Water and Urban Development).'],
                        ['year' => '2004', 'title' => 'EAUR, Urban and Rural', 'description' => 'The General Assembly of 4 January 2004 added the rural dimension to the organisation\'s name, which became EAUR (Urban and Rural Development).'],
                        ['year' => '2006-2009', 'title' => 'Recognition and projects with the UN', 'description' => 'Operating authorisation (2006), MINIPLAN identification (2007), registration (2009); bridges and roads with UNDP, drinking water with the Pooled Fund.'],
                        ['year' => '2013', 'title' => 'OAAT, African Organisation for Land Planning', 'description' => 'At the request of its partners, the organisation expanded its scope and adopted its current name: African Organisation for Land Planning (OAAT).'],
                        ['year' => '2016-2024', 'title' => 'Regional opening and new achievements', 'description' => 'Carbon forum in Kigali (IPBS, NAMA Facility, UNFCCC), SAFE workshops in Kigali and Nairobi; rice warehouse, fish farming with FAO, Karhale school and Saké social centre.'],
                    ],
                ],
                'recognitions' => [
                    'fr' => [
                        ['title' => 'Certificat de dépôt', 'authority' => 'Ministère de la Justice, 27 janvier 2004', 'description' => 'Certificat de dépôt n° JUST.G.S. 112/S-KIVU/1592/2004 du 27 janvier 2004'],
                        ['title' => 'Autorisation de fonctionnement', 'authority' => 'Territoire d\'Uvira, 20 janvier 2006', 'description' => 'Autorisation provisoire de fonctionnement du 20 janvier 2006'],
                        ['title' => "Fiche d'identification ONG", 'authority' => 'Ministère du Plan, 2007', 'description' => "Fiche d'identification ONG n° 69/MINIPLAN/DPP/NK/KMA/2007"],
                        ['title' => 'Certificat d\'enregistrement', 'authority' => '2009', 'description' => 'Certificat d\'enregistrement n° TPI/PSK/DIV/69/2009'],
                        ['title' => 'Certificat d\'enregistrement', 'authority' => 'Ministère du Plan et du Budget, 2013', 'description' => "Certificat d'enregistrement n° 21/013/GP/SK/CAB/MINIPLAN & BUDGET/2013"],
                        ['title' => "Attestation d'agrément provisoire", 'authority' => 'Division des Affaires Humanitaires, 2013', 'description' => "Attestation provisoire d'agrément n° 08/002/DIVAH-SN/2013"],
                    ],
                    'en' => [
                        ['title' => 'Deposit certificate', 'authority' => 'Ministry of Justice, 27 January 2004', 'description' => 'Deposit certificate No. JUST.G.S. 112/S-KIVU/1592/2004 of 27 January 2004'],
                        ['title' => 'Operating authorisation', 'authority' => 'Uvira Territory, 20 January 2006', 'description' => 'Provisional operating authorisation of 20 January 2006'],
                        ['title' => 'NGO identification form', 'authority' => 'Ministry of Planning, 2007', 'description' => 'NGO identification form No. 69/MINIPLAN/DPP/NK/KMA/2007'],
                        ['title' => 'Registration certificate', 'authority' => '2009', 'description' => 'Registration certificate No. TPI/PSK/DIV/69/2009'],
                        ['title' => 'Registration certificate', 'authority' => 'Ministry of Planning and Budget, 2013', 'description' => 'Registration certificate No. 21/013/GP/SK/CAB/MINIPLAN & BUDGET/2013'],
                        ['title' => 'Provisional accreditation certificate', 'authority' => 'Division of Humanitarian Affairs, 2013', 'description' => 'Provisional accreditation certificate No. 08/002/DIVAH-SN/2013'],
                    ],
                ],
                'zones' => [
                    'fr' => [
                        ['province' => 'Sud-Kivu', 'name' => 'Fizi', 'description' => 'Lac Tanganyika, Mutambala, Ngandja, Kimbi-Lulenge'],
                        ['province' => 'Sud-Kivu', 'name' => 'Uvira', 'description' => 'Plaine de la Ruzizi et moyens plateaux'],
                        ['province' => 'Sud-Kivu', 'name' => 'Walungu', 'description' => 'Kaniola, Mulamba, Burhale, Karhongo, Luchiga'],
                        ['province' => 'Sud-Kivu', 'name' => 'Mwenga', 'description' => 'Itombwe, Luhwinja, Burhinyi, Wamuzimu'],
                        ['province' => 'Sud-Kivu', 'name' => 'Kabare', 'description' => 'Nindja, Mudake, Katana, Mumosho'],
                        ['province' => 'Sud-Kivu', 'name' => 'Kalehe', 'description' => 'Minova, Kalonge, Kalehe, Bunyakiri'],
                        ['province' => 'Sud-Kivu', 'name' => 'Shabunda', 'description' => 'Bamuguba Sud et Nord, Baliga'],
                        ['province' => 'Nord-Kivu', 'name' => 'Goma', 'description' => 'Ville de Goma'],
                        ['province' => 'Nord-Kivu', 'name' => 'Karisimbi', 'description' => 'Ville de Karisimbi'],
                        ['province' => 'Nord-Kivu', 'name' => 'Nyiragongo', 'description' => 'Nyiragongo'],
                        ['province' => 'Nord-Kivu', 'name' => 'Masisi', 'description' => 'Sake'],
                        ['province' => 'Nord-Kivu', 'name' => 'Walikale', 'description' => 'Walikale centre'],
                        ['province' => 'Nord-Kivu', 'name' => 'Lubero', 'description' => 'Beni and Butembo'],
                    ],
                    'en' => [
                        ['province' => 'Sud-Kivu', 'name' => 'Fizi', 'description' => 'Lake Tanganyika, Mutambala, Ngandja, Kimbi-Lulenge'],
                        ['province' => 'Sud-Kivu', 'name' => 'Uvira', 'description' => 'Ruzizi plain and middle plateaux'],
                        ['province' => 'Sud-Kivu', 'name' => 'Walungu', 'description' => 'Kaniola, Mulamba, Burhale, Karhongo, Luchiga'],
                        ['province' => 'Sud-Kivu', 'name' => 'Mwenga', 'description' => 'Itombwe, Luhwinja, Burhinyi, Wamuzimu'],
                        ['province' => 'Sud-Kivu', 'name' => 'Kabare', 'description' => 'Nindja, Mudake, Katana, Mumosho'],
                        ['province' => 'Sud-Kivu', 'name' => 'Kalehe', 'description' => 'Minova, Kalonge, Kalehe, Bunyakiri'],
                        ['province' => 'Sud-Kivu', 'name' => 'Shabunda', 'description' => 'Bamuguba South and North, Baliga'],
                        ['province' => 'Nord-Kivu', 'name' => 'Goma', 'description' => 'Goma city'],
                        ['province' => 'Nord-Kivu', 'name' => 'Karisimbi', 'description' => 'Karisimbi city'],
                        ['province' => 'Nord-Kivu', 'name' => 'Nyiragongo', 'description' => 'Nyiragongo'],
                        ['province' => 'Nord-Kivu', 'name' => 'Masisi', 'description' => 'Sake'],
                        ['province' => 'Nord-Kivu', 'name' => 'Walikale', 'description' => 'Walikale centre'],
                        ['province' => 'Nord-Kivu', 'name' => 'Lubero', 'description' => 'Beni and Butembo'],
                    ],
                ],
                // Cartes « Vision » et « Mission » : contenu riche, sans titre
                // dans la valeur (les libellés des cartes restent des éléments
                // d'interface dans la vue).
                'vision' => [
                    'fr' => '<p>Renouer le lien entre le développement technologique et les besoins exprimés par les populations les plus défavorisées de la RD Congo, par l\'aménagement des territoires urbains et ruraux et la réalisation de projets sociaux.</p>',
                    'en' => '<p>Reconnect technological development with the needs expressed by the most disadvantaged people in DR Congo, through urban and rural land planning and social projects.</p>',
                ],
                'mission' => [
                    'fr' => '<p>Apporter notre savoir-faire aux personnes, ONG et entreprises de notre rayon d\'action pour promouvoir le développement socio-économique et technique : agriculture, santé, éducation, eau, hygiène et assainissement, protection, genre, environnement et réinsertion des personnes vulnérables, déplacées, retournées ou handicapées.</p>',
                    'en' => '<p>Bring our know-how to people, NGOs and businesses in our area of action to promote socio-economic and technical development: agriculture, health, education, water, sanitation and hygiene, protection, gender, environment and the reintegration of vulnerable, displaced, returning or disabled people.</p>',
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

                'competences' => [
                    'fr' => [
                        ['titre' => 'Gestion administrative et financière', 'detail' => 'PNUD COMREC, Uvira · 2008'],
                        ['titre' => 'Gestion de projet', 'detail' => 'Pooled Fund Kinshasa, Uvira · 2009'],
                        ['titre' => 'GPS et smartphones pour la collecte de données', 'detail' => 'Session de formation'],
                        ['titre' => 'Renforcement des capacités des organisations de la société civile', 'detail' => 'Sensibilisation et formation'],
                        ['titre' => 'Ateliers SAFE', 'detail' => 'Kigali (Rwanda) · 2016 — Nairobi (Kenya) · 2017'],
                    ],
                    'en' => [
                        ['titre' => 'Administrative and financial management', 'detail' => 'PNUD COMREC, Uvira · 2008'],
                        ['titre' => 'Project management', 'detail' => 'Pooled Fund Kinshasa, Uvira · 2009'],
                        ['titre' => 'GPS and smartphones for data collection', 'detail' => 'Training session'],
                        ['titre' => 'Capacity building for civil society organisations', 'detail' => 'Awareness and training'],
                        ['titre' => 'SAFE workshops', 'detail' => 'Kigali (Rwanda) · 2016 — Nairobi (Kenya) · 2017'],
                    ],
                ],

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
