<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;  // ← AJOUTER

return new class extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin','directeur','donateur','association','agent')");
    }

    public function down()
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin','directeur','donateur','association')");
    }
};