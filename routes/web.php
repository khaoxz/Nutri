<?php

use App\Http\Controllers\AnthropometryLogController;
use App\Http\Controllers\ClinicLogoController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactConversionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\MealPlanPdfController;
use App\Http\Controllers\MealPlanWhatsAppController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PublicMealPlanPdfController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\WhatsAppLogController;
use App\Http\Controllers\WhatsAppLogRetryController;
use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

/*
|--------------------------------------------------------------------------
| Rutas públicas (enlaces firmados y webhook de WhatsApp)
|--------------------------------------------------------------------------
*/

Route::get('branding/logo', ClinicLogoController::class)
    ->name('branding.logo');

Route::get('meal-plans/{mealPlan}/pdf/public', PublicMealPlanPdfController::class)
    ->middleware('signed')
    ->name('meal-plans.pdf.public');

Route::get('webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])
    ->name('webhooks.whatsapp.verify');

Route::post('webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])
    ->name('webhooks.whatsapp.receive');

/*
|--------------------------------------------------------------------------
| Rutas autenticadas (NutriDesk)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('patients', PatientController::class);
    Route::post('patients/{patient}/anthropometry-logs', [AnthropometryLogController::class, 'store'])
        ->name('patients.anthropometry-logs.store');
    Route::delete('patients/{patient}/anthropometry-logs/{log}', [AnthropometryLogController::class, 'destroy'])
        ->name('patients.anthropometry-logs.destroy');

    Route::resource('contacts', ContactController::class)->except(['show']);
    Route::post('contacts/{contact}/convert', [ContactConversionController::class, 'store'])
        ->name('contacts.convert');

    Route::resource('meal-plans', MealPlanController::class);
    Route::get('meal-plans/{meal_plan}/pdf', [MealPlanPdfController::class, 'show'])
        ->name('meal-plans.pdf.show');
    Route::post('meal-plans/{meal_plan}/pdf', [MealPlanPdfController::class, 'regenerate'])
        ->name('meal-plans.pdf.regenerate');
    Route::post('meal-plans/{meal_plan}/whatsapp', [MealPlanWhatsAppController::class, 'store'])
        ->name('meal-plans.whatsapp');

    Route::get('whatsapp-logs', [WhatsAppLogController::class, 'index'])
        ->name('whatsapp-logs.index');
    Route::post('whatsapp-logs/{whatsappLog}/retry', [WhatsAppLogRetryController::class, 'store'])
        ->name('whatsapp-logs.retry');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
});

require __DIR__.'/settings.php';
