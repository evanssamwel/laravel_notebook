<?php

use App\Http\Controllers\AccountController;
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

    Route::get('/search', [NoteBookController::class, 'globalSearch'])->name('diary.search');
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::patch('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/account/export-zip', [NoteBookController::class, 'exportAccountZip'])->name('account.export-zip');

    Route::get('/notebook', [NoteBookController::class, 'index'])->name('notebook.index');
    Route::get('/notebook/create', [NoteBookController::class, 'create'])->name('notebook.create');
    Route::post('/notebook/import', [NoteBookController::class, 'import'])->name('notebook.import');
    Route::post('/notebook', [NoteBookController::class, 'store'])->name('notebook.store');
    Route::get('/notebook/{notebook}', [NoteBookController::class, 'show'])->name('notebook.show');
    Route::patch('/notebook/{notebook}', [NoteBookController::class, 'update'])->name('notebook.update');
    Route::delete('/notebook/{notebook}', [NoteBookController::class, 'destroy'])->name('notebook.destroy');

    Route::get('/notebook/{notebook}/insights', [NoteBookController::class, 'insights'])->name('notebook.insights');
    Route::get('/notebook/{notebook}/trash', [NoteBookController::class, 'trash'])->name('notebook.trash');
    Route::delete('/notebook/{notebook}/trash', [NoteBookController::class, 'emptyTrash'])->name('notebook.trash.empty');
    Route::get('/notebook/{notebook}/export', [NoteBookController::class, 'export'])->name('notebook.export');
    Route::get('/notebook/{notebook}/print', [NoteBookController::class, 'printView'])->name('notebook.print');

    Route::post('/notebook/{notebook}/lock', [NoteBookController::class, 'lock'])->name('notebook.lock');
    Route::post('/notebook/{notebook}/unlock', [NoteBookController::class, 'unlock'])->name('notebook.unlock');
    Route::delete('/notebook/{notebook}/lock', [NoteBookController::class, 'removeLock'])->name('notebook.lock.remove');

    Route::post('/note', [NoteController::class, 'store'])->name('note.store');
    Route::patch('/note/{note}', [NoteController::class, 'update'])->name('note.update');
    Route::delete('/note/{note}', [NoteController::class, 'destroy'])->name('note.destroy');
    Route::post('/note/{id}/restore', [NoteController::class, 'restore'])->name('note.restore');
    Route::delete('/note/{id}/force', [NoteController::class, 'forceDestroy'])->name('note.force-destroy');

    Route::get('/note/{note}/revisions', [NoteController::class, 'revisions'])->name('note.revisions');
    Route::post('/note/{note}/revisions/{revision}/restore', [NoteController::class, 'restoreRevision'])->name('note.revisions.restore');

    Route::post('/note/{note}/photos', [NoteController::class, 'addPhoto'])->name('note.photos.store');
    Route::patch('/note/{note}/photos/{photoId}', [NoteController::class, 'updatePhoto'])->name('note.photos.update');
    Route::delete('/note/{note}/photos/{photoId}', [NoteController::class, 'deletePhoto'])->name('note.photos.destroy');

    Route::post('/note/{note}/voice-memos', [NoteController::class, 'addVoiceMemo'])->name('note.voice.store');
    Route::patch('/note/{note}/voice-memos/{memoId}', [NoteController::class, 'updateVoiceMemo'])->name('note.voice.update');
    Route::delete('/note/{note}/voice-memos/{memoId}', [NoteController::class, 'deleteVoiceMemo'])->name('note.voice.destroy');

    Route::post('/upload', [NoteBookController::class, 'upload'])->name('upload');
});
