<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return view('pages.auth.login');
    }

    return auth()->user()?->isAccounts()
        ? redirect()->route('reports.index')
        : redirect()->route('dashboard');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        if (auth()->user()?->isAccounts()) {
            return redirect()->route('reports.index');
        }

        return view('dashboard');
    })->name('dashboard');

    Route::livewire('admin-users', 'pages::admin.admin-users')
        ->middleware('super_admin')
        ->name('admin-users.index');
    Route::livewire('courses', 'pages::admin.courses')
        ->middleware('not_accounts')
        ->name('courses.index');
    Route::livewire('teachers', 'pages::admin.teachers')
        ->middleware('leads_access')
        ->name('teachers.index');
    Route::livewire('leads', 'pages::admin.leads')
        ->middleware('leads_access')
        ->name('leads.index');
    Route::livewire('leads/{lead}', 'pages::admin.lead-details')
        ->middleware('leads_access')
        ->name('leads.show');
    Route::livewire('students', 'pages::admin.students')
        ->middleware('not_accounts')
        ->name('students.index');
    Route::livewire('reports', 'pages::admin.reports')
        ->middleware('reports_access')
        ->name('reports.index');
    Route::livewire('teacher-panel', 'pages::admin.teacher-panel')->name('teacher-panel.index');
});

require __DIR__.'/settings.php';
