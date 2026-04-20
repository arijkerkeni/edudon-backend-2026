<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE dons MODIFY COLUMN status ENUM(
            'pending',
            'confirmed',
            'assigned',
            'en_transit',
            'livre',
            'recu',
            'probleme',
            'cancelled'
        ) DEFAULT 'pending'");
    }

    public function down()
    {
        DB::statement("ALTER TABLE dons MODIFY COLUMN status ENUM(
            'pending',
            'en_attente',
            'en_cours',
            'livre',
            'recu',
            'probleme',
            'confirmed',
            'cancelled'
        ) DEFAULT 'pending'");
    }
};