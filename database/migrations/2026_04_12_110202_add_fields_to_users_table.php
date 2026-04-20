<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone'))
                $table->string('phone')->nullable()->after('email');
            if (!Schema::hasColumn('users', 'role'))
                $table->string('role')->default('donateur')->after('phone');
            if (!Schema::hasColumn('users', 'status'))
                $table->string('status')->default('pending')->after('role');
            if (!Schema::hasColumn('users', 'avatar'))
                $table->string('avatar')->nullable()->after('status');
            if (!Schema::hasColumn('users', 'cin'))
                $table->string('cin')->nullable()->after('avatar');
            if (!Schema::hasColumn('users', 'adresse'))
                $table->string('adresse')->nullable()->after('cin');
            if (!Schema::hasColumn('users', 'wilaya'))
                $table->string('wilaya')->nullable()->after('adresse');
            if (!Schema::hasColumn('users', 'qr_token'))
                $table->string('qr_token')->nullable()->after('wilaya');
            if (!Schema::hasColumn('users', 'locale'))
                $table->string('locale')->default('fr')->after('qr_token');
            if (!Schema::hasColumn('users', 'rejection_reason'))
                $table->text('rejection_reason')->nullable()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'avatar', 'cin',
                'adresse', 'wilaya', 'qr_token',
                'locale', 'rejection_reason'
            ]);
        });
    }
};