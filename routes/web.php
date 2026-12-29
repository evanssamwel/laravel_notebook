<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\NoteBookController;
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/notebook', [NoteBookController::class, 'index'])->name('notebook.index');
    Route::get('/notebook/create', [NoteBookController::class, 'create'])->name('notebook.create');
    Route::post('/notebook/import', [NoteBookController::class, 'import'])->name('notebook.import');
    Route::post('/notebook', [NoteBookController::class, 'store'])->name('notebook.store');
    Route::get('/notebook/{notebook}', [NoteBookController::class, 'show'])->name('notebook.show');
    Route::patch('/notebook/{notebook}', [NoteBookController::class, 'update'])->name('notebook.update');
    Route::delete('/notebook/{notebook}', [NoteBookController::class, 'destroy'])->name('notebook.destroy');

    Route::get('/notebook/{notebook}/trash', [NoteBookController::class, 'trash'])->name('notebook.trash');
    Route::delete('/notebook/{notebook}/trash', [NoteBookController::class, 'emptyTrash'])->name('notebook.trash.empty');
    Route::get('/notebook/{notebook}/export', [NoteBookController::class, 'export'])->name('notebook.export');

    Route::post('/note', [NoteController::class, 'store'])->name('note.store');
    Route::patch('/note/{note}', [NoteController::class, 'update'])->name('note.update');
    Route::delete('/note/{note}', [NoteController::class, 'destroy'])->name('note.destroy');
    Route::post('/note/{id}/restore', [NoteController::class, 'restore'])->name('note.restore');
    Route::delete('/note/{id}/force', [NoteController::class, 'forceDestroy'])->name('note.force-destroy');

    Route::post('/upload', [NoteBookController::class, 'upload'])->name('upload');
});
