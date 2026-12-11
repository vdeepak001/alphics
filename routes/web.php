<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('pages.auth.login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('admin-users', 'pages::admin.admin-users')
        ->middleware('super_admin')
        ->name('admin-users.index');
    Route::livewire('courses', 'pages::admin.courses')->name('courses.index');
    Route::livewire('leads', 'pages::admin.leads')
        ->middleware('leads_access')
        ->name('leads.index');
    Route::livewire('leads/{lead}', 'pages::admin.lead-details')
        ->middleware('leads_access')
        ->name('leads.show');
    Route::livewire('students', 'pages::admin.students')->name('students.index');
    Route::livewire('reports', 'pages::admin.reports')
        ->middleware('super_admin')
        ->name('reports.index');
    Route::livewire('teacher-panel', 'pages::admin.teacher-panel')->name('teacher-panel.index');
});

require __DIR__.'/settings.php';
