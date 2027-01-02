<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TransactionController;
use App\Support\SiteStat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->homeRoute());
    }

    $bot = preg_match('/bot|crawl|spider|slurp|preview|headless/i', (string) $request->userAgent());
    $visits = $bot ? (int) DB::table('site_stats')->where('key', 'visits')->value('value') : SiteStat::hit('visits');

    return view('welcome', ['visits' => $visits]);
});

Route::get('/robots.txt', fn () => response("User-agent: *\nAllow: /\$\nAllow: /login\nAllow: /register\nDisallow: /\n\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain']));

Route::get('/sitemap.xml', fn () => response(
    '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
    .collect(['/', '/login', '/register'])->map(fn ($p) => '<url><loc>'.e(url($p)).'</loc></url>')->implode('')
    .'</urlset>', 200, ['Content-Type' => 'application/xml']));

Route::get('/dashboard', [DashboardController::class, 'personal'])->middleware(['auth', 'pin', 'verified'])->name('dashboard');

Route::middleware(['auth', 'pin'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware('auth')->controller(PinController::class)->group(function () {
    Route::get('/pin', 'show')->name('pin.show');
    Route::post('/pin', 'unlock')->middleware('throttle:30,1')->name('pin.unlock');
    Route::post('/pin/lock', 'lock')->name('pin.lock');
    Route::post('/pin/forgot', 'forgot')->middleware('throttle:5,1')->name('pin.forgot');
});

Route::middleware(['auth', 'pin'])->prefix('settings')->name('settings.')->controller(SettingsController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/pin', 'enable')->name('pin.enable');
    Route::put('/pin', 'change')->name('pin.change');
    Route::patch('/pin/timeout', 'timeout')->name('pin.timeout');
    Route::delete('/pin', 'disable')->name('pin.disable');
    Route::patch('/accounts', 'accounts')->name('accounts');
    Route::patch('/modules', 'modules')->name('modules');
    Route::patch('/home', 'home')->name('home');
    Route::get('/export', 'export')->middleware('throttle:5,1')->name('export');
});

Route::middleware(['auth', 'pin'])->group(function () {
    Route::resource('accounts', AccountController::class)->except('show')->middleware('module:accounts');
    Route::patch('/categories/{category}/quick', [CategoryController::class, 'toggleQuick'])->name('categories.quick');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::get('/transactions/suggestions', [TransactionController::class, 'suggestions'])->middleware('throttle:120,1')->name('transactions.suggestions');
    Route::resource('transactions', TransactionController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/summary', [SummaryController::class, 'index'])->name('summary');
    Route::get('/spend-areas', [DashboardController::class, 'areas'])->name('dashboard.areas');
    Route::get('/categories/{category}/spend', [DashboardController::class, 'category'])->name('categories.spend');
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::put('/budgets', [BudgetController::class, 'saveOverall'])->name('budgets.overall');
    Route::put('/budgets/category', [BudgetController::class, 'saveCategory'])->name('budgets.category');
    Route::middleware('module:bills')->group(function () {
        Route::resource('bills', BillController::class)->except('show');
        Route::post('/bills/{bill}/pay', [BillController::class, 'pay'])->name('bills.pay');
    });
    Route::middleware('module:goals')->group(function () {
        Route::resource('goals', GoalController::class);
        Route::post('/goals/{goal}/contributions', [GoalController::class, 'contribute'])->name('goals.contribute');
    });
    Route::controller(ImportController::class)->prefix('import')->name('import.')->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/', 'upload')->middleware('throttle:20,1')->name('upload');
        Route::get('/result', 'result')->name('result');
        Route::get('/skipped', 'skipped')->name('skipped');
        Route::get('/{id}/map', 'map')->name('map')->whereUuid('id');
        Route::post('/{id}/map', 'saveMap')->name('map.save')->whereUuid('id');
        Route::get('/{id}/categories', 'categories')->name('categories')->whereUuid('id');
        Route::post('/{id}/run', 'run')->middleware('throttle:20,1')->name('run')->whereUuid('id');
    });
    // Must come before /family/{household}.
    Route::get('/family/dashboard', [DashboardController::class, 'family'])->name('family.dashboard');
    Route::get('/family/transactions', [TransactionController::class, 'family'])->name('transactions.family');
});

Route::middleware(['auth', 'pin'])->prefix('family')->name('household.')->controller(HouseholdController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::post('/join', 'join')->name('join');
    Route::get('/{household}', 'show')->name('show');
    Route::patch('/{household}', 'update')->name('update');
    Route::post('/{household}/regenerate-code', 'regenerateCode')->name('regenerate-code');
    Route::delete('/{household}/members/{user}', 'removeMember')->name('members.remove');
    Route::post('/{household}/leave', 'leave')->name('leave');
    Route::delete('/{household}', 'destroy')->name('destroy');
});
