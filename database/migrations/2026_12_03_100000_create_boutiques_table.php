<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boutiques', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->string('slogan')->nullable();
            $table->string('adresse')->nullable();
            $table->string('ville')->nullable();
            $table->string('telephone', 50)->nullable();
            $table->string('telephone_2', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('ifu', 100)->nullable();
            $table->string('rccm', 100)->nullable();
            $table->string('message_recu')->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        // Valeurs actuellement écrites en dur : rien ne change visuellement.
        DB::table('boutiques')->insert([
            'nom'          => 'Le Sénévé',
            'slogan'       => 'Restaurant',
            'message_recu' => 'Merci de votre visite !',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Permission de paramétrage, donnée au gérant sans relancer les seeders.
        $permission = Permission::firstOrCreate(['name' => 'Gérer Paramètres', 'guard_name' => 'web']);
        Role::where('name', 'gérant')->where('guard_name', 'web')->first()?->givePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('boutiques');

        Permission::where('name', 'Gérer Paramètres')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
