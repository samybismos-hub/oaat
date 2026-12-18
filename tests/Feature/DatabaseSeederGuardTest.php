<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * `migrate --seed` en production est interdit : les seeders écrasent le
 * contenu du client (updateOrCreate) et créent un compte d'administration.
 *
 * Ce filet vérifie les deux moitiés de la règle : aucune donnée métier n'est
 * insérée, mais les pages système existent quand même — preuve que la
 * migration seule suffit à mettre le site debout.
 */
class DatabaseSeederGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_seeder_refuse_les_donnees_metier_en_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.env' => 'production']);

        $this->seed();

        $this->assertSame(0, Project::count());
        $this->assertSame(0, Partner::count());
        $this->assertSame(0, User::count());
    }

    public function test_les_pages_systeme_existent_sans_aucun_seeder(): void
    {
        $this->app['env'] = 'production';
        config(['app.env' => 'production']);

        $this->seed();

        $this->assertSame(count(Page::SYSTEM_SLUGS), Page::count());
    }
}
