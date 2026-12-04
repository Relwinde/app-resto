<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Initier Projet  : projets, partenaires et dépenses de projet.
     * Facturer Projet : facture d'un projet et son règlement.
     */
    private const PERMISSIONS = ['Initier Projet', 'Facturer Projet'];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $nom) {
            Permission::firstOrCreate(['name' => $nom, 'guard_name' => 'web']);
        }

        // Le gérant reçoit les deux permissions, sans relancer les seeders.
        Role::where('name', 'gérant')->where('guard_name', 'web')->first()?->givePermissionTo(self::PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
