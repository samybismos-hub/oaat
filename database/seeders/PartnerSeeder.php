<?php

namespace Database\Seeders;

use App\Models\Partner;
use Illuminate\Database\Seeder;

class PartnerSeeder extends Seeder
{
    /**
     * Bailleurs et partenaires de mise en œuvre cités dans le PDF de présentation OAAT.
     *
     * Les descriptions marquées "(à préciser)" ne sont pas documentées dans le PDF :
     * elles doivent être validées avec le client avant publication.
     */
    public function run(): void
    {
        $partners = [
            ['name' => 'PNUD', 'category'=>'un', 'description' => ['fr' => 'Programme des Nations Unies pour le Développement.', 'en' => 'United Nations Development Programme.']],
            ['name' => 'FAO', 'category'=>'un','description' => ['fr' => "Organisation des Nations Unies pour l'alimentation et l'agriculture.", 'en' => 'Food and Agriculture Organization of the United Nations.']],
            ['name' => 'UNICEF', 'category'=>'un','description' => ['fr' => "Fonds des Nations Unies pour l'enfance.", 'en' => "United Nations Children's Fund."]],
            ['name' => 'HCR', 'category'=>'un','description' => ['fr' => 'Haut-Commissariat des Nations Unies pour les réfugiés.', 'en' => 'United Nations High Commissioner for Refugees.']],
            ['name' => 'PAM', 'category'=>'un','description' => ['fr' => 'Programme alimentaire mondial.', 'en' => 'World Food Programme.']],
            ['name' => 'ECHO', 'category'=>'coop','description' => ['fr' => "Aide humanitaire de l'Union européenne.", 'en' => 'European Union humanitarian aid.']],
            ['name' => 'NAMA Facility', 'category'=>'fonds','description' => ['fr' => "Fonds de financement d'actions d'atténuation du changement climatique. (à préciser)", 'en' => 'Funding facility for climate change mitigation actions. (to be confirmed)']],
            ['name' => 'Pooled Fund', 'category'=>'fonds','description' => ['fr' => 'Fonds commun humanitaire. (à préciser)', 'en' => 'Common humanitarian pooled fund. (to be confirmed)']],
            ['name' => 'AVSI', 'category'=>'org','description' => ['fr' => 'ONG internationale de coopération et de développement.', 'en' => 'International cooperation and development NGO.']],
            ['name' => 'CECI', 'category'=>'org','description' => ['fr' => "Centre d'étude et de coopération internationale (ONG canadienne).", 'en' => 'Centre for International Studies and Cooperation (Canadian NGO).']],
            ['name' => 'Tearfund', 'category'=>'org','description' => ['fr' => 'ONG internationale de développement.', 'en' => 'International development NGO.']],
            ['name' => 'BDOM', 'category'=>'org','description' => ['fr' => 'Bureau diocésain des œuvres médicales.', 'en' => 'Diocesan Office of Medical Works.']],
            ['name' => 'Louvain Développement', 'category'=>'org','description' => ['fr' => 'ONG belge de développement.', 'en' => 'Belgian development NGO.']],
            ['name' => 'ATUNGA FIZI', 'category'=>'org','description' => ['fr' => 'Organisation locale partenaire dans le territoire de Fizi. (à préciser)', 'en' => 'Local partner organisation in Fizi territory. (to be confirmed)']],
            ['name' => 'BETING', 'category'=>'org','description' => ['fr' => "Partenaire intervenant notamment dans l'éducation. (à préciser)", 'en' => 'Partner involved notably in education. (to be confirmed)']],
            ['name' => 'IPBS', 'category'=>'fonds','description' => ['fr' => 'Partenaire cité pour le financement climat. (à préciser)', 'en' => 'Partner cited for climate financing. (to be confirmed)']],
            ['name' => 'COMRC', 'category'=>'org','description' => ['fr' => 'Programme du PNUD à Uvira (gestion administrative et financière, reconstruction). (à préciser)', 'en' => 'UNDP programme in Uvira (administrative and financial management, reconstruction). (to be confirmed)']],
            ['name' => 'USAID', 'category'=>'coop','description' => ['fr' => 'Agence des États-Unis pour le développement international.', 'en' => 'United States Agency for International Development.']],
            ['name' => 'BARAKA', 'category'=>'org','description' => ['fr' => 'Organisation partenaire citée pour l\'encadrement des jeunes. (à préciser)', 'en' => 'Partner organisation cited for youth mentoring. (to be confirmed)']],
            ['name' => 'EDAP', 'category'=>'org','description' => ['fr' => 'Partenaire cité pour la réhabilitation d\'écoles. (à préciser)', 'en' => 'Partner cited for school rehabilitation. (to be confirmed)']],
            ['name' => 'PICAG', 'category'=>'org','description' => ['fr' => 'Programme cité en appui aux riziculteurs. (à préciser)', 'en' => 'Programme cited in support of rice farmers. (to be confirmed)']],
            ['name' => 'SPES', 'category'=>'org','description' => ['fr' => 'Partenaire cité pour la scolarisation. (à préciser)', 'en' => 'Partner cited for schooling. (to be confirmed)']],
            ['name' => 'AVEB', 'category'=>'org','description' => ['fr' => 'Association burundaise partenaire. (à préciser)', 'en' => 'Burundian partner association. (to be confirmed)']],
            ['name' => 'MONUC', 'category'=>'un','description' => ['fr' => 'Mission de l\'Organisation des Nations Unies en RD Congo (désormais MONUSCO).', 'en' => 'United Nations Organization Mission in DR Congo (now MONUSCO).']],
            ['name' => 'EPSP', 'category'=>'pub','description' => ['fr' => 'Ministère de l\'Enseignement Primaire, Secondaire et Professionnel (EPSP).', 'en' => 'Ministry of Primary, Secondary and Professional Education (EPSP).']],
        ];

        foreach ($partners as $partner) {
            Partner::updateOrCreate(['name' => $partner['name']], $partner);
        }
    }
}
