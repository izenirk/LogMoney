<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE transactions MODIFY COLUMN type ENUM('income', 'expense', 'transfer') NOT NULL");
            DB::statement("ALTER TABLE transactions MODIFY COLUMN category_id BIGINT UNSIGNED NULL");
        } else {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('type')->change();
                $table->unsignedBigInteger('category_id')->nullable()->change();
            });
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('to_account_id')
                ->nullable()
                ->after('account_id')
                ->constrained('accounts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['to_account_id']);
            $table->dropColumn('to_account_id');
        });
    }
};