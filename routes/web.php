<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CurrencyRateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Admin\RunnerApprovalController;
use App\Http\Controllers\CareHistoryController;
use App\Http\Controllers\ClientErrandController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\ErrandController;
use App\Http\Controllers\ErrandCostController;
use App\Http\Controllers\ErrandStatusController;
use App\Http\Controllers\FamilyMemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringErrandController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RunnerAssignmentController;
use App\Http\Controllers\RunnerErrandController;
use App\Http\Controllers\RunnerProgressController;
use App\Http\Controllers\RunnerRegistrationController;
use App\Http\Controllers\RunnerTrustProfileController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    // F20: admins land on their own dashboard.
    if (request()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    // F16: in-app notifications for every role
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');
});

/*
|--------------------------------------------------------------------------
| Client Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:client'])->group(function () {
    // F1: family member profiles
    Route::resource('family', FamilyMemberController::class)
        ->except('show')
        ->parameters(['family' => 'familyMember']);

    // F6: care history of one family member
    Route::get('/family/{familyMember}/history', [CareHistoryController::class, 'show'])
        ->name('family.history');

    // F7: monthly recurring errands
    Route::resource('recurring', RecurringErrandController::class)
        ->except(['show', 'destroy'])
        ->parameters(['recurring' => 'recurringErrand']);
    Route::patch('/recurring/{recurringErrand}/toggle', [RecurringErrandController::class, 'toggle'])
        ->name('recurring.toggle');

    // F3: cost estimate
    Route::get('/cost-estimate', [ErrandCostController::class, 'show'])
        ->name('errands.cost');

    // F4: choose a runner or auto-assign
    Route::get('/errands/awaiting-runner', [RunnerAssignmentController::class, 'index'])
        ->name('errands.awaiting-runner');
    Route::get('/errands/{errand}/choose-runner', [RunnerAssignmentController::class, 'show'])
        ->name('errands.choose-runner');
    Route::post('/errands/{errand}/choose-runner', [RunnerAssignmentController::class, 'store'])
        ->name('errands.assign-runner');
    Route::post('/errands/{errand}/auto-assign', [RunnerAssignmentController::class, 'auto'])
        ->name('errands.auto-assign');

    // F2: post an errand
    Route::resource('errands', ErrandController::class)
        ->only(['create', 'store']);

    // F8: pay for an errand (simulated escrow) and get a receipt
    Route::get('/errands/{errand}/pay', [PaymentController::class, 'checkout'])
        ->name('payments.checkout');
    Route::post('/errands/{errand}/pay', [PaymentController::class, 'store'])
        ->name('payments.store');
    Route::get('/errands/{errand}/receipt', [PaymentController::class, 'receipt'])
        ->name('payments.receipt');
    Route::get('/errands/{errand}/receipt/pdf', [PaymentController::class, 'receiptPdf'])
        ->name('payments.receipt.pdf');

    // F10: report a problem with a completed errand
    Route::get('/errands/{errand}/dispute', [DisputeController::class, 'create'])
        ->name('disputes.create');
    Route::post('/errands/{errand}/dispute', [DisputeController::class, 'store'])
        ->name('disputes.store');

    // F9: rate and review the runner of a completed errand
    Route::get('/errands/{errand}/review', [ReviewController::class, 'create'])
        ->name('reviews.create');
    Route::post('/errands/{errand}/review', [ReviewController::class, 'store'])
        ->name('reviews.store');
});

Route::middleware(['auth', 'role:client'])
    ->prefix('client')
    ->name('client.')
    ->group(function () {
        Route::get('/errands', [ClientErrandController::class, 'index'])
            ->name('errands.index');

        // F5: track one errand
        Route::get('/errands/{errand}/track', [ErrandStatusController::class, 'show'])
            ->name('errands.track');
        Route::get('/errands/{errand}/status', [ErrandStatusController::class, 'status'])
            ->name('errands.status');
    });

/*
|--------------------------------------------------------------------------
| Runner Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:runner', 'runner.approved'])
    ->prefix('runner')
    ->name('runner.')
    ->group(function () {

        // F12: Runner errand feed
        Route::get('/errands', [RunnerErrandController::class, 'index'])
            ->name('errands.index');

        // F12: Accept an errand
        Route::post('/errands/{errand}/accept', [RunnerErrandController::class, 'accept'])
            ->name('errands.accept');

        // F13: View assigned errands
        Route::get('/my-errands', [RunnerProgressController::class, 'index'])
            ->name('errands.mine');

        // F13: Update errand status
        Route::patch('/my-errands/{errand}/status', [RunnerProgressController::class, 'updateStatus'])
            ->name('errands.status');

        // F13: Upload proof
        Route::post('/my-errands/{errand}/proof', [RunnerProgressController::class, 'uploadProof'])
            ->name('errands.proof');

        // F14: Confirm completion using family OTP
        Route::post('/my-errands/{errand}/confirm', [RunnerProgressController::class, 'confirmCompletion'])
            ->name('errands.confirm');

        // F15: earnings and bKash withdrawal
        Route::get('/earnings', [WithdrawalController::class, 'index'])
            ->name('earnings');
        Route::post('/earnings/withdraw', [WithdrawalController::class, 'store'])
            ->name('withdraw');

        // F18: Runner trust profile
        Route::get('/profile', [RunnerTrustProfileController::class, 'show'])
            ->name('profile');

        // F11: Runner approval status
        Route::get('/pending', [RunnerRegistrationController::class, 'pending'])
            ->name('pending');
    });

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // F20: admin dashboard
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // F3: exchange rates
        Route::resource('rates', CurrencyRateController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['rates' => 'currencyRate']);

        // F10: review disputes and refund the client
        Route::resource('disputes', AdminDisputeController::class)
            ->only(['index', 'show']);
        Route::patch('disputes/{dispute}/resolve', [AdminDisputeController::class, 'resolve'])
            ->name('disputes.resolve');
        Route::patch('disputes/{dispute}/reject', [AdminDisputeController::class, 'reject'])
            ->name('disputes.reject');

        // F19: errand category management
        Route::resource('categories', CategoryController::class)
            ->except(['show', 'destroy']);
        Route::patch('categories/{category}/toggle', [CategoryController::class, 'toggle'])
            ->name('categories.toggle');

        // F19: runner approval
        Route::get('runners', [RunnerApprovalController::class, 'index'])
            ->name('runners.index');
        Route::get('runners/{runner}', [RunnerApprovalController::class, 'show'])
            ->name('runners.show');
        Route::patch('runners/{runner}/approve', [RunnerApprovalController::class, 'approve'])
            ->name('runners.approve');
        Route::patch('runners/{runner}/reject', [RunnerApprovalController::class, 'reject'])
            ->name('runners.reject');
        Route::get('runners/{runner}/documents/{type}', [RunnerApprovalController::class, 'document'])
            ->whereIn('type', ['nid', 'police'])
            ->name('runners.document');
    });

/*
|--------------------------------------------------------------------------
| F11: Runner Registration
|--------------------------------------------------------------------------
*/

Route::middleware('guest')
    ->prefix('runner')
    ->name('runner.')
    ->group(function () {
        Route::get('/register', [RunnerRegistrationController::class, 'create'])
            ->name('register');

        Route::post('/register', [RunnerRegistrationController::class, 'store'])
            ->name('register.store');
    });

require __DIR__.'/auth.php';
