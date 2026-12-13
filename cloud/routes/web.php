<?php

use App\Features\Auth\LoginController;
use App\Features\Billing\BillingController;
use App\Features\Billing\StripeWebhookController;
use App\Features\Calendar\AppointmentController;
use App\Features\Calendar\CalendarController;
use App\Features\Calendar\FreeSlotsController;
use App\Features\Clients\ClientController;
use App\Features\Dashboard\DashboardController;
use App\Features\Inventory\InventoryController;
use App\Features\Inventory\ProductController;
use App\Features\Messaging\SmsOutboxController;
use App\Features\Notifications\NotificationController;
use App\Features\Reports\ReportController;
use App\Features\Salons\SalonController;
use App\Features\Services\CategoryController;
use App\Features\Services\ServiceController;
use App\Features\Team\TeamController;
use Illuminate\Support\Facades\Route;

// Paths are Polish: they are what people in the salon see in the address bar.

// Open to anyone, logged in or not: signing in again (another persona, after the platform panel) replaces the session.
Route::get('/logowanie', [LoginController::class, 'show'])->name('login');
Route::post('/logowanie', [LoginController::class, 'store'])->middleware('throttle:login');
Route::post('/demo/{persona}', [LoginController::class, 'demo'])->middleware('throttle:demo-login');
Route::post('/wyloguj', [LoginController::class, 'destroy'])->middleware('auth');

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->middleware('throttle:120,1');

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::get('/', DashboardController::class);

    Route::get('/kalendarz', [CalendarController::class, 'day']);
    Route::get('/moj-dzien', [CalendarController::class, 'myDay']);
    Route::get('/wizyty/nowa', [AppointmentController::class, 'create']);
    Route::get('/wizyty/wolne-terminy', FreeSlotsController::class);
    Route::get('/wizyty/{appointment}', [AppointmentController::class, 'show']);

    Route::get('/klienci', [ClientController::class, 'index']);
    Route::get('/klienci/szukaj', [ClientController::class, 'search']);
    Route::get('/klienci/{client}', [ClientController::class, 'show']);

    Route::get('/magazyn', [InventoryController::class, 'index']);
    Route::get('/magazyn/produkty', [ProductController::class, 'index']);
    Route::get('/magazyn/produkty/{product}', [InventoryController::class, 'history']);

    Route::get('/raporty', [ReportController::class, 'index']);
    Route::get('/raporty/eksporty', [ReportController::class, 'exports']);
    Route::get('/raporty/eksporty/{export}/pobierz', [ReportController::class, 'download']);

    Route::get('/uslugi', [ServiceController::class, 'index']);
    Route::get('/zespol', [TeamController::class, 'index']);
    Route::get('/salony', [SalonController::class, 'index']);
    Route::get('/sms', SmsOutboxController::class);
    Route::get('/powiadomienia', [NotificationController::class, 'index']);
    Route::get('/abonament', [BillingController::class, 'show']);

    Route::middleware('throttle:writes')->group(function (): void {
        Route::post('/wizyty', [AppointmentController::class, 'store']);
        Route::put('/wizyty/{appointment}', [AppointmentController::class, 'update']);
        Route::delete('/wizyty/{appointment}', [AppointmentController::class, 'destroy']);
        Route::post('/wizyty/{appointment}/wynik', [AppointmentController::class, 'close']);
        Route::post('/klienci', [ClientController::class, 'store']);
        Route::put('/klienci/{client}', [ClientController::class, 'update']);
        Route::delete('/klienci/{client}', [ClientController::class, 'destroy']);
        Route::post('/magazyn/ruchy', [InventoryController::class, 'store']);
        Route::post('/magazyn/produkty', [ProductController::class, 'store']);
        Route::put('/magazyn/produkty/{product}', [ProductController::class, 'update']);
        Route::put('/magazyn/produkty/{product}/progi', [ProductController::class, 'thresholds']);
        Route::delete('/magazyn/produkty/{product}', [ProductController::class, 'destroy']);
        Route::post('/magazyn/produkty/{product}/przywroc', [ProductController::class, 'restore']);
        Route::post('/raporty/eksporty', [ReportController::class, 'export'])->middleware('throttle:exports');
        Route::post('/uslugi', [ServiceController::class, 'store']);
        Route::put('/uslugi/katalog/{service}', [ServiceController::class, 'updateCatalogue']);
        Route::put('/uslugi/{offer}', [ServiceController::class, 'update']);
        Route::delete('/uslugi/{offer}', [ServiceController::class, 'removeOffer']);
        Route::delete('/uslugi/katalog/{service}', [ServiceController::class, 'destroyCatalogue']);
        Route::post('/uslugi/kategorie', [CategoryController::class, 'store']);
        Route::put('/uslugi/kategorie/{category}', [CategoryController::class, 'update']);
        Route::delete('/uslugi/kategorie/{category}', [CategoryController::class, 'destroy']);
        Route::post('/zespol', [TeamController::class, 'store']);
        Route::put('/zespol/{member}', [TeamController::class, 'update']);
        Route::delete('/zespol/{member}', [TeamController::class, 'destroy']);
        Route::post('/zespol/{member}/wlacz', [TeamController::class, 'reactivate']);
        Route::post('/salony', [SalonController::class, 'store']);
        Route::put('/salony/{salon}', [SalonController::class, 'update']);
        Route::delete('/salony/{salon}', [SalonController::class, 'destroy']);
        Route::post('/salony/{salon}/otworz', [SalonController::class, 'reopen']);
        Route::post('/powiadomienia/przeczytane', [NotificationController::class, 'readAll']);
        Route::delete('/powiadomienia/przeczytane', [NotificationController::class, 'deleteRead']);
        Route::delete('/raporty/eksporty/{export}', [ReportController::class, 'destroyExport']);
        Route::post('/abonament/checkout', [BillingController::class, 'checkout']);
        Route::post('/abonament/portal', [BillingController::class, 'portal']);
    });
});
