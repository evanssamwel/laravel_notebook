<?php

namespace App\Services;

use App\Models\Note;
use App\Models\NoteBook;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class AccountZipExporter
{
    public function __construct(
        private readonly JournalExporter $journalExporter
    ) {}

    public function buildForUser(User $user): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP zip extension is required to export ZIP archives.');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'diary_archive_');
        if ($tmpPath === false) {
            throw new RuntimeException('Unable to create temporary file for ZIP archive.');
        }

        $zipPath = $tmpPath.'.zip';
        @unlink($tmpPath);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to open ZIP archive for writing.');
        }

        $notebooks = $user->notebooks()->latest()->get();
        $usedSlugs = [];
        $manifestJournals = [];
        $skippedLocked = [];
        $bundledMedia = [];
        $disk = Storage::disk('public');

        foreach ($notebooks as $notebook) {
            if (! $notebook->is_unlocked) {
                $skippedLocked[] = $notebook->title;

                continue;
            }

            $notes = $notebook->notes()
                ->orderByRaw('COALESCE(entry_date, substr(created_at, 1, 10)) DESC')
                ->orderByDesc('id')
                ->get();

            $slug = $this->uniqueSlug($notebook->title, $usedSlugs);
            $jsonPayload = $this->journalExporter->toJsonPayload($notebook, $notes);
            $markdown = $this->journalExporter->toMarkdown($notebook, $notes);

            $zip->addFromString(
                "journals/{$slug}.json",
                (string) json_encode($jsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );
            $zip->addFromString("journals/{$slug}.md", $markdown);

            $manifestJournals[] = [
                'title' => $notebook->title,
                'slug' => $slug,
                'entry_count' => $notes->count(),
                'files' => [
                    'json' => "journals/{$slug}.json",
                    'markdown' => "journals/{$slug}.md",
                ],
            ];

            foreach ($notes as $note) {
                foreach ($this->extractStoragePaths($note) as $relativePath) {
                    if (isset($bundledMedia[$relativePath])) {
                        continue;
                    }
                    if (! $disk->exists($relativePath)) {
                        continue;
                    }

                    $contents = $disk->get($relativePath);
                    if ($contents !== null) {
                        $zip->addFromString('media/'.$relativePath, $contents);
                        $bundledMedia[$relativePath] = true;
                    }
                }
            }
        }

        $manifest = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'journals' => $manifestJournals,
            'media_files_count' => count($bundledMedia),
            'skipped_locked_journals' => $skippedLocked,
        ];

        $zip->addFromString(
            'account-backup.json',
            (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $readmeLines = [
            'Laravel Notebook — Full Offline Archive',
            '=======================================',
            'Account: '.$user->name.' <'.$user->email.'>',
            'Exported: '.now()->format('F j, Y H:i:s T'),
            'Journals included: '.count($manifestJournals),
            'Media files bundled (photos & voice memos): '.count($bundledMedia),
            '',
            'Contents:',
            '- account-backup.json : Archive manifest',
            '- journals/*.md       : Readable Markdown copy of each journal',
            '- journals/*.json     : Re-importable JSON backup of each journal',
            '- media/*             : Pinned Polaroid photos, inline images, and voice memos',
        ];

        if ($skippedLocked !== []) {
            $readmeLines[] = '';
            $readmeLines[] = 'Skipped locked journals (unlock before exporting if you want them included):';
            foreach ($skippedLocked as $lockedTitle) {
                $readmeLines[] = '  - '.$lockedTitle;
            }
        }

        $zip->addFromString('README.txt', implode("\n", $readmeLines)."\n");
        $zip->close();

        return $zipPath;
    }

    /**
     * @param  array<string, bool>  $usedSlugs
     */
    private function uniqueSlug(string $title, array &$usedSlugs): string
    {
        $base = Str::slug($title) ?: 'journal';
        $candidate = $base;
        $counter = 2;

        while (isset($usedSlugs[$candidate])) {
            $candidate = $base.'-'.$counter;
            $counter++;
        }

        $usedSlugs[$candidate] = true;

        return $candidate;
    }

    /**
     * @return array<int, string>
     */
    private function extractStoragePaths(Note $note): array
    {
        $paths = [];

        if (is_array($note->photos)) {
            foreach ($note->photos as $photo) {
                $normalized = $this->normalizePublicStoragePath($photo['url'] ?? null);
                if ($normalized !== null) {
                    $paths[] = $normalized;
                }
            }
        }

        if (is_array($note->voice_memos)) {
            foreach ($note->voice_memos as $memo) {
                $normalized = $this->normalizePublicStoragePath($memo['url'] ?? null);
                if ($normalized !== null) {
                    $paths[] = $normalized;
                }
            }
        }

        $html = (string) ($note->content ?? '');
        if ($html !== '' && preg_match_all('/src=["\']([^"\']+)["\']/i', $html, $matches)) {
            foreach ($matches[1] as $src) {
                $normalized = $this->normalizePublicStoragePath($src);
                if ($normalized !== null) {
                    $paths[] = $normalized;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    private function normalizePublicStoragePath(mixed $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $path = parse_url(trim($url), PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/storage/')) {
            return null;
        }

        $relative = ltrim(substr($path, strlen('/storage/')), '/');
        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0")) {
            return null;
        }

        return $relative;
    }
}
