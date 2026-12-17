<?php

namespace App\Http\Controllers\Public;

use App\Models\Domain;
use App\Models\Page;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Support\Carbon;

/**
 * OrganisationController — Page "Notre organisation".
 *
 * Rassemble les données de la page slug='organisation',
 * du fondateur, des chiffres clés, de la timeline et des
 * reconnaissances officielles extraites du body CMS.
 */
class OrganisationController
{
    public function index(string $locale): mixed
    {
        // ─── 1. Page CMS "organisation" ──────────────────────────
        $pageOrganisation = Page::query()
            ->where('slug', 'organisation')
            ->firstOrFail();

        // ─── 2. Paramètres généraux du site ──────────────────────
        $settings = Setting::current();

        // ─── 3. Fondateur (premier membre marqué comme fondateur) ─
        $founder = TeamMember::query()
            ->where('is_founder', true)
            ->first();

        // ─── 4. Années d'activité (calculée depuis la fondation) ─
        $yearsOfActivity = (int) now()->diffInYears(config('oaat.founded_at', '1995-05-10'), true);

        // ─── 5. Total projets réalisés (publiés) ─────────────────
        $totalProjects = Project::query()
            ->published()
            ->count();

        // ─── 6. Nombre de domaines d'intervention ────────────────
        $domainCount = Domain::query()->count();

        // ─── 7. Timeline, reconnaissances et zones depuis les colonnes JSON ─
        $timeline = [];
        foreach ((array) $pageOrganisation->timelineFor($locale) as $item) {
            $timeline[] = [$item['year'] ?? '', $item['title'] ?? '', $item['description'] ?? ''];
        }

        $recognitions = [];
        foreach ((array) $pageOrganisation->recognitionsFor($locale) as $item) {
            $recognitions[] = [$item['title'] ?? '', $item['authority'] ?? '', $item['description'] ?? ''];
        }

        $zones = [];
        foreach ((array) $pageOrganisation->zonesFor($locale) as $item) {
            $province = trim((string) ($item['province'] ?? ''));

            // Une zone sans province ne peut pas être rattachée à un onglet :
            // on l'ignore plutôt que de créer un groupe au libellé vide.
            if ($province === '') {
                continue;
            }

            $zones[$province][] = [$item['name'] ?? '', $item['description'] ?? ''];
        }

        // ─── 8. Textes éditoriaux de la page (colonnes CMS) ─────
        // Aucun repli textuel dans la vue : si la colonne est vide, la section
        // correspondante n'est pas rendue du tout.
        $presentation = $pageOrganisation->bodyFor($locale);
        $vision = $pageOrganisation->visionFor($locale);
        $mission = $pageOrganisation->missionFor($locale);

        // ─── 9. Date de création (source unique : config/oaat.php) ──
        $foundedLabel = Carbon::parse(config('oaat.founded_at'))
            ->locale($locale)
            ->translatedFormat('j F Y');

        // ─── 10. Rendu de la vue ────────────────────────────────
        return view('pages.organisation', [
            'pageOrganisation' => $pageOrganisation,
            'settings' => $settings,
            'founder' => $founder,
            'yearsOfActivity' => $yearsOfActivity,
            'totalProjects' => $totalProjects,
            'domainCount' => $domainCount,
            'timeline' => $timeline,
            'recognitions' => $recognitions,
            'zones' => $zones,
            'presentation' => $presentation,
            'vision' => $vision,
            'mission' => $mission,
            'foundedLabel' => $foundedLabel,
            'locale' => $locale,
        ]);
    }
}
