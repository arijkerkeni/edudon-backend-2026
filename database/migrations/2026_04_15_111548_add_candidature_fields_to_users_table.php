<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cin')->nullable()->after('phone');
            $table->string('wilaya')->nullable()->after('cin');
            $table->text('motivation')->nullable()->after('wilaya');
            $table->boolean('must_change_password')->default(false)->after('motivation');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['cin', 'wilaya', 'motivation', 'must_change_password']);
        });
    }
};