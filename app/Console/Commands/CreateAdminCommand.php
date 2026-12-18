<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

/**
 * Crée le compte d'administration réel (production comprise) ou réinitialise
 * son mot de passe.
 *
 * Remplace `AdminUserSeeder` hors développement, et `make:filament-user` en
 * toutes circonstances : cette dernière crée un compte sans le rôle Spatie,
 * donc un compte qui rebondit sur un 403.
 *
 * Garanties : e-mail normalisé et validé ; mot de passe jamais affiché, jamais
 * journalisé ; un compte existant n'est pas modifié sans `--reset-password` ;
 * l'affectation du rôle est idempotente.
 */
class CreateAdminCommand extends Command
{
    /**
     * Longueur minimale acceptée : un compte d'administration ne doit pas
     * pouvoir être protégé par six caractères.
     */
    private const MINIMUM_PASSWORD_LENGTH = 12;

    protected $signature = 'oaat:admin
                            {email? : Adresse e-mail du compte d\'administration}
                            {--name= : Nom affiché du compte (défaut : Admin)}
                            {--password= : Mot de passe (au moins '.self::MINIMUM_PASSWORD_LENGTH.' caractères)}
                            {--reset-password : Réinitialise le mot de passe d\'un compte existant}';

    protected $description = 'Crée le compte d\'administration ou réinitialise son mot de passe';

    public function handle(): int
    {
        $email = $this->resolveEmail();

        if ($email === null) {
            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($this->option('reset-password') && $existing === null) {
            $this->error("Aucun compte pour {$email} : rien à réinitialiser.");

            return self::FAILURE;
        }

        $password = null;

        if ($existing === null || $this->option('reset-password')) {
            $password = $this->resolvePassword();

            if ($password === null) {
                return self::FAILURE;
            }
        }

        $role = Role::findOrCreate(
            (string) config('oaat.admin_role', 'admin'),
            (string) config('auth.defaults.guard'),
        );

        if ($existing !== null) {
            if ($password !== null) {
                $existing->forceFill(['password' => $password])->save();
            }

            $existing->assignRole($role);

            $this->info($password === null
                ? "Compte existant conservé : {$email} (mot de passe inchangé, rôle « {$role->name} » confirmé)."
                : "Mot de passe réinitialisé pour {$email} (rôle « {$role->name} » confirmé).");

            return self::SUCCESS;
        }

        $user = User::create([
            'name' => (string) ($this->option('name') ?: 'Admin'),
            'email' => $email,
            'password' => $password, // converti en empreinte par le cast du modèle
        ]);

        $user->assignRole($role);

        $this->info("Compte créé : {$email}, rôle « {$role->name} ».");

        return self::SUCCESS;
    }

    /**
     * @return ?string adresse normalisée, ou null si absente/invalide
     */
    private function resolveEmail(): ?string
    {
        $email = $this->argument('email');

        if (! is_string($email) || trim($email) === '') {
            if (! $this->isInteractive()) {
                $this->error('Adresse e-mail requise hors interaction : php artisan oaat:admin contact@oaat.cd --password=…');

                return null;
            }

            $email = $this->ask("Adresse e-mail du compte d'administration");
        }

        $email = mb_strtolower(trim((string) $email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("Adresse e-mail invalide : {$email}.");

            return null;
        }

        return $email;
    }

    /**
     * Demande le mot de passe (avec confirmation) ou lit `--password`.
     * Toute erreur est explicite et ne contient jamais le secret saisi.
     */
    private function resolvePassword(): ?string
    {
        $password = (string) $this->option('password');

        if ($password === '') {
            if (! $this->isInteractive()) {
                $this->error('Mot de passe requis hors interaction : ajoutez --password=…');

                return null;
            }

            $password = (string) $this->secret('Mot de passe (au moins '.self::MINIMUM_PASSWORD_LENGTH.' caractères)');
            $confirmation = (string) $this->secret('Confirmez le mot de passe');

            if ($password !== $confirmation) {
                $this->error('Les deux saisies diffèrent : aucune écriture effectuée.');

                return null;
            }
        }

        if (mb_strlen($password) < self::MINIMUM_PASSWORD_LENGTH) {
            $this->error('Mot de passe trop court : '.self::MINIMUM_PASSWORD_LENGTH.' caractères minimum.');

            return null;
        }

        return $password;
    }

    private function isInteractive(): bool
    {
        return $this->input->isInteractive();
    }
}
