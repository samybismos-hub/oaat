<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Vérifie le contrat JavaScript de la fiche domaine (oaat.js §30), migré de la
 * maquette domaine-logistique-v2.html.
 *
 * La vue pages.domaines-show n'existe pas encore : on ne teste donc pas le
 * rendu HTTP, mais on verrouille le contrat du script — le bloc §30 existe et
 * s'appuie sur les sélecteurs que la fiche servira (compteurs [data-c], liens
 * [data-href-fr], partage .sh, apparition des sections).
 */
class DomaineShowTest extends TestCase
{
    public function test_le_script_public_contient_le_moteur_de_la_fiche_domaine(): void
    {
        $js = file_get_contents(public_path('js/oaat.js'));

        $this->assertNotFalse($js, 'public/js/oaat.js est introuvable.');
        $this->assertStringContainsString('/* 30 Page domaine', $js);

        // Sélecteurs du contrat DOM de la fiche domaine.
        foreach (['[data-c]', '[data-href-fr]', '.sh', 'main > section:not(#top) > div'] as $needle) {
            $this->assertStringContainsString($needle, $js, "Le JS §30 ne référence pas : {$needle}");
        }

        // data-c est surchargé ailleurs (onglets <button>, cartes <article>) : exclus.
        $this->assertStringContainsString("!e.matches('button,article')", $js);

        // data-y = année sans séparateur ; sinon locale fr/en (toLocaleString).
        $this->assertStringContainsString('e.dataset.y!=null?String(n)', $js);
        $this->assertStringContainsString("n.toLocaleString(dmLoc())", $js);
    }
}
