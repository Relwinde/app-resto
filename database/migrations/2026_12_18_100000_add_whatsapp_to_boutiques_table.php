<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Message WhatsApp de réapprovisionnement (null = modèle par défaut) et indicatif ajouté aux numéros locaux.
        Schema::table('boutiques', function (Blueprint $table) {
            $table->string('indicatif_telephone', 4)->default('226')->after('telephone_2');
            $table->text('message_whatsapp')->nullable()->after('message_recu');
        });
    }

    public function down(): void
    {
        Schema::table('boutiques', fn (Blueprint $table) => $table->dropColumn(['indicatif_telephone', 'message_whatsapp']));
    }
};
