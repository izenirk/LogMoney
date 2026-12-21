<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('bank_connection_id')
                ->nullable()
                ->after('account_id')
                ->constrained('bank_connections')
                ->nullOnDelete();

            $table->string('external_id')->nullable()->after('receipt_path');

            // Уникальный индекс в рамках одного пользователя, чтобы не создавать дубликаты при повторном опросе API
            $table->unique(['user_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'external_id']);
            $table->dropForeign(['bank_connection_id']);
            $table->dropColumn(['bank_connection_id', 'external_id']);
        });
    }
};