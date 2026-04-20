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
            $table->foreignId('school_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description');
            $table->enum('category', [
                'fournitures', 'bourses', 'cantine',
                'materiel', 'mobilier', 'transport', 'autre'
            ]);
            $table->enum('type', ['money', 'nature', 'both'])->default('money');
            $table->decimal('amount_needed', 10, 2)->nullable();
            $table->decimal('amount_raised', 10, 2)->default(0);
            $table->integer('quantity_needed')->nullable();
            $table->integer('quantity_raised')->default(0);
            $table->boolean('is_urgent')->default(false);
            $table->date('deadline')->nullable();
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'fulfilled', 'closed'])
                  ->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->string('cover_image')->nullable();
            $table->json('images')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }
 
    public function down()
    {
        Schema::dropIfExists('publications');
    }
};