<?php

use App\Models\Note;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('diary:encrypt-existing', function () {
    $encrypted = 0;

    Note::withTrashed()->chunkById(100, function ($notes) use (&$encrypted) {
        foreach ($notes as $note) {
            $raw = DB::table('notes')->where('id', $note->id)->value('content');
            if (is_string($raw) && $raw !== '' && ! str_starts_with($raw, 'enc::')) {
                $note->content = $note->content;
                $note->saveQuietly();
                $encrypted++;
            }
        }
    });

    $this->info("Encrypted {$encrypted} legacy diary entries.");
})->purpose('Encrypt any legacy plaintext diary entries in SQLite');
