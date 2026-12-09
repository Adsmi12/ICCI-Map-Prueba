<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\BuildingPhotoController;
use App\Http\Controllers\Admin\BuildingScheduleController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EdgeController;
use App\Http\Controllers\Admin\FloorController;
use App\Http\Controllers\Admin\FloorPhotoController;
use App\Http\Controllers\Admin\FloorPlanController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomPhotoController;
use App\Http\Controllers\Admin\RoomScheduleController;
use App\Http\Controllers\CampusMapController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [CampusMapController::class, 'index'])->name('home');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

        Route::resource('edges', EdgeController::class)->only(['index', 'update']);
        Route::resource('buildings', BuildingController::class)->except('show');
        Route::resource('buildings.floors', FloorController::class)
            ->except('show')
            ->scoped(['floor' => 'id']);
        Route::get('buildings/{building}/floors/{floor}/plan', [FloorPlanController::class, 'edit'])
            ->scopeBindings()
            ->name('buildings.floors.plan.edit');
        Route::post('buildings/{building}/floors/{floor}/plan', [FloorPlanController::class, 'store'])
            ->scopeBindings()
            ->name('buildings.floors.plan.store');
        Route::patch('buildings/{building}/floors/{floor}/plan/coordinates', [FloorPlanController::class, 'updateCoordinates'])
            ->scopeBindings()
            ->name('buildings.floors.plan.coordinates');
        Route::resource('buildings.floors.rooms', RoomController::class)
            ->except('show')
            ->scoped(['floor' => 'id', 'room' => 'id']);
        Route::resource('buildings.schedules', BuildingScheduleController::class)
            ->except('show')
            ->scoped(['schedule' => 'id']);
        Route::resource('buildings.floors.rooms.schedules', RoomScheduleController::class)
            ->except('show')
            ->scoped(['floor' => 'id', 'room' => 'id', 'schedule' => 'id']);
        Route::resource('notices', NoticeController::class)->except('show');
        Route::patch('notices/{notice}/retire', [NoticeController::class, 'retire'])
            ->name('notices.retire');
        Route::resource('buildings.photos', BuildingPhotoController::class)
            ->only(['index', 'store', 'destroy'])
            ->scoped(['photo' => 'id']);
        Route::patch('buildings/{building}/photos/{photo}/order', [BuildingPhotoController::class, 'order'])
            ->scopeBindings()
            ->name('buildings.photos.order');
        Route::resource('buildings.floors.photos', FloorPhotoController::class)
            ->only(['index', 'store', 'destroy'])
            ->scoped(['floor' => 'id', 'photo' => 'id']);
        Route::patch('buildings/{building}/floors/{floor}/photos/{photo}/order', [FloorPhotoController::class, 'order'])
            ->scopeBindings()
            ->name('buildings.floors.photos.order');
        Route::resource('buildings.floors.rooms.photos', RoomPhotoController::class)
            ->only(['index', 'store', 'destroy'])
            ->scoped(['floor' => 'id', 'room' => 'id', 'photo' => 'id']);
        Route::patch(
            'buildings/{building}/floors/{floor}/rooms/{room}/photos/{photo}/order',
            [RoomPhotoController::class, 'order']
        )->scopeBindings()->name('buildings.floors.rooms.photos.order');
    });
});

if (app()->environment(['local', 'testing'])) {
    require __DIR__.'/pruebas.php';
}
