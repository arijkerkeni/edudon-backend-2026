<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up()
    {
        Schema::create('needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->enum('type', ['nature', 'money', 'both']);
            $table->integer('quantity')->nullable();
            $table->string('quantity_unit', 50)->nullable();
            $table->decimal('amount_needed', 10, 2)->nullable();
            $table->decimal('amount_raised', 10, 2)->default(0);
            $table->boolean('is_urgent')->default(false);
            $table->date('deadline')->nullable();
            $table->enum('status', ['draft', 'published', 'fulfilled', 'expired', 'closed'])
                  ->default('draft');
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();
        });
    }
 
    public function down()
    {
        Schema::dropIfExists('needs');
    }
};
 