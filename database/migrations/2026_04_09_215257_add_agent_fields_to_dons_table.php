<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; // 👈 Ajoute ceci

return new class extends Migration
{
    public function up(): void
    {
        // ✅ Modifier l'enum avec du SQL brut
        DB::statement("ALTER TABLE dons MODIFY COLUMN status ENUM(
            'pending',
            'en_attente',
            'en_cours',
            'livre',
            'recu',
            'probleme',
            'confirmed',
            'cancelled'
        ) NOT NULL DEFAULT 'pending'");

        Schema::table('dons', function (Blueprint $table) {
            $table->foreignId('agent_id')
                  ->nullable()
                  ->after('publication_id')
                  ->constrained('users')
                  ->nullOnDelete();

            $table->string('qr_token', 64)
                  ->nullable()
                  ->unique()
                  ->after('message');

            $table->timestamp('collected_at')->nullable()->after('qr_token');
            $table->timestamp('delivered_at')->nullable()->after('collected_at');
            $table->timestamp('received_at')->nullable()->after('delivered_at');
            $table->text('probleme_details')->nullable()->after('received_at');
        });
    }

    public function down(): void
    {
        // ✅ Remettre l'ancien enum en SQL brut aussi
        DB::statement("ALTER TABLE dons MODIFY COLUMN status ENUM(
            'pending',
            'confirmed',
            'cancelled'
        ) NOT NULL DEFAULT 'pending'");

        Schema::table('dons', function (Blueprint $table) {
            $table->dropForeign(['agent_id']);
            $table->dropColumn([
                'agent_id',
                'qr_token',
                'collected_at',
                'delivered_at',
                'received_at',
                'probleme_details',
            ]);
        });
    }
};