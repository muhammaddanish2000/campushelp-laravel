<?php

use App\Http\Controllers\AuthController;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/', [
        AuthController::class,
        'showLoginForm',
    ])->name('home');

    Route::get('/login', [
        AuthController::class,
        'showLoginForm',
    ])->name('login');

    Route::post('/login', [
        AuthController::class,
        'login',
    ])->middleware('throttle:30,1')
      ->name('login.submit');

});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::post('/logout', [
        AuthController::class,
        'logout',
    ])->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Personal Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', function (Request $request) {

        $tickets = Ticket::query()
            ->requestedBy($request->user()->id);

        return view('dashboard', [
            'pageTitle' => 'My Dashboard',
            'totalTickets' => (clone $tickets)->count(),
            'openTickets' => (clone $tickets)->open()->count(),
            'resolvedTickets' => (clone $tickets)->resolved()->count(),
            'overdueTickets' => (clone $tickets)->overdue()->count(),
        ]);

    })->middleware(
        RoleMiddleware::class.':admin,ict_officer,requester'
    )->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | ICT Officer Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/staff/dashboard', function (Request $request) {

        $tickets = Ticket::query()
            ->assignedTo($request->user()->id);

        return view('dashboard', [
            'pageTitle' => 'ICT Operations',
            'totalTickets' => (clone $tickets)->count(),
            'openTickets' => (clone $tickets)->open()->count(),
            'resolvedTickets' => (clone $tickets)->resolved()->count(),
            'overdueTickets' => (clone $tickets)->overdue()->count(),
        ]);

    })->middleware(
        RoleMiddleware::class.':admin,ict_officer'
    )->name('staff.dashboard');

    /*
    |--------------------------------------------------------------------------
    | Administrator Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/dashboard', function () {

        return view('dashboard', [
            'pageTitle' => 'Administration',
            'totalTickets' => Ticket::count(),
            'openTickets' => Ticket::open()->count(),
            'resolvedTickets' => Ticket::resolved()->count(),
            'overdueTickets' => Ticket::overdue()->count(),
        ]);

    })->middleware(
        RoleMiddleware::class.':admin'
    )->name('admin.dashboard');

});

Route::middleware(['auth', RoleMiddleware::class.':admin,ict_officer,requester'])
    ->controller(\App\Http\Controllers\TicketController::class)
    ->prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{ticket}', 'show')->name('show');
        Route::patch('/{ticket}/assign', 'assign')->name('assign');
        Route::patch('/{ticket}/status', 'status')->name('status');
        Route::post('/{ticket}/comments', 'comment')->name('comment');
    });

Route::get('/admin/sla', \App\Http\Controllers\SlaReportController::class)
    ->middleware(['auth', RoleMiddleware::class.':admin'])
    ->name('admin.sla');

Route::middleware(['auth', RoleMiddleware::class.':admin'])
    ->controller(\App\Http\Controllers\SlaCalendarController::class)
    ->prefix('admin/calendar')->name('calendar.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });

Route::middleware(['auth', RoleMiddleware::class.':admin'])
    ->controller(\App\Http\Controllers\SlaSettingsController::class)
    ->group(function () {
        Route::get('/admin/sla/settings', 'index')->name('sla.settings');
        Route::put('/admin/sla/settings', 'update')->name('sla.settings.update');
    });
