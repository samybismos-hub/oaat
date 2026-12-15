<?php

namespace Database\Seeders;

use App\Models\Domain;
use Illuminate\Database\Seeder;

class DomainSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $domains = [
            [
                'slug' => 'sante',
                'name' => ['fr' => 'Santé', 'en' => 'Health'],
                'objectives' => [
                    'fr' => 'Améliorer l\'accès aux soins de santé des populations de l\'Est de la RD Congo.',
                    'en' => 'Improve access to healthcare for populations in eastern DR Congo.',
                ],
                'activities' => [
                    'fr' => 'Réhabilitation des infrastructures médicales et sanitaires ; fourniture de matériels et d\'intrants médicaux ; formation des personnels soignants.',
                    'en' => 'Rehabilitation of medical and health facilities; supply of medical equipment and inputs; training of care staff.',
                ],
                'icon' => 'heart-pulse',
                'intro' => [
                    'fr' => 'Réhabilitation de centres de santé, fourniture de matériel médical, formation du personnel soignant.',
                    'en' => 'Rehabilitation of health centres, supply of medical equipment, and training of care staff.',
                ],
                'interventions' => [
                    'fr' => [
                        'Réhabilitation d’infrastructures médicales et sanitaires',
                        'Fourniture de matériels et d’intrants médicaux',
                        'Formation des personnels soignants',
                    ],
                    'en' => [
                        'Rehabilitation of medical and health infrastructure',
                        'Supply of medical equipment and inputs',
                        'Training of care staff',
                    ],
                ],
                'formations' => [
                    'fr' => [],
                    'en' => [],
                ],
                // Corps « Notre action » (HTML du RichEditor) + référencement SEO.
                'body' => [
                    'fr' => '<p>L’OAAT œuvre pour améliorer l’accès aux soins de santé des populations de l’Est de la République démocratique du Congo. L’organisation réhabilite des infrastructures médicales et sanitaires, fournit du matériel et des intrants médicaux et forme les personnels soignants.</p><p>Ces actions sont menées au plus près des centres de santé, afin que les populations disposent d’équipements fonctionnels et de personnels qualifiés.</p>',
                    'en' => '<p>OAAT works to improve access to healthcare for populations in eastern DR Congo. The organisation rehabilitates medical and health infrastructure, supplies medical equipment and inputs, and trains care staff.</p><p>These actions are carried out as close as possible to health centres, so that communities have functional facilities and qualified staff.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Santé — Domaines d’intervention — OAAT',
                    'en' => 'Health — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Réhabilitation de centres de santé, fourniture de matériel et d’intrants médicaux et formation du personnel soignant à l’Est de la RD Congo.',
                    'en' => 'Rehabilitation of health centres, supply of medical equipment and inputs, and training of care staff in eastern DR Congo.',
                ],
                'position' => 1,
            ],
            [
                'slug' => 'securite-alimentaire',
                'name' => ['fr' => 'Sécurité alimentaire', 'en' => 'Food security'],
                'objectives' => [
                    'fr' => 'Garantir la sécurité alimentaire des ménages agricoles et des populations vulnérables de l\'Est de la RD Congo.',
                    'en' => 'Ensure food security for farming households and vulnerable populations in eastern DR Congo.',
                ],
                'activities' => [
                    'fr' => 'Renforcement technique et accompagnement des ménages agricoles ; assistance alimentaire des ménages déplacés, retournés et familles d\'accueil ; distribution de kits agricoles d\'urgence (semences, outils aratoires) ; vulgarisation des méthodes culturales ; drainage de marais ; accès juste et équitable à la terre ; cohabitation pacifique ; appui en AGR.',
                    'en' => 'Technical capacity building and support for farming households; food assistance for displaced households, returnees, and host families; distribution of emergency agricultural kits (seeds, farming tools); dissemination of farming techniques; swamp drainage; fair and equitable access to land; peaceful coexistence; support for income-generating activities.',
                ],
                'icon' => 'wheat-awn',
                'intro' => [
                    'fr' => 'Kits agricoles, drainage de marais, appui aux ménages déplacés et activités génératrices de revenus.',
                    'en' => 'Agricultural kits, swamp drainage, support to displaced households, and income-generating activities.',
                ],
                'interventions' => [
                    'fr' => [
                        'Renforcement technique et accompagnement des ménages agricoles',
                        'Assistance alimentaire aux ménages déplacés, retournés et aux familles d’accueil',
                        'Distribution de kits agricoles d’urgence (semences et outils aratoires)',
                        'Vulgarisation des méthodes culturales et encadrement des agriculteurs',
                        'Drainage de marais',
                        'Gestion et accès à la terre justes et équitables',
                        'Cohabitation pacifique dans nos rayons d’action',
                        'Appui aux activités génératrices de revenus (AGR)',
                    ],
                    'en' => [
                        'Technical support and accompaniment of farming households',
                        'Food assistance to displaced and returnee households and host families',
                        'Distribution of emergency agricultural kits (seeds and hand tools)',
                        'Promotion of farming practices and farmer coaching',
                        'Swamp drainage',
                        'Fair and equitable land management and access',
                        'Peaceful coexistence in our areas of operation',
                        'Support to income-generating activities (IGA)',
                    ],
                ],
                'formations' => [
                    'fr' => [
                        'Collecte des données de prix des denrées alimentaires, avec le PAM et le ministère de l’Agriculture',
                    ],
                    'en' => [
                        'Collection of food commodity price data, with WFP and the Ministry of Agriculture',
                    ],
                ],
                'body' => [
                    'fr' => '<p>L’OAAT accompagne les ménages agricoles et les populations vulnérables de l’Est de la RD Congo pour garantir leur sécurité alimentaire. L’organisation distribue des kits agricoles d’urgence, encadre techniquement les producteurs et soutient les activités génératrices de revenus.</p><p>Elle intervient également auprès des ménages déplacés, retournés et des familles d’accueil, et travaille sur le drainage des marais, l’accès équitable à la terre et la cohabitation pacifique dans ses rayons d’action.</p>',
                    'en' => '<p>OAAT supports farming households and vulnerable populations in eastern DR Congo to ensure their food security. The organisation distributes emergency agricultural kits, provides technical coaching to producers, and supports income-generating activities.</p><p>It also assists displaced and returnee households and host families, and works on swamp drainage, fair access to land, and peaceful coexistence in its areas of operation.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Sécurité alimentaire — Domaines d’intervention — OAAT',
                    'en' => 'Food security — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Kits agricoles d’urgence, drainage de marais, accompagnement des ménages agricoles et appui aux activités génératrices de revenus à l’Est de la RD Congo.',
                    'en' => 'Emergency agricultural kits, swamp drainage, support to farming households, and income-generating activities in eastern DR Congo.',
                ],
                'position' => 2,
            ],
            [
                'slug' => 'logistique',
                'name' => ['fr' => 'Logistique', 'en' => 'Logistics'],
                'objectives' => [
                    'fr' => 'Assurer la logistique des activités de l\'ONG.',
                    'en' => 'Ensure the logistics of the NGO\'s activities.',
                ],
                'activities' => [
                    'fr' => 'Réhabilitation des infrastructures de base ; aménagement des routes de desserte agricole (ponts, passages sous route, dalots) ; création et curage des canalisations et saignées ; construction/réhabilitation des infrastructures publiques et sociales.',
                    'en' => 'Rehabilitation of basic infrastructure; development of agricultural access roads (bridges, underpasses, culverts); creation and cleaning of channels and drains; construction/rehabilitation of public and social infrastructure.',
                ],
                'icon' => 'truck',
                'intro' => [
                    'fr' => 'Routes de desserte agricole, ponts, dalots et infrastructures publiques et sociales.',
                    'en' => 'Farm access roads, bridges, culverts, and public and social infrastructure.',
                ],
                'interventions' => [
                    'fr' => [
                        'Réhabilitation des infrastructures de base',
                        'Aménagement des routes de desserte agricole : ponts, passages sous route, dalots',
                        'Création et curage de canalisations et de saignées',
                        'Construction et réhabilitation d’infrastructures publiques et sociales',
                    ],
                    'en' => [
                        'Rehabilitation of basic infrastructure',
                        'Development of farm access roads: bridges, underpasses, culverts',
                        'Creation and cleaning of channels and drains',
                        'Construction and rehabilitation of public and social infrastructure',
                    ],
                ],
                'formations' => [
                    'fr' => [],
                    'en' => [],
                ],
                'body' => [
                    'fr' => '<p>Le domaine Logistique assure la mobilité et l’accès aux services de base dans les zones d’intervention de l’OAAT. L’organisation réhabilite des infrastructures de base et aménage des routes de desserte agricole, avec leurs ponts, passages sous route et dalots.</p><p>Elle crée et cure également des canalisations et des saignées, et construit ou réhabilite des infrastructures publiques et sociales.</p>',
                    'en' => '<p>The Logistics area ensures mobility and access to basic services in OAAT’s areas of operation. The organisation rehabilitates basic infrastructure and develops farm-access roads, including bridges, underpasses, and culverts.</p><p>It also creates and cleans channels and drains, and builds or rehabilitates public and social infrastructure.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Logistique — Domaines d’intervention — OAAT',
                    'en' => 'Logistics — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Routes de desserte agricole, ponts, dalots, curage de canalisations et réhabilitation d’infrastructures publiques et sociales à l’Est de la RD Congo.',
                    'en' => 'Farm-access roads, bridges, culverts, drain cleaning, and rehabilitation of public and social infrastructure in eastern DR Congo.',
                ],
                'position' => 3,
            ],
            [
                'slug' => 'education',
                'name' => ['fr' => 'Éducation', 'en' => 'Education'],
                'objectives' => [
                    'fr' => 'Améliorer l\'accès à l\'éducation des populations de l\'Est de la RD Congo.',
                    'en' => 'Improve access to education for populations in eastern DR Congo.',
                ],
                'activities' => [
                    'fr' => 'Construction et réhabilitation des infrastructures scolaires ; fourniture d\'équipements et de kits scolaires ; formation des enseignants.',
                    'en' => 'Construction and rehabilitation of school infrastructure; provision of equipment and school kits;',
                ],
                'icon' => 'graduation-cap',
                'intro' => [
                    'fr' => 'Construction d’écoles, équipements, kits scolaires et formation des enseignants.',
                    'en' => 'Construction of schools, equipment, school kits, and teacher training.',
                ],
                'interventions' => [
                    'fr' => [
                        'Construction et réhabilitation d’infrastructures scolaires',
                        'Fourniture d’équipements et de kits scolaires',
                        'Formation des enseignants',
                    ],
                    'en' => [
                        'Construction and rehabilitation of school infrastructure',
                        'Supply of school equipment and kits',
                        'Teacher training',
                    ],
                ],
                'formations' => [
                    'fr' => [
                        'Normes INEE : éducation en situation d’urgence (atelier de formation)',
                    ],
                    'en' => [
                        'INEE standards: education in emergencies (training workshop)',
                    ],
                ],
                'body' => [
                    'fr' => '<p>L’OAAT améliore l’accès à l’éducation des populations de l’Est de la RD Congo. L’organisation construit et réhabilite des infrastructures scolaires, fournit des équipements et des kits scolaires et forme les enseignants.</p><p>Le renforcement des compétences des enseignants complète ces investissements afin de garantir la qualité de l’apprentissage dans les écoles soutenues.</p>',
                    'en' => '<p>OAAT improves access to education for populations in eastern DR Congo. The organisation builds and rehabilitates school infrastructure, provides equipment and school kits, and trains teachers.</p><p>Building teachers’ skills complements these investments to ensure the quality of learning in the supported schools.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Éducation — Domaines d’intervention — OAAT',
                    'en' => 'Education — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Construction d’écoles, équipements et kits scolaires, formation des enseignants et normes INEE pour l’éducation en situation d’urgence.',
                    'en' => 'Construction of schools, school equipment and kits, teacher training, and INEE standards for education in emergencies.',
                ],
                'position' => 4,
            ],
            [
                'slug' => 'wash',
                'name' => ['fr' => 'Eau, hygiène et assainissement', 'en' => 'WASH'],
                'objectives' => [
                    'fr' => 'Améliorer les conditions d\'hygiène et d\'assainissement dans les communautés ciblées.',
                    'en' => 'Improve hygiene and sanitation conditions in target communities.',
                ],
                'activities' => [
                    'fr' => 'Étude et conception des projets hydrauliques ; adduction d\'eau ; captage de sources ; forages de puits ; construction de latrines publiques et familiales ; sensibilisation à l\'eau, l\'hygiène et l\'assainissement.',
                    'en' => 'Study and design of hydraulic projects; water supply; spring capture; well drilling; construction of public and family latrines; awareness on water, hygiene, and sanitation.',
                ],
                'icon' => 'droplet',
                'intro' => [
                    'fr' => 'Adduction d’eau, captage de sources, forages, latrines et sensibilisation à l’hygiène.',
                    'en' => 'Drinking water supply, spring capture, boreholes, latrines, and hygiene awareness.',
                ],
                'interventions' => [
                    'fr' => [
                        'Étude et conception de projets hydrauliques',
                        'Adduction d’eau et captage de sources',
                        'Forage de puits',
                        'Construction de latrines publiques et familiales',
                        'Sensibilisation à l’eau, à l’hygiène et à l’assainissement',
                    ],
                    'en' => [
                        'Design and study of water projects',
                        'Drinking water supply and spring capture',
                        'Well drilling',
                        'Construction of public and household latrines',
                        'Sensitisation on water, hygiene, and sanitation',
                    ],
                ],
                'formations' => [
                    'fr' => [
                        'Atelier de l’UNICEF sur les 5 engagements du cluster WASH pour la sécurité et la dignité des filles, garçons, femmes et hommes',
                    ],
                    'en' => [
                        'UNICEF workshop on the 5 WASH cluster engagements for the safety and dignity of girls, boys, women, and men',
                    ],
                ],
                'body' => [
                    'fr' => '<p>L’OAAT améliore les conditions d’hygiène et d’assainissement dans les communautés ciblées. Ses équipes étudient et conçoivent des projets hydrauliques, réalisent des adductions d’eau et des captages de sources, forent des puits et construisent des latrines publiques et familiales.</p><p>Chaque ouvrage est accompagné d’actions de sensibilisation à l’eau, à l’hygiène et à l’assainissement.</p>',
                    'en' => '<p>OAAT improves hygiene and sanitation conditions in target communities. Its teams study and design water projects, build water supply systems and spring catchments, drill wells, and construct public and household latrines.</p><p>Every facility is accompanied by awareness-raising on water, hygiene, and sanitation.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Eau, hygiène et assainissement — Domaines d’intervention — OAAT',
                    'en' => 'WASH — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Adduction d’eau, captage de sources, forages, latrines publiques et familiales et sensibilisation à l’hygiène dans les communautés ciblées.',
                    'en' => 'Water supply, spring capture, boreholes, public and household latrines, and hygiene awareness in target communities.',
                ],
                'position' => 5,
            ],
            [
                'slug' => 'genre',
                'name' => ['fr' => 'Genre', 'en' => 'Gender'],
                'objectives' => [
                    'fr' => 'Promouvoir l\'égalité des sexes et l\'autonomisation des femmes dans les communautés ciblées.',
                    'en' => 'Promote gender equality and women\'s empowerment in target communities.',
                ],
                'activities' => [
                    'fr' => 'Sensibilisation sur l\'intégration du genre et le respect de l\'équité et de l\'égalité de sexe et de chance pour homme, femme, fille et garçon dans tous les secteurs d\'intervention.',
                    'en' => 'Awareness on gender integration and respect for equity and equality of sex and opportunity for men, women, girls, and boys in all sectors of intervention.',
                ],
                'icon' => 'venus',
                'intro' => [
                    'fr' => 'Équité, égalité de sexe et de chances pour les femmes, hommes, filles et garçons.',
                    'en' => 'Equity, equality of sex and opportunity for women, men, girls, and boys.',
                ],
                'interventions' => [
                    'fr' => [
                        'Sensibilisation à l’intégration du genre et au respect de l’équité',
                        'Égalité de sexe et de chances pour hommes, femmes, filles et garçons dans tous les secteurs',
                    ],
                    'en' => [
                        'Awareness on gender mainstreaming and respect for equity',
                        'Equality of sex and opportunity for men, women, girls, and boys in all sectors',
                    ],
                ],
                'formations' => [
                    'fr' => [
                        'Formation en genre par le HCR, à Bukavu',
                        'Outils d’intégration du genre : analyse de genre, cadre ADAPT, AGIR et Gender Marker',
                        'Premier atelier d’appui aux points focaux genre au Sud-Kivu, avec ICCO et OCHA',
                    ],
                    'en' => [
                        'Gender training by UNHCR, in Bukavu',
                        'Gender mainstreaming tools: gender analysis, ADAPT framework, AGIR, and Gender Marker',
                        'First support workshop for gender focal points in South Kivu, with ICCO and OCHA',
                    ],
                ],
                'body' => [
                    'fr' => '<p>L’OAAT promeut l’égalité des sexes et l’autonomisation des femmes dans les communautés ciblées. L’organisation sensibilise à l’intégration du genre et au respect de l’équité, et défend l’égalité de chances pour les hommes, les femmes, les filles et les garçons dans tous ses secteurs d’intervention.</p>',
                    'en' => '<p>OAAT promotes gender equality and women’s empowerment in target communities. The organisation raises awareness on gender mainstreaming and respect for equity, and advocates equal opportunity for men, women, girls, and boys across all its sectors of intervention.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Genre — Domaines d’intervention — OAAT',
                    'en' => 'Gender — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Équité et égalité de sexe et de chances pour les femmes, les hommes, les filles et les garçons dans tous les secteurs d’intervention de l’OAAT.',
                    'en' => 'Equity and equality of sex and opportunity for women, men, girls, and boys across all of OAAT’s sectors of intervention.',
                ],
                'position' => 6,
            ],
            [
                'slug' => 'protection',
                'name' => ['fr' => 'Protection', 'en' => 'Protection'],
                'objectives' => [
                    'fr' => 'Assurer la protection des populations vulnérables dans les communautés ciblées.',
                    'en' => 'Ensure the protection of vulnerable populations in target communities.',
                ],
                'activities' => [
                    'fr' => 'Promotion des droits de la femme et de l\'enfant ; bonne gouvernance ; lutte contre les viols, violences sexuelles et VBG ; lutte contre les IST/VIH-SIDA ; réinsertion socio-économique des personnes vulnérables, déplacées, retournées et vivant avec handicap.',
                    'en' => 'Promotion of women\'s and children\'s rights; good governance ; fight against rape, sexual violence, and GBV; fight against STIs/HIV/AIDS; socio-economic reintegration of vulnerable people, displaced persons, returnees, and people living with disabilities.',
                ],
                'icon' => 'shield-halved',
                'intro' => [
                    'fr' => 'Droits de la femme et de l’enfant, lutte contre les violences basées sur le genre, réinsertion des personnes vulnérables.',
                    'en' => 'Women’s and children’s rights, fight against gender-based violence, reintegration of vulnerable people.',
                ],
                'interventions' => [
                    'fr' => [
                        'Promotion des droits de la femme et de l’enfant',
                        'Bonne gouvernance',
                        'Lutte contre les viols et violences sexuelles et les violences basées sur le genre',
                        'Lutte contre les IST et le VIH/SIDA',
                        'Réinsertion socio-économique des personnes vulnérables, déplacées et retournées',
                        'Réinsertion des personnes vivant avec un handicap',
                    ],
                    'en' => [
                        'Promotion of women’s and children’s rights',
                        'Good governance',
                        'Fight against rape, sexual violence, and gender-based violence',
                        'Fight against STIs and HIV/AIDS',
                        'Socio-economic reintegration of vulnerable, displaced, and returnee people',
                        'Reintegration of people living with disabilities',
                    ],
                ],
                'formations' => [
                    'fr' => [
                        'Management sensible aux conflits',
                        'Aide humanitaire d’urgence et sensibilité aux conflits',
                    ],
                    'en' => [
                        'Conflict-sensitive management',
                        'Emergency humanitarian aid and conflict sensitivity',
                    ],
                ],
                'body' => [
                    'fr' => '<p>L’OAAT assure la protection des populations vulnérables des communautés ciblées. Elle promeut les droits de la femme et de l’enfant, lutte contre les viols, les violences sexuelles et les violences basées sur le genre, ainsi que contre les IST et le VIH/SIDA.</p><p>Elle accompagne aussi la réinsertion socio-économique des personnes vulnérables, déplacées, retournées et vivant avec un handicap, dans une démarche de bonne gouvernance.</p>',
                    'en' => '<p>OAAT ensures the protection of vulnerable populations in target communities. It promotes women’s and children’s rights and fights rape, sexual violence and gender-based violence, as well as STIs and HIV/AIDS.</p><p>It also supports the socio-economic reintegration of vulnerable, displaced and returnee people as well as people living with disabilities, within a good-governance approach.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Protection — Domaines d’intervention — OAAT',
                    'en' => 'Protection — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Droits de la femme et de l’enfant, lutte contre les violences basées sur le genre, les IST et le VIH/SIDA, et réinsertion des personnes vulnérables.',
                    'en' => 'Women’s and children’s rights, fight against gender-based violence, STIs and HIV/AIDS, and reintegration of vulnerable people.',
                ],
                'position' => 7,
            ],
            [
                'slug' => 'environnement',
                'name' => ['fr' => 'Environnement', 'en' => 'Environment'],
                'objectives' => [
                    'fr' => 'Promouvoir la protection de l\'environnement et la gestion durable des ressources naturelles dans les communautés ciblées.',
                    'en' => 'Promote environmental protection and sustainable management of natural resources in target communities.',
                ],
                'activities' => [
                    'fr' => 'Sensibilisation au droit de l\'environnement et à la résolution 1325 de l\'ONU ; protection des forêts et de la biodiversité ; lutte contre le changement climatique ; promotion des énergies renouvelables ; reboisements ; fabrication de briquettes et pavés à partir des déchets ménagers ; biodigesteurs et engrais biologique.',
                    'en' => 'Awareness on environmental law and UN Resolution 1325; forest and biodiversity protection; fight against climate change; promotion of renewable energy; reforestation; production of briquettes and paving stones from household waste; biodigesters and organic fertilizers.',
                ],
                'icon' => 'leaf',
                'intro' => [
                    'fr' => 'Reboisement, énergies renouvelables, biodigesteurs, briquettes issues de déchets ménagers.',
                    'en' => 'Reforestation, renewable energy, biodigesters, and briquettes made from household waste.',
                ],
                'interventions' => [
                    'fr' => [
                        'Sensibilisation au droit de l’environnement et à la résolution 1325 de l’ONU',
                        'Protection de l’environnement, des forêts et de la biodiversité',
                        'Lutte contre le changement climatique',
                        'Promotion des énergies renouvelables et alternatives',
                        'Reboisement',
                        'Briquettes à partir de déchets ménagers et fabrication de pavés',
                        'Biodigesteurs et production d’engrais biologique',
                    ],
                    'en' => [
                        'Awareness on environmental law and UN Resolution 1325',
                        'Protection of the environment, forests, and biodiversity',
                        'Fight against climate change',
                        'Promotion of renewable and alternative energies',
                        'Reforestation',
                        'Briquettes from household waste and production of paving stones',
                        'Biodigesters and production of organic fertiliser',
                    ],
                ],
                'formations' => [
                    'fr' => [
                        'Forum sur la séquestration du carbone et le changement climatique, à Kigali (Rwanda), 2016 — IPBS, NAMA Facility, UNFCCC',
                    ],
                    'en' => [
                        'Forum on carbon sequestration and climate change, in Kigali (Rwanda), 2016 — IPBS, NAMA Facility, UNFCCC',
                    ],
                ],
                'body' => [
                    'fr' => '<p>L’OAAT promeut la protection de l’environnement et la gestion durable des ressources naturelles dans les communautés ciblées. Elle sensibilise au droit de l’environnement et à la résolution 1325 de l’ONU, protège les forêts et la biodiversité et lutte contre le changement climatique.</p><p>Elle encourage les énergies renouvelables, le reboisement, la fabrication de briquettes et de pavés à partir des déchets ménagers, ainsi que les biodigesteurs et la production d’engrais biologique.</p>',
                    'en' => '<p>OAAT promotes environmental protection and the sustainable management of natural resources in target communities. It raises awareness on environmental law and UN Resolution 1325, protects forests and biodiversity, and fights climate change.</p><p>It promotes renewable energy, reforestation, the production of briquettes and paving stones from household waste, as well as biodigesters and organic fertiliser.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Environnement — Domaines d’intervention — OAAT',
                    'en' => 'Environment — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Reboisement, énergies renouvelables, biodigesteurs, briquettes et pavés issus des déchets ménagers, protection des forêts et de la biodiversité.',
                    'en' => 'Reforestation, renewable energy, biodigesters, briquettes and paving stones from household waste, forest and biodiversity protection.',
                ],
                'position' => 8,
            ],
            [
                'slug' => 'formation-professionnelle',
                'name' => ['fr' => 'Formation professionnelle', 'en' => 'Professional Training'],
                'objectives' => [
                    'fr' => 'Favoriser l\'accès à la formation professionnelle pour les populations ciblées.',
                    'en' => 'Promote access to professional training for target populations.',
                ],
                'activities' => [
                    'fr' => 'Formation en coupe-couture, maçonnerie, menuiserie, briqueterie, savonnerie et art culinaire.',
                    'en' => 'Training in sewing, masonry, carpentry, brickmaking, soap making, and culinary arts.',
                ],
                'icon' => 'screwdriver-wrench',
                'intro' => [
                    'fr' => 'Couture, maçonnerie, menuiserie, briqueterie, savonnerie et art culinaire.',
                    'en' => 'Sewing, masonry, carpentry, brick-making, soap-making, and culinary arts.',
                ],
                'interventions' => [
                    'fr' => [
                        'Coupe-couture',
                        'Maçonnerie',
                        'Menuiserie',
                        'Briqueterie',
                        'Savonnerie',
                        'Art culinaire',
                    ],
                    'en' => [
                        'Tailoring and sewing',
                        'Masonry',
                        'Carpentry',
                        'Brick-making',
                        'Soap-making',
                        'Culinary arts',
                    ],
                ],
                'formations' => [
                    'fr' => [],
                    'en' => [],
                ],
                'body' => [
                    'fr' => '<p>L’OAAT favorise l’accès à la formation professionnelle pour les populations ciblées, afin de soutenir leurs activités génératrices de revenus. Les formations dispensées couvrent la coupe-couture, la maçonnerie, la menuiserie, la briqueterie, la savonnerie et l’art culinaire.</p>',
                    'en' => '<p>OAAT promotes access to professional training for target populations, in support of their income-generating activities. The training courses cover tailoring and sewing, masonry, carpentry, brick-making, soap-making, and culinary arts.</p>',
                ],
                'meta_title' => [
                    'fr' => 'Formation professionnelle — Domaines d’intervention — OAAT',
                    'en' => 'Professional training — Areas of intervention — OAAT',
                ],
                'meta_description' => [
                    'fr' => 'Formation en coupe-couture, maçonnerie, menuiserie, briqueterie, savonnerie et art culinaire pour les populations de l’Est de la RD Congo.',
                    'en' => 'Training in tailoring, masonry, carpentry, brick-making, soap-making, and culinary arts for populations in eastern DR Congo.',
                ],
                'position' => 9,
            ],

        ];

        foreach ($domains as $domain) {
            Domain::updateOrCreate(['slug' => $domain['slug']], $domain);
        }
    }
}
