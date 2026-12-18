<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Dernière requête de l'utilisateur (mise à jour au plus une fois par minute) : « En ligne » / dernière activité.
            $table->timestamp('derniere_activite_at')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('derniere_activite_at');
        });
    }
};
