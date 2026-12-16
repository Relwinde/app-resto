<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Format de papier du reçu de caisse : 58mm, 80mm (ticket actuel), a5 ou a4.
        Schema::table('boutiques', function (Blueprint $table) {
            $table->string('format_recu', 10)->default('80mm')->after('message_recu');
        });
    }

    public function down(): void
    {
        Schema::table('boutiques', fn (Blueprint $table) => $table->dropColumn('format_recu'));
    }
};
