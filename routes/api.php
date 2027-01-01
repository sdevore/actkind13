<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\ActAppreciationsController;
use App\Http\Controllers\Api\ActCommentsController;
use App\Http\Controllers\Api\ActReportsController;
use App\Http\Controllers\Api\ActsController;
use App\Http\Controllers\Api\AppreciationsController;
use App\Http\Controllers\Api\BlocksController;
use App\Http\Controllers\Api\CommentReportsController;
use App\Http\Controllers\Api\CommentsController;
use App\Http\Controllers\Api\Guest\ActsController as GuestActsController;
use App\Http\Controllers\Api\LogoutController;
use App\Http\Controllers\Api\MyActsController;
use App\Http\Controllers\Api\SanctumTokenController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::post('/sanctum/token', SanctumTokenController::class)
        ->middleware('throttle:'.config('fortify.limiters.login'))
        ->name('sanctum.token');

    Route::name('guest.')->group(function () {
        Route::controller(GuestActsController::class)
            ->name('acts.')
            ->group(function () {
                Route::get('/acts', 'index')->name('index');
                Route::get('/acts/{act}', 'show')->name('show');
            });
    });

    Route::middleware('auth:sanctum')
        ->group(function () {
            Route::prefix('user')
                ->name('user.')
                ->group(function () {
                    Route::get('/', [UserController::class, 'show'])->name('show');
                    Route::delete('/', [AccountController::class, 'destroy'])
                        ->middleware('throttle:6,1')
                        ->name('destroy');
                    Route::post('/logout', LogoutController::class)->name('logout');
                });

            Route::prefix('private')
                ->name('private.')
                ->group(function () {
                    Route::prefix('acts')
                        ->name('acts.')
                        ->group(function () {
                            Route::get('/mine', [MyActsController::class, 'index'])->name('mine');

                            Route::controller(ActsController::class)->group(function () {
                                Route::get('/', 'index')->name('index');
                                Route::post('/', 'store')->name('store');
                                Route::get('/{act}', 'show')->name('show');
                                Route::match(['put', 'patch'], '/{act}', 'update')->name('update');
                                Route::delete('/{act}', 'destroy')->name('destroy');
                            });
                        });

                    Route::prefix('acts/{act}')
                        ->name('acts.')
                        ->group(function () {
                            Route::post('/appreciations', [ActAppreciationsController::class, 'store'])
                                ->name('appreciations.store');
                            Route::post('/comments', [ActCommentsController::class, 'store'])
                                ->name('comments.store');
                            Route::post('/reports', [ActReportsController::class, 'store'])
                                ->name('reports.store');
                        });

                    Route::prefix('comments')
                        ->controller(CommentsController::class)
                        ->name('comments.')
                        ->group(function () {
                            Route::match(['put', 'patch'], '/{comment}', 'update')->name('update');
                            Route::delete('/{comment}', 'destroy')->name('destroy');
                        });

                    Route::post('/comments/{comment}/reports', [CommentReportsController::class, 'store'])
                        ->name('comments.reports.store');

                    Route::controller(BlocksController::class)->group(function () {
                        Route::get('/blocks', 'index')->name('blocks.index');
                        Route::post('/users/{user}/block', 'store')->name('users.block.store');
                        Route::delete('/users/{user}/block', 'destroy')->name('users.block.destroy');
                    });

                    Route::delete('/appreciations/{appreciation}', [AppreciationsController::class, 'destroy'])
                        ->name('appreciations.destroy');
                });
        });
});
