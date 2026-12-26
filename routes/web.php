<?php

use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TelegramChatController;
use App\Http\Middleware\VerifyCronToken;
use App\Livewire\Answers;
use App\Livewire\Questionnaires;
use App\Livewire\Telegram\Advertisement;
use App\Livewire\Telegram\AdvertisementLogs;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route('pulse');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('role:super-duper-admin')->group(function () {
        Route::controller(TelegramChatController::class)->prefix('chat')->group(function () {
            Route::get('/', 'index')->name('chat.index');
            Route::get('/{telegram_chat}', 'show')->name('chat.show');
            Route::post('/send_message/{telegram_chat}', 'send_message')->name('chat.send_message');
        });

        Route::prefix('advertisement')->group(function () {
            Route::get('/', Advertisement::class)->name('advertisement.index');
            Route::get('/{advertisement}', AdvertisementLogs::class)->name('advertisement.logs');
        }); 

        Route::prefix('questionnaire')->group(function () {
            Route::get('/', Questionnaires::class)->name('questionnaire.index');
            Route::get('/{questionnaire}', Answers::class)->name('questionnaire.show');
        });
    });
});

Route::get('/cron', function () {
    return Artisan::call('queue:work --max-time=300 --stop-when-empty');
})->middleware(VerifyCronToken::class)->name('cron');

require __DIR__.'/auth.php';
