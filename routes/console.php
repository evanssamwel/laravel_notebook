<?php

use App\Models\Note;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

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

Artisan::command('diary:backup {--keep=14 : Number of recent snapshots to keep}', function () {
    $databasePath = (string) config('database.connections.sqlite.database');

    if ($databasePath === '' || $databasePath === ':memory:' || ! is_file($databasePath)) {
        $this->error('SQLite database file not found at: '.$databasePath);

        return 1;
    }

    $backupDir = storage_path('app/backups');
    File::ensureDirectoryExists($backupDir);

    $filename = 'diary-'.now()->format('Y-m-d-His').'.sqlite';
    $targetPath = $backupDir.'/'.$filename;

    $pdo = DB::connection('sqlite')->getPdo();
    $escaped = str_replace("'", "''", $targetPath);
    $pdo->exec("VACUUM INTO '{$escaped}'");

    $keep = max(1, (int) $this->option('keep'));
    $snapshots = collect(File::files($backupDir))
        ->filter(fn ($file) => str_ends_with($file->getFilename(), '.sqlite'))
        ->sortByDesc(fn ($file) => $file->getMTime())
        ->values();

    foreach ($snapshots->slice($keep) as $old) {
        File::delete($old->getPathname());
    }

    $this->info("SQLite backup saved to {$targetPath}");

    return 0;
})->purpose('Create a consistent SQLite snapshot of your journals in storage/app/backups');
