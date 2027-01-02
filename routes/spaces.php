<?php

use Illuminate\Support\Facades\Route;
use Magna\Docs\Http\Controllers\SpaceCollectionController;
use Magna\Docs\Http\Controllers\SpaceDocsController;
use Magna\Docs\Http\Controllers\SpacePageController;
use Magna\Docs\Http\Middleware\AuthorizeSpace;

/*
 * Private spaces, under /docs only (never on the custom docs domain: access
 * rides on the host application's session). Loaded in the `web` group, so the
 * JSON endpoints carry CSRF protection.
 */
Route::prefix('/docs/s/{space}')->group(static function (): void {
    Route::prefix('manage')
        ->middleware(['throttle:120,1', AuthorizeSpace::class.':edit'])
        ->name('docs.space.manage.')
        ->group(static function (): void {
            foreach (['collection' => SpaceCollectionController::class, 'page' => SpacePageController::class] as $one => $controller) {
                $many = $one.'s';

                Route::get($many, [$controller, 'index'])->name($many.'.index');
                Route::post($many, [$controller, 'store'])->name($many.'.store');
                Route::get($many.'/{'.$one.'}', [$controller, 'show'])->whereNumber($one)->name($many.'.show');
                Route::patch($many.'/{'.$one.'}', [$controller, 'update'])->whereNumber($one)->name($many.'.update');
                Route::delete($many.'/{'.$one.'}', [$controller, 'destroy'])->whereNumber($one)->name($many.'.destroy');
            }
        });

    Route::middleware(AuthorizeSpace::class.':view')->group(static function (): void {
        Route::get('/', [SpaceDocsController::class, 'index'])->name('docs.space.index');
        Route::get('search', [SpaceDocsController::class, 'search'])->name('docs.space.search');
        Route::get('{slug}', [SpaceDocsController::class, 'show'])->name('docs.space.show');
    });
});
