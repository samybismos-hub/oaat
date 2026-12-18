<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Contrôle d'accès au panneau /admin.
 *
 * Le comportement d'origine dépendait de `APP_ENV` : en local, tout compte
 * authentifié entrait ; ailleurs, plus personne. Depuis `User::canAccessPanel()`
 * la décision est la même partout : il faut le rôle Spatie d'administration.
 */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function adminRoleName(): string
    {
        return (string) config('oaat.admin_role', 'admin');
    }

    /**
     * Compte sans aucun rôle : créé directement, sans passer par la factory
     * (qui, elle, attribue systématiquement le rôle d'administration).
     */
    private function userWithoutRole(): User
    {
        return User::create([
            'name' => 'Visiteur',
            'email' => 'visiteur@oaat.test',
            'password' => Hash::make('mot-de-passe-de-test'),
        ]);
    }

    /**
     * Compte avec le rôle : c'est ce que produit la factory.
     */
    private function userWithRole(): User
    {
        return User::factory()->create(['email' => 'admin-test@oaat.test']);
    }

    public function test_un_invite_est_redirige_vers_la_page_de_connexion(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_un_utilisateur_authentifie_sans_role_est_refuse(): void
    {
        $this->actingAs($this->userWithoutRole())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_un_utilisateur_avec_le_role_admin_entre_dans_l_administration(): void
    {
        $this->actingAs($this->userWithRole())
            ->get('/admin')
            ->assertOk();
    }

    /**
     * Le bug initial figé : en production, un compte pourvu du rôle doit
     * entrer. On force l'environnement réel (instance ET config lue par les
     * middlewares) pour que le test ne puisse pas passer par accident.
     */
    public function test_l_acces_admin_fonctionne_en_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.env' => 'production']);

        $this->actingAs($this->userWithRole())
            ->get('/admin')
            ->assertOk();
    }

    public function test_can_access_panel_refuse_un_panel_etranger(): void
    {
        $user = $this->userWithRole();

        $this->assertTrue($user->canAccessPanel(Panel::make()->id('admin')));
        $this->assertFalse($user->canAccessPanel(Panel::make()->id('autre')));
    }

    public function test_le_role_admin_ne_depend_pas_de_l_environnement(): void
    {
        $user = $this->userWithRole();

        $this->assertTrue($user->hasRole($this->adminRoleName()));
        $this->assertTrue(Role::where('name', $this->adminRoleName())->exists());

        $this->app['env'] = 'production';
        config(['app.env' => 'production']);

        $this->assertTrue($user->hasRole($this->adminRoleName()));
    }
}
