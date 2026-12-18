<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Qui entre dans l'administration ?
     *
     * Filament appelle cette méthode dans tous les environnements dès que le
     * modèle implémente FilamentUser : elle remplace la bifurcation
     * « APP_ENV !== local » du middleware (qui laissait passer tout compte
     * authentifié en développement, et refusait tout le monde ailleurs).
     *
     * Le second argument de config() n'est pas décoratif : sans valeur par
     * défaut, `hasRole(null)` lève une erreur — donc un 500 sur /admin au lieu
     * d'un refus propre.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->hasRole(config('oaat.admin_role', 'admin'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
