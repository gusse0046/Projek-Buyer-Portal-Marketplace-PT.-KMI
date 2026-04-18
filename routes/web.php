<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SapController;
use App\Http\Controllers\SalesOrderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SoTrackingController;

Route::get('/', function () {
    return redirect('/login');
});

// ============================================
// ADMIN ROUTES
// ============================================

// Admin Auth Routes
Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login']);
Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

// Admin Protected Routes
Route::middleware(['auth', 'admin'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Email management
    Route::post('/fetch-emails', [DashboardController::class, 'fetchEmails'])->name('emails.fetch');
    Route::post('/refresh-emails', [DashboardController::class, 'refreshEmails'])->name('emails.refresh');
    Route::get('/emails/{email}', [DashboardController::class, 'showEmail'])->name('emails.show');
    Route::post('/emails/{email}/process-pdf', [DashboardController::class, 'processPdf'])->name('emails.process-pdf');
    Route::delete('/emails/{email}', [DashboardController::class, 'deleteEmail'])->name('emails.delete');
    
    // Extraction preview
    Route::get('/emails/{email}/extraction-preview', [DashboardController::class, 'getExtractionPreview'])->name('emails.extraction-preview');
    
    // Sales Order Draft management
    Route::get('/so-drafts/{soDraft}', [DashboardController::class, 'showSoDraft'])->name('so-drafts.show');
    Route::put('/so-drafts/{soDraft}', [DashboardController::class, 'updateSoDraft'])->name('so-drafts.update');
    Route::post('/so-drafts/{soDraft}/mark-ready', [DashboardController::class, 'markSoDraftReady'])->name('so-drafts.mark-ready');
    Route::post('/so-drafts/{soDraft}/verify', [DashboardController::class, 'verifySoDraft'])->name('so-drafts.verify');
    
    // File downloads
    Route::get('/files/download/{type}/{id}', [DashboardController::class, 'downloadFile'])->name('files.download');
    
    // ============================================
    // SAP Integration Routes - UPDATED
    // ============================================
    Route::prefix('sap')->name('sap.')->group(function () {
        // Create SO in SAP
        Route::post('/create-so/{draft}', [SapController::class, 'createSalesOrder'])->name('create-so');
        
        // Test SAP Connection
        Route::get('/test-connection', [SapController::class, 'testConnection'])->name('test-connection');
        
        // Preview BAPI Structure
        Route::get('/preview/{draft}', [SapController::class, 'previewBapiStructure'])->name('preview');
    });

    // SO Tracking (Admin)
    Route::prefix('so-tracking')->name('so-tracking.')->group(function () {
        Route::get('/{soNumber}', [SoTrackingController::class, 'show'])->name('show');
        Route::post('/{soNumber}/status', [SoTrackingController::class, 'updateStatus'])->name('update-status');
        Route::post('/{soNumber}/documents', [SoTrackingController::class, 'updateDocuments'])->name('update-documents');
        Route::post('/{soNumber}/sync', [SoTrackingController::class, 'syncFromSap'])->name('sync');
    });
    
    // ============================================
    // Sales Orders Management (New/Alternative)
    // ============================================
    Route::prefix('sales-orders')->name('sales-orders.')->group(function () {
        // List all SO drafts
        Route::get('/', [SalesOrderController::class, 'index'])->name('index');
        
        // Show specific SO draft
        Route::get('/{draft}', [SalesOrderController::class, 'show'])->name('show');
        
        // Update SO draft
        Route::put('/{draft}', [SalesOrderController::class, 'update'])->name('update');
        
        // Submit SO to SAP (alternative endpoint)
        Route::post('/{draft}/submit', [SalesOrderController::class, 'submit'])->name('submit');
        
        // Delete SO draft
        Route::delete('/{draft}', [SalesOrderController::class, 'destroy'])->name('destroy');
    });
});

// ============================================
// BUYER ROUTES (DISABLED)
// ============================================
// Buyer functionality is currently disabled
// Uncomment the routes below to enable buyer access

/*
use App\Http\Controllers\Buyer\BuyerAuthController;
use App\Http\Controllers\Buyer\BuyerTrackingController;

// Buyer Auth Routes
Route::get('/buyer/login', [BuyerAuthController::class, 'showLoginForm'])->name('buyer.login');
Route::post('/buyer/login', [BuyerAuthController::class, 'login'])->name('buyer.login.submit');
Route::post('/buyer/logout', [BuyerAuthController::class, 'logout'])->name('buyer.logout');

// Buyer Protected Routes
Route::middleware(['auth', 'buyer'])->prefix('buyer')->name('buyer.')->group(function () {
    // Buyer Dashboard
    Route::get('/dashboard', [BuyerTrackingController::class, 'index'])->name('dashboard');
    
    // SO Tracking (Buyer view only)
    Route::get('/tracking/{soNumber}', [BuyerTrackingController::class, 'show'])->name('tracking.show');
    
    // API untuk refresh tracking data
    Route::get('/api/tracking/{soNumber}', [BuyerTrackingController::class, 'getTrackingData'])->name('tracking.data');
});
*/

// ============================================
// UTILITY ROUTES
// ============================================

// Legacy redirect - Admin only
Route::get('/home', function () {
    return auth()->check() 
        ? redirect('/dashboard') 
        : redirect('/login');
})->name('home')->middleware('auth');

// ============================================
// DEBUG ROUTES (Remove in production)
// ============================================
Route::get('/debug-session', function () {
    return response()->json([
        'csrf_token' => csrf_token(),
        'session_id' => session()->getId(),
        'session_driver' => config('session.driver'),
        'session_path' => config('session.files'),
        'app_url' => config('app.url'),
        'session_lifetime' => config('session.lifetime'),
        'session_cookie' => config('session.cookie'),
        'session_domain' => config('session.domain'),
        'session_secure' => config('session.secure'),
        'session_same_site' => config('session.same_site'),
        'cookies' => request()->cookies->all(),
        'headers' => [
            'host' => request()->header('host'),
            'x-forwarded-for' => request()->header('x-forwarded-for'),
            'x-forwarded-proto' => request()->header('x-forwarded-proto'),
        ],
    ]);
});

Route::get('/test-session-write', function () {
    session()->put('test_key', 'test_value_' . now());
    return response()->json([
        'written' => 'test_key',
        'value' => session('test_key'),
        'all_session' => session()->all(),
        'can_write' => is_writable(storage_path('framework/sessions')),
    ]);
});



Route::get('/debug-so-draft/{id}', function ($id) {
    $draft = \App\Models\SalesOrderDraft::findOrFail($id);
    
    return response()->json([
        'draft_id' => $draft->id,
        'status' => $draft->status,
        'buyer_name' => $draft->buyer_name,
        'plant' => $draft->plant,
        'order_type' => $draft->order_type,
        'purch_no_c' => $draft->purch_no_c,
        'order_items_raw' => $draft->order_items,
        'order_items_count' => count($draft->order_items ?? []),
        'validation_errors' => $draft->getValidationErrors(),
        'is_ready' => $draft->isReadyForSubmission(),
        
        // Check each item
        'items_analysis' => collect($draft->order_items ?? [])->map(function($item) {
            return [
                'has_sku_uppercase' => isset($item['SKU']),
                'has_sku_lowercase' => isset($item['sku']),
                'sku_value' => $item['SKU'] ?? $item['sku'] ?? 'MISSING',
                'has_qty_uppercase' => isset($item['QTY']),
                'has_qty_lowercase' => isset($item['qty']),
                'qty_value' => $item['QTY'] ?? $item['qty'] ?? 'MISSING',
                'qty_is_valid' => ($item['QTY'] ?? $item['qty'] ?? 0) > 0,
            ];
        })->toArray(),
    ], 200, [], JSON_PRETTY_PRINT);
})->middleware(['auth', 'admin']);