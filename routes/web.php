<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\BankConnectionController;
use App\Http\Controllers\BankWebhookController;

Route::middleware(['auth', 'verified'])->group(function () {

    // Главная с инфографикой и статистикой
    Route::controller(DashboardController::class)->group(function () {
        Route::get('/', 'index')->name('dashboard');
    });

    // Настройки приложения
    Route::controller(SettingsController::class)->prefix('settings')->name('settings.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
    });

    // Счета
    Route::controller(AccountController::class)->prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{account}', 'update')->name('update');
        Route::patch('/{account}/default', 'setDefault')->name('default');
        Route::delete('/{account}', 'destroy')->name('destroy');
    });

    // Категории и лимиты
    Route::controller(CategoryController::class)->prefix('categories')->name('categories.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{category}', 'update')->name('update');
        Route::delete('/{category}', 'destroy')->name('destroy');
    });

    // Транзакции, переводы и экспорт
    Route::controller(TransactionController::class)->prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/transfer', 'transfer')->name('transfer');
        Route::get('/export', 'export')->name('export');
        Route::get('/{transaction}/receipt', 'receipt')->name('receipt');
        Route::delete('/{transaction}/receipt', 'destroyReceipt')->name('receipt.destroy');
        Route::put('/{transaction}', 'update')->name('update');
        Route::delete('/{transaction}', 'destroy')->name('destroy');
    });

    // Регулярные платежи и подписки
    Route::controller(RecurringTransactionController::class)->prefix('recurring')->name('recurring.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{recurring}', 'update')->name('update');
        Route::post('/{recurring}/run', 'runNow')->name('run');
        Route::post('/{recurring}/skip', 'skip')->name('skip');
        Route::patch('/{recurring}/toggle', 'toggleActive')->name('toggle');
        Route::delete('/{recurring}', 'destroy')->name('destroy');
    });

    // Сетка расходов
    Route::controller(GoalController::class)->prefix('goals')->name('goals.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::post('/{goal}/contribute', 'contribute')->name('contribute');
        Route::delete('/{goal}', 'destroy')->name('destroy');
    });

    // Вкладка настроек
    Route::controller(SettingsController::class)->prefix('settings')->name('settings.')->group(function () {
        Route::get('/backup', 'exportJson')->name('backup.export');
        Route::post('/backup/restore', 'importJson')->name('backup.restore');
    });

    // Взаимодействие с банками
    Route::controller(BankConnectionController::class)->prefix('banks')->name('banks.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{bankConnection}/sync', 'sync')->name('sync');
        Route::patch('/{bankConnection}/toggle', 'toggle')->name('toggle');
        Route::delete('/{bankConnection}', 'destroy')->name('destroy');
    });
});

Route::post('/webhooks/bank/{connection}', [BankWebhookController::class, 'handle'])
    ->name('webhooks.bank');

require __DIR__ . '/auth.php';
