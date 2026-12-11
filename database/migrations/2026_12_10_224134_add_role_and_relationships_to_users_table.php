<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'kader', 'ibu'])
                ->default('ibu')
                ->after('password');

            $table->enum('status', ['aktif', 'menunggu', 'nonaktif'])
                ->default('aktif')
                ->after('role');

            $table->string('phone', 20)->nullable()->after('status');
            $table->text('address')->nullable()->after('phone');

            $table->foreignId('posyandu_id')
                ->nullable()
                ->after('address')
                ->constrained('posyandu')
                ->nullOnDelete();

            $table->foreignId('ibu_wali_id')
                ->nullable()
                ->unique()
                ->after('posyandu_id')
                ->constrained('ibu_wali')
                ->nullOnDelete();

            $table->boolean('must_change_password')
                ->default(true)
                ->after('ibu_wali_id');

            $table->json('hak_akses')
                ->nullable()
                ->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['posyandu_id']);
            $table->dropForeign(['ibu_wali_id']);

            $table->dropUnique(['ibu_wali_id']);

            $table->dropColumn([
                'role',
                'status',
                'phone',
                'address',
                'posyandu_id',
                'ibu_wali_id',
                'must_change_password',
                'hak_akses',
            ]);
        });
    }
};
