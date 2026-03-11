<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('contenu');
            $table->enum('type', ['financier', 'materiel'])->default('financier');
            $table->enum('statut', ['en_attente', 'valide', 'refuse'])->default('en_attente');
            $table->decimal('montant_cible', 10, 2)->nullable();
            $table->decimal('montant_collecte', 10, 2)->default(0);
            $table->json('articles')->nullable();
            $table->foreignId('ecole_id')->constrained('ecoles')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('publications');
    }
};