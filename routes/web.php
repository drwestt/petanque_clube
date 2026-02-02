<?php

use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\TransactionExportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return redirect('/app/login');
})->name('login');

// Language switcher
Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

// Email verification
Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

// Transaction export
Route::get('/transactions/export', [TransactionExportController::class, 'export'])
    ->middleware(['auth'])
    ->name('transactions.export');

// Member PDF export
Route::get('/members/export-pdf', [\App\Http\Controllers\MemberExportController::class, 'exportPdf'])
    ->middleware(['auth'])
    ->name('members.export-pdf');

// Competition print routes
Route::get('/competition/{competition}/print-partie/{partie}', [\App\Http\Controllers\CompetitionPrintController::class, 'printPartie'])
    ->middleware(['auth'])
    ->name('competition.print-partie');

Route::get('/competition/{competition}/print-poule/{poule}', [\App\Http\Controllers\CompetitionPrintController::class, 'printPoule'])
    ->middleware(['auth'])
    ->name('competition.print-poule');
