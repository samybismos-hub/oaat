<?php

use App\Support\Pages\SystemPageProvisioner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Amorce les pages système manquantes (voir App\Support\Pages\SystemPages).
     *
     * Le provisioner écrit en `firstOrCreate()` : sur une base déjà en service,
     * cette migration ne touche à rien ; elle n'écrit que sur une base neuve.
     * C'est ce qui permet à `php artisan migrate` seul de produire un site dont
     * toutes les routes répondent, sans jamais écraser du contenu éditorial.
     */
    public function up(): void
    {
        app(SystemPageProvisioner::class)->provision();
    }

    /**
     * Aucune action, volontairement.
     *
     * Les pages système sont un invariant du site public : leurs adresses sont
     * câblées dans les routes, la navigation et les données structurées. Un
     * rollback ne doit donc jamais supprimer une page ni son contenu.
     */
    public function down(): void
    {
        //
    }
};
