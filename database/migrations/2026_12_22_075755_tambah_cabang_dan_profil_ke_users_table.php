<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('cabang_id')
                ->nullable()
                ->after('id')
                ->constrained('cabang')
                ->nullOnDelete();
            $table->string('no_hp', 30)->nullable()->after('email');
            $table->timestamp('terakhir_login_pada')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cabang_id');
            $table->dropColumn(['no_hp', 'terakhir_login_pada']);
        });
    }
};
