
<?php

use App\Http\Controllers\BrandAssetController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BrandProfileAIController;
use App\Http\Controllers\BrandProfileController;
use App\Http\Controllers\BrandReportAIController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\MisbarPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Demo Routes
|--------------------------------------------------------------------------
*/

// Home
Route::redirect('/', '/workspace/brand-profile')
    ->name('home');

Route::redirect('/login', '/workspace/brand-profile');

// Registration Notice
Route::view('/registration-notice', 'auth.registration-notice')
    ->name('registration.notice');

// Email Verification
Route::get('/email/confirm/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('misbar.verification.verify');


/*
|--------------------------------------------------------------------------
| Brand Profile
|--------------------------------------------------------------------------
*/

// Display Brand Profile
Route::get('/workspace/brand-profile', [BrandProfileController::class, 'show'])
    ->name('brand-profile.edit');

// Analyze Brand Profile
Route::post('/workspace/brand-profile/analyze', [BrandProfileAIController::class, 'analyze'])
    ->middleware('throttle:10,1')
    ->name('brand-profile.analyze');

// Save Brand Profile Draft
Route::post('/workspace/brand-profile/draft', [BrandProfileController::class, 'saveDraft'])
    ->middleware('throttle:60,1')
    ->name('brand-profile.draft.save');

// Approve Brand Profile Section
Route::post(
    '/workspace/brand-profile/sections/{section}/approve',
    [BrandProfileController::class, 'approve']
)
    ->middleware('throttle:20,1')
    ->name('brand-profile.sections.approve');


/*
|--------------------------------------------------------------------------
| Brand Profile Assets
|--------------------------------------------------------------------------
*/

// Upload Asset
Route::post('/workspace/brand-profile/assets', [BrandAssetController::class, 'store'])
    ->middleware('throttle:20')
    ->name('brand-profile.assets.store');

// List Assets
Route::get('/workspace/brand-profile/assets', [BrandAssetController::class, 'index'])
    ->name('brand-profile.assets.index');

// Update Asset Approval
Route::patch(
    '/workspace/brand-profile/assets/{asset}/approval',
    [BrandAssetController::class, 'updateApproval']
)
    ->middleware('throttle:20')
    ->name('brand-profile.assets.approval');

// Extract Information from Asset
Route::post(
    '/workspace/brand-profile/assets/{asset}/extract',
    [BrandAssetController::class, 'extract']
)
    ->middleware('throttle:10,1')
    ->name('brand-profile.assets.extract');

// Approve Extracted Information
Route::post(
    '/workspace/brand-profile/assets/{asset}/extractions/approve',
    [BrandAssetController::class, 'approveExtraction']
)
    ->middleware('throttle:20,1')
    ->name('brand-profile.assets.extractions.approve');

// Delete Asset
Route::delete(
    '/workspace/brand-profile/assets/{asset}',
    [BrandAssetController::class, 'destroy']
)
    ->middleware('throttle:20,1')
    ->name('brand-profile.assets.destroy');


/*
|--------------------------------------------------------------------------
| Brand DNA
|--------------------------------------------------------------------------
*/

// Display Brand DNA
Route::get('/workspace/brand-dna', [MisbarPageController::class, 'workspace'])
    ->defaults('unit', 'brand')
    ->name('brand-dna.edit');


/*
|--------------------------------------------------------------------------
| Brand Report
|--------------------------------------------------------------------------
*/

// Display Brand Report
Route::get('/workspace/brand-report', [MisbarPageController::class, 'workspace'])
    ->defaults('unit', 'brand_report')
    ->name('brand-report.show');

// Analyze Brand Report
Route::post(
    '/workspace/brand-report/analyze',
    [BrandReportAIController::class, 'analyze']
)
    ->middleware('throttle:5,1')
    ->name('brand-report.analyze');

// Generate Brand Image
Route::post(
    '/workspace/brand-report/generate-image',
    [BrandReportAIController::class, 'generateImage']
)
    ->middleware('throttle:5,1')
    ->name('brand-report.generate-image');


/*
|--------------------------------------------------------------------------
| Protected Workspace Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    // Main Workspace
    Route::get('/workspace', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'brain')
        ->name('workspace');

    Route::get('/workspace/brain', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'brain')
        ->name('workspace.brain');


    // Brand DNA Management
    Route::post('/workspace/brand-dna', [BrandController::class, 'storeOrUpdate'])
        ->name('brand-dna.save');

    Route::post('/workspace/brand-dna/generate', [BrandController::class, 'generate'])
        ->name('brand-dna.generate');


    // Market Radar
    Route::get('/workspace/market-radar', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'radar_audience')
        ->name('market-radar.index');


    // Competitors
    Route::get('/workspace/competitors', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'competitors')
        ->name('workspace.competitors');


    // Strategy
    Route::get('/workspace/strategy', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'strategy')
        ->name('workspace.strategy');


    // Content Studio
    Route::get('/workspace/content/create', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'studio')
        ->name('content.create');


    // Content Planner
    Route::get('/workspace/content/calendar', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'planner')
        ->name('content.calendar');


    // Analytics
    Route::get('/workspace/analytics', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'analytics')
        ->name('analytics.dashboard');


    // Voice Rescue
    Route::get('/workspace/voice-rescue', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'voice_rescue')
        ->name('voice-rescue.index');


    // Administration
    Route::get('/workspace/admin', [MisbarPageController::class, 'workspace'])
        ->defaults('unit', 'admin')
        ->name('workspace.admin');

});
