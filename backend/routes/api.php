<?php

use App\Http\Controllers\Admin\AdminAiController;
use App\Http\Controllers\Admin\AdminBarberController;
use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminBranchController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminInquiryController;
use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminNavigationController;
use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Admin\AdminPostController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminScheduleMatrixController;
use App\Http\Controllers\Admin\AdminSchedulePeriodController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ContactInquiryController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Auth (Sanctum stateful SPA cookies)
    |--------------------------------------------------------------------------
    */
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active', 'throttle:admin'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
    });

    /*
    |--------------------------------------------------------------------------
    | Public read endpoints
    |--------------------------------------------------------------------------
    */
    Route::middleware('throttle:public-read')->group(function () {
        Route::get('/site', [SiteController::class, 'site']);
        Route::get('/home', [SiteController::class, 'home']);
        Route::get('/pages/{slug}', [SiteController::class, 'page']);
        Route::get('/sitemap', [SiteController::class, 'sitemap']);

        Route::get('/categories', [CatalogController::class, 'categories']);
        Route::get('/services', [CatalogController::class, 'services']);
        Route::get('/services/{slug}', [CatalogController::class, 'serviceShow']);
        Route::get('/branches', [CatalogController::class, 'branches']);
        Route::get('/barbers', [CatalogController::class, 'barbers']);
        Route::get('/posts', [CatalogController::class, 'posts']);
        Route::get('/posts/{slug}', [CatalogController::class, 'postShow']);
    });

    /*
    |--------------------------------------------------------------------------
    | Booking & contact (public writes, dedicated limiters)
    |--------------------------------------------------------------------------
    */
    Route::get('/bookings/availability', [BookingController::class, 'availability'])
        ->middleware('throttle:availability');
    Route::post('/bookings', [BookingController::class, 'store'])
        ->middleware('throttle:booking-create');
    Route::get('/bookings/{reference}', [BookingController::class, 'show'])
        ->middleware('throttle:booking-lookup');
    Route::post('/contact-inquiries', [ContactInquiryController::class, 'store'])
        ->middleware('throttle:contact-submit');
    Route::get('/reviews', [ReviewController::class, 'index'])
        ->middleware('throttle:public-read');
    Route::post('/reviews', [ReviewController::class, 'store'])
        ->middleware('throttle:review-create');

    /*
    |--------------------------------------------------------------------------
    | Admin CMS (auth + active + RBAC + admin limiter)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->middleware(['auth:sanctum', 'active', 'throttle:admin'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view');

        // Content: pages, posts, services, categories (admin + editor)
        Route::middleware('can:content.manage')->group(function () {
            Route::apiResource('pages', AdminPageController::class);
            Route::apiResource('posts', AdminPostController::class);
            Route::apiResource('services', AdminServiceController::class)->parameters(['services' => 'service']);

            Route::get('/categories', [AdminCategoryController::class, 'index']);
            Route::post('/categories', [AdminCategoryController::class, 'store']);
            Route::patch('/categories/{category}', [AdminCategoryController::class, 'update']);
            Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);
        });

        // Media library (admin + editor)
        Route::middleware('can:media.manage')->group(function () {
            Route::get('/media', [AdminMediaController::class, 'index']);
            Route::post('/media', [AdminMediaController::class, 'store']);
            Route::get('/media/{media}', [AdminMediaController::class, 'show']);
            Route::patch('/media/{media}', [AdminMediaController::class, 'update']);
            Route::delete('/media/{media}', [AdminMediaController::class, 'destroy']);
        });

        // Contact inquiries (admin + editor)
        Route::middleware('can:inquiries.manage')->group(function () {
            Route::get('/inquiries', [AdminInquiryController::class, 'index']);
            Route::get('/inquiries/{inquiry}', [AdminInquiryController::class, 'show']);
            Route::patch('/inquiries/{inquiry}', [AdminInquiryController::class, 'update']);
        });

        // Reviews moderation (admin + editor)
        Route::middleware('can:reviews.manage')->group(function () {
            Route::get('/reviews', [AdminReviewController::class, 'index']);
            Route::get('/reviews/{review}', [AdminReviewController::class, 'show']);
            Route::patch('/reviews/{review}/status', [AdminReviewController::class, 'updateStatus']);
            Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy']);
        });

        // AI assistant (admin + editor, editor history scoped to self)
        Route::middleware('can:ai.use')->group(function () {
            Route::post('/ai/generate', [AdminAiController::class, 'generate'])->middleware('throttle:ai');
            Route::get('/ai/generations', [AdminAiController::class, 'generations']);
            Route::get('/ai/generations/{generation}', [AdminAiController::class, 'generationShow']);
        });

        // Bookings (admin only)
        Route::middleware('can:bookings.manage')->group(function () {
            Route::get('/bookings', [AdminBookingController::class, 'index']);
            Route::post('/bookings', [AdminBookingController::class, 'store']);
            Route::get('/bookings/{booking}', [AdminBookingController::class, 'show']);
            Route::patch('/bookings/{booking}/status', [AdminBookingController::class, 'updateStatus']);
        });

        // Branches, barbers and schedules (admin only)
        Route::middleware('can:schedule.manage')->group(function () {
            Route::apiResource('branches', AdminBranchController::class)->parameters(['branches' => 'branch']);
            Route::apiResource('barbers', AdminBarberController::class)->parameters(['barbers' => 'barber']);

            Route::get('/schedule-periods', [AdminSchedulePeriodController::class, 'index']);
            Route::post('/schedule-periods', [AdminSchedulePeriodController::class, 'store']);
            Route::get('/schedule-periods/{period}', [AdminSchedulePeriodController::class, 'show']);
            Route::patch('/schedule-periods/{period}', [AdminSchedulePeriodController::class, 'update']);
            Route::delete('/schedule-periods/{period}', [AdminSchedulePeriodController::class, 'destroy']);

            Route::get('/schedule-periods/{period}/branch-hours', [AdminScheduleMatrixController::class, 'getBranchHours']);
            Route::put('/schedule-periods/{period}/branch-hours/{branch}', [AdminScheduleMatrixController::class, 'putBranchHours']);
            Route::get('/schedule-periods/{period}/barbers/{barber}/schedule', [AdminScheduleMatrixController::class, 'getBarberSchedule']);
            Route::put('/schedule-periods/{period}/barbers/{barber}/schedule', [AdminScheduleMatrixController::class, 'putBarberSchedule']);
        });

        // Navigation (admin only)
        Route::middleware('can:navigation.manage')->group(function () {
            Route::put('/navigation-items/reorder', [AdminNavigationController::class, 'reorder']);
            Route::get('/navigation-items', [AdminNavigationController::class, 'index']);
            Route::post('/navigation-items', [AdminNavigationController::class, 'store']);
            Route::patch('/navigation-items/{item}', [AdminNavigationController::class, 'update']);
            Route::delete('/navigation-items/{item}', [AdminNavigationController::class, 'destroy']);
        });

        // Site settings (admin only)
        Route::middleware('can:settings.manage')->group(function () {
            Route::get('/settings', [AdminSettingController::class, 'index']);
            Route::put('/settings/{group}', [AdminSettingController::class, 'update']);
        });

        // Staff users (admin only)
        Route::middleware('can:users.manage')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::get('/users/{user}', [AdminUserController::class, 'show']);
            Route::patch('/users/{user}', [AdminUserController::class, 'update']);
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
        });
    });
});
