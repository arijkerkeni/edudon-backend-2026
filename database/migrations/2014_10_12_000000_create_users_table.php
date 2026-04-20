<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name', 100);
    $table->string('email', 150)->unique();
    $table->string('password');
    $table->string('phone', 20)->nullable();
    $table->enum('role', ['super_admin','directeur','donateur','association'])
          ->default('donateur');
    $table->enum('status', ['pending','approved','rejected'])
          ->default('pending');
    $table->text('rejection_reason')->nullable();
    $table->string('avatar')->nullable();
    $table->string('locale', 5)->default('fr');
    $table->timestamp('email_verified_at')->nullable();
    $table->rememberToken();
    $table->timestamps();});

       
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
};
