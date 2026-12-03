<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\BookCopyController;
use App\Http\Controllers\Api\V1\BorrowingController;
use App\Http\Controllers\Api\V1\GenreController;
use App\Http\Controllers\Api\V1\LibraryController;
use App\Http\Controllers\Api\V1\LibraryMembershipController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\NotificationDictionaryController;
use App\Http\Controllers\Api\V1\OtpLoginController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublisherController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | Authentication (public)
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);

        Route::post('otp/request', [OtpLoginController::class, 'request']);
        Route::post('otp/verify', [OtpLoginController::class, 'verify']);

        Route::post('password/forgot', [PasswordResetController::class, 'forgot']);
        Route::post('password/reset', [PasswordResetController::class, 'reset']);
    });

    /*
    |--------------------------------------------------------------------------
    | Public catalog
    |--------------------------------------------------------------------------
    */
    Route::get('libraries', [LibraryController::class, 'index']);
    Route::get('libraries/by-qr/{qrCodeToken}', [LibraryController::class, 'showByQrCode']);
    Route::get('libraries/{library}', [LibraryController::class, 'show']);

    Route::get('authors', [AuthorController::class, 'index']);
    Route::get('authors/{author}', [AuthorController::class, 'show']);

    Route::get('publishers', [PublisherController::class, 'index']);
    Route::get('publishers/{publisher}', [PublisherController::class, 'show']);

    Route::get('genres', [GenreController::class, 'index']);

    Route::get('books', [BookController::class, 'index']);
    Route::get('books/{book}', [BookController::class, 'show']);

    Route::get('book-copies', [BookCopyController::class, 'index']);
    Route::get('book-copies/{copy}', [BookCopyController::class, 'show']);

    Route::get('notification-dictionaries', [NotificationDictionaryController::class, 'index']);
    Route::get('notification-dictionaries/{dictionary}', [NotificationDictionaryController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | Authenticated routes
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::post('sync', SyncController::class);
        Route::post('sync/commands', SyncController::class);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/logout-all', [AuthController::class, 'logoutAll']);

        Route::patch('profile', [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'changePassword']);
        Route::patch('profile/password', [ProfileController::class, 'changePassword']);

        /*
        |----------------------------------------------------------------------
        | Catalog management (staff)
        |----------------------------------------------------------------------
        */
        Route::middleware('role:admin,librarian')->group(function (): void {
            Route::post('authors', [AuthorController::class, 'store']);
            Route::put('authors/{author}', [AuthorController::class, 'update']);
            Route::patch('authors/{author}', [AuthorController::class, 'update']);
            Route::delete('authors/{author}', [AuthorController::class, 'destroy']);

            Route::post('publishers', [PublisherController::class, 'store']);
            Route::put('publishers/{publisher}', [PublisherController::class, 'update']);
            Route::patch('publishers/{publisher}', [PublisherController::class, 'update']);
            Route::delete('publishers/{publisher}', [PublisherController::class, 'destroy']);

            Route::post('books', [BookController::class, 'store']);
            Route::put('books/{book}', [BookController::class, 'update']);
            Route::patch('books/{book}', [BookController::class, 'update']);
            Route::delete('books/{book}', [BookController::class, 'destroy']);

            Route::post('book-copies', [BookCopyController::class, 'store']);
            Route::put('book-copies/{copy}', [BookCopyController::class, 'update']);
            Route::patch('book-copies/{copy}', [BookCopyController::class, 'update']);
            Route::delete('book-copies/{copy}', [BookCopyController::class, 'destroy']);
        });

        /*
        |----------------------------------------------------------------------
        | Memberships
        |----------------------------------------------------------------------
        */
        Route::get('memberships', [LibraryMembershipController::class, 'index']);
        Route::post('memberships', [LibraryMembershipController::class, 'store']);
        Route::get('memberships/{membership}', [LibraryMembershipController::class, 'show']);
        Route::put('memberships/{membership}', [LibraryMembershipController::class, 'update']);
        Route::patch('memberships/{membership}', [LibraryMembershipController::class, 'update']);
        Route::delete('memberships/{membership}', [LibraryMembershipController::class, 'destroy']);

        /*
        |----------------------------------------------------------------------
        | Borrowings
        |----------------------------------------------------------------------
        */
        Route::get('borrowings', [BorrowingController::class, 'index']);
        Route::post('borrowings', [BorrowingController::class, 'store']);
        Route::get('borrowings/{borrowing}', [BorrowingController::class, 'show']);
        Route::put('borrowings/{borrowing}', [BorrowingController::class, 'update']);
        Route::patch('borrowings/{borrowing}', [BorrowingController::class, 'update']);
        Route::delete('borrowings/{borrowing}', [BorrowingController::class, 'destroy']);
        Route::post('borrowings/{borrowing}/return', [BorrowingController::class, 'returnBook']);
        Route::post('borrowings/{borrowing}/lost', [BorrowingController::class, 'markLost']);

        /*
        |----------------------------------------------------------------------
        | Notifications
        |----------------------------------------------------------------------
        */
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/own', [NotificationController::class, 'own']);
        Route::get('notifications/{notification}', [NotificationController::class, 'show']);
        Route::put('notifications/{notification}', [NotificationController::class, 'update']);
        Route::patch('notifications/{notification}', [NotificationController::class, 'update']);

        /*
        |----------------------------------------------------------------------
        | Library administration
        |----------------------------------------------------------------------
        */
        Route::put('libraries/{library}', [LibraryController::class, 'update']);
        Route::patch('libraries/{library}', [LibraryController::class, 'update']);
        Route::post('libraries/{library}/qr-code', [LibraryController::class, 'regenerateQrCode']);

        /*
        |----------------------------------------------------------------------
        | Administrator-only routes
        |----------------------------------------------------------------------
        */
        Route::middleware('role:admin')->group(function (): void {
            Route::post('libraries', [LibraryController::class, 'store']);
            Route::delete('libraries/{library}', [LibraryController::class, 'destroy']);

            Route::put('notification-dictionaries/{dictionary}', [NotificationDictionaryController::class, 'update']);
            Route::patch('notification-dictionaries/{dictionary}', [NotificationDictionaryController::class, 'update']);

            Route::apiResource('users', UserController::class);
        });
    });
});
