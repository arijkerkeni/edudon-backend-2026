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
        Schema::create('dons', function (Blueprint $table) {
            
           $table->id();
        $table->foreignId('publication_id')->constrained('publications')->onDelete('cascade');
        $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // donateur
        $table->decimal('montant', 10, 2);
        $table->string('status')->default('en attente');
        $table->string('transaction_hash')->nullable();
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('dons');
    }
};
