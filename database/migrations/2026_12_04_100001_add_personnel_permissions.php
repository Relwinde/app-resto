<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'Voir Personnel', 'Créer Employé', 'Modifier Employé', 'Supprimer Employé',
        'Gérer Présences',
        'Voir Congés', 'Demander Congé', 'Traiter Congé',
        'Gérer Avances',
        'Voir Paies', 'Préparer Paie', 'Valider Paie', 'Payer Paie',
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $nom) {
            Permission::firstOrCreate(['name' => $nom, 'guard_name' => 'web']);
        }

        // Le gérant reçoit toutes les permissions du module, sans relancer les seeders.
        Role::where('name', 'gérant')->where('guard_name', 'web')->first()?->givePermissionTo(self::PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
