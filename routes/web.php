<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MaterialRevisionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DirectionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\MaterialCatalogController;
use App\Http\Controllers\Editor\MaterialController as EditorMaterialController;
use App\Http\Controllers\Editor\RevisionController as EditorRevisionController;

// Авторизация
Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'authenticate'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

// Защищенные маршруты
Route::middleware('auth')->group(function () {

    // Администрирование
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin')
        ->group(function () {

            Route::resource('users', UserController::class)
                ->except(['show']);

            Route::resource('directions', DirectionController::class)
                ->except(['show']);

            Route::resource('products', ProductController::class)
                ->except(['show']);

            Route::resource('regions', RegionController::class)
                ->except(['show']);

            Route::resource('languages', LanguageController::class)
                ->except(['show']);
        });

    // Каталог — доступен всем авторизованным пользователям
    Route::get('/catalog', [MaterialCatalogController::class, 'index'])
        ->name('catalog.index');

    Route::get('/catalog/{material}', [MaterialCatalogController::class, 'show'])
        ->name('catalog.show');

    // Dashboard
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // JSON API: материалы
    Route::post('/materials', [MaterialController::class, 'store'])
        ->name('materials.store');

    Route::get('/materials/{material}', [MaterialController::class, 'show'])
        ->name('materials.show');

    // Выход
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Рабочий кабинет редактора
    Route::prefix('editor')
        ->name('editor.')
        ->middleware('editor')
        ->group(function () {

            Route::get('/materials', [EditorMaterialController::class, 'index'])
                ->name('materials.index');

            Route::get('/materials/create', [EditorMaterialController::class, 'create'])
                ->name('materials.create');

            Route::post('/materials', [EditorMaterialController::class, 'store'])
                ->name('materials.store');

            Route::get('/materials/{material}', [EditorMaterialController::class, 'show'])
                ->name('materials.show');

            Route::get(
                '/materials/{material}/variants/{variant}/history',
                [EditorMaterialController::class, 'history']
            )->name('materials.history');

            Route::get(
                '/variants/{variant}/revisions/create',
                [EditorMaterialController::class, 'createRevision']
            )->name('revisions.create');

            Route::post(
                '/variants/{variant}/revisions',
                [EditorMaterialController::class, 'storeRevision']
            )->name('revisions.store');


            // Редактирование редакции
            Route::get(
                '/revisions/{revision}/edit',
                [EditorRevisionController::class, 'edit']
            )->name('revisions.edit');

            // Сохранение сценария
            Route::put(
                '/revisions/{revision}/script',
                [EditorRevisionController::class, 'updateScript']
            )->name('revisions.script.update');

            // Загрузка PDF
            Route::post(
                '/revisions/{revision}/proposal',
                [EditorRevisionController::class, 'uploadProposal']
            )->name('revisions.proposal.upload');

            // Публикация
            Route::post(
                '/revisions/{revision}/publish',
                [EditorRevisionController::class, 'publish']
            )->name('revisions.publish');

            // Снятие с публикации
            Route::post(
                '/variants/{variant}/unpublish',
                [EditorRevisionController::class, 'unpublish']
            )->name('variants.unpublish');
        });



    // Редакции
    Route::post(
        '/variants/{variant}/revisions',
        [MaterialRevisionController::class, 'store']
    )->name('revisions.store');

    // Содержимое редакции
    Route::put(
        '/revisions/{revision}/script',
        [MaterialRevisionController::class, 'saveScript']
    )->name('revisions.script.save');

    Route::post(
        '/revisions/{revision}/proposal',
        [MaterialRevisionController::class, 'uploadProposal']
    )->name('revisions.proposal.upload');

    // Публикация
    Route::post(
        '/revisions/{revision}/publish',
        [MaterialRevisionController::class, 'publish']
    )->name('revisions.publish');

    Route::post(
        '/variants/{variant}/unpublish',
        [MaterialRevisionController::class, 'unpublish']
    )->name('variants.unpublish');

    // История редакций
    Route::get(
        '/materials/{material}/variants/{variant}/history',
        [MaterialRevisionController::class, 'history']
    )->name('revisions.history');

    // Скачивание PDF
    Route::get(
        '/revisions/{revision}/proposal/download',
        [MaterialRevisionController::class, 'downloadProposal']
    )->name('revisions.proposal.download');
});


