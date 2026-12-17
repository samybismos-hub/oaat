<?php

namespace Tests\Feature;

use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Filet anti-régression de la règle §5 : aucun texte éditorial de repli dans
 * les vues. Sur une base telle que la migration la laisse (squelette seul,
 * aucun import), les pages ne doivent afficher que des données — jamais une
 * phrase inventée, un nom propre ou une adresse e-mail codés en dur.
 */
class NoEditorialFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_accueil_n_affiche_aucune_meta_de_repli(): void
    {
        // Ancien repli de `pages/home.blade.php` (description SEO inventée).
        $this->get('/fr')->assertOk()->assertDontSee('ONG interafricaine active');
    }

    public function test_la_page_documents_n_affiche_aucune_adresse_email_codee_en_dur(): void
    {
        $this->get('/fr/documents')->assertOk()
            ->assertDontSee('oaatrdc2000@gmail.com')
            ->assertDontSee('contact@oaat.cd');
    }

    public function test_l_accueil_ne_rend_aucune_citation_de_fondateur_inventee(): void
    {
        TeamMember::query()->delete();

        $this->get('/fr')->assertOk()->assertDontSee('Pour que le développement soit local');
    }
}
