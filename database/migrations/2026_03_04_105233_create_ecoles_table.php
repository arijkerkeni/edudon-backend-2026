<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('ecoles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('governorate_id')->constrained();
            $table->string('name', 200);
            $table->enum('type', ['primaire','college','lycee','universite','autre']);
            $table->text('address');
            $table->string('phone', 20)->nullable();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('document_path')->nullable();
            $table->integer('students_count')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ecoles');
    }
};