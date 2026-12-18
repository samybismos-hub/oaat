<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * `php artisan oaat:admin` : le seul moyen propre de créer le compte réel
 * (production comprise) et de changer son mot de passe sans messagerie.
 */
class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'contact@oaat.cd';

    private const PASSWORD = 'mot-de-passe-solide';

    public function test_la_commande_cree_le_compte_et_lui_donne_le_role(): void
    {
        $this->artisan('oaat:admin', [
            'email' => self::EMAIL,
            '--name' => 'Représentant national',
            '--password' => self::PASSWORD,
        ])->assertSuccessful();

        $user = User::where('email', self::EMAIL)->first();

        $this->assertNotNull($user);
        $this->assertSame('Représentant national', $user->name);
        $this->assertTrue($user->hasRole((string) config('oaat.admin_role', 'admin')));
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_la_commande_est_idempotente(): void
    {
        $this->artisan('oaat:admin', ['email' => self::EMAIL, '--password' => self::PASSWORD])->assertSuccessful();
        $this->artisan('oaat:admin', ['email' => self::EMAIL])->assertSuccessful();

        $this->assertSame(1, User::where('email', self::EMAIL)->count());
        $this->assertTrue(User::where('email', self::EMAIL)->first()->hasRole((string) config('oaat.admin_role', 'admin')));
    }

    public function test_un_compte_existant_n_est_pas_modifie_sans_reset_password(): void
    {
        $this->artisan('oaat:admin', ['email' => self::EMAIL, '--password' => self::PASSWORD])->assertSuccessful();

        $user = User::where('email', self::EMAIL)->first();
        $user->forceFill(['password' => 'empreinte-choisie-par-le-client'])->save();

        $this->artisan('oaat:admin', ['email' => self::EMAIL])->assertSuccessful();

        $this->assertTrue(Hash::check('empreinte-choisie-par-le-client', $user->password));
        $this->assertFalse(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_reset_password_ecrit_le_nouveau_mot_de_passe(): void
    {
        $this->artisan('oaat:admin', ['email' => self::EMAIL, '--password' => self::PASSWORD])->assertSuccessful();

        $newPassword = 'nouveau-mot-de-passe';

        $this->artisan('oaat:admin', [
            'email' => self::EMAIL,
            '--password' => $newPassword,
            '--reset-password' => true,
        ])->assertSuccessful();

        $this->assertTrue(Hash::check($newPassword, User::where('email', self::EMAIL)->first()->password));
    }

    public function test_un_mot_de_passe_trop_court_est_refuse(): void
    {
        $this->artisan('oaat:admin', ['email' => self::EMAIL, '--password' => 'court'])
            ->assertFailed();

        $this->assertSame(0, User::where('email', self::EMAIL)->count());
    }
}
