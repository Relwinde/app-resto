<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** Comptabilité : une permission par écran (compte de résultat, trésorerie, créances et dettes, journal). */
    private const PERMISSIONS = [
        'Voir Compte de Résultat',
        'Voir Trésorerie',
        'Voir Créances et Dettes',
        'Voir Journal Comptable',
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $nom) {
            Permission::firstOrCreate(['name' => $nom, 'guard_name' => 'web']);
        }

        // Le gérant les reçoit, sans relancer les seeders.
        Role::where('name', 'gérant')->where('guard_name', 'web')->first()?->givePermissionTo(self::PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
