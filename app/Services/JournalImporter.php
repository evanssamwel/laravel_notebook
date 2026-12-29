<?php

namespace App\Services;

use App\Models\Note;
use App\Models\NoteBook;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class JournalImporter
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{notebook: NoteBook, imported_count: int}
     */
    public function importJson(User $user, array $payload): array
    {
        $journalMeta = is_array($payload['journal'] ?? null) ? $payload['journal'] : [];
        $entries = $payload['entries'] ?? null;

        if (! is_array($entries)) {
            throw new InvalidArgumentException('Backup file is missing an "entries" array.');
        }

        $baseTitle = trim((string) ($journalMeta['title'] ?? 'Imported Journal'));
        if ($baseTitle === '') {
            $baseTitle = 'Imported Journal';
        }

        $paperColor = in_array($journalMeta['paper_color'] ?? '', NoteBook::PAPER_COLORS, true)
            ? $journalMeta['paper_color']
            : 'linen';

        $fontFamily = in_array($journalMeta['font_family'] ?? '', NoteBook::FONT_FAMILIES, true)
            ? $journalMeta['font_family']
            : 'serif';

        $hasRichColumns = Schema::hasColumn('notes', 'is_pinned') && Schema::hasColumn('notes', 'photos');

        return DB::transaction(function () use ($user, $baseTitle, $paperColor, $fontFamily, $entries, $hasRichColumns) {
            $uniqueTitle = $this->resolveUniqueTitle($user, $baseTitle);

            $notebook = NoteBook::create([
                'user_id' => $user->id,
                'title' => $uniqueTitle,
                'paper_color' => $paperColor,
                'font_family' => $fontFamily,
            ]);

            $importedCount = 0;

            foreach ($entries as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $entryDate = $this->parseDate($item['entry_date'] ?? null);
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    $title = Carbon::parse($entryDate)->format('F j, Y');
                }

                $rawHtml = is_string($item['content_html'] ?? null)
                    ? $item['content_html']
                    : (is_string($item['content'] ?? null) ? $item['content'] : null);

                $mood = is_string($item['mood'] ?? null) && in_array($item['mood'], Note::MOODS, true)
                    ? $item['mood']
                    : null;

                $tags = $this->normalizeTags(is_array($item['tags'] ?? null) ? $item['tags'] : []);

                $attributes = [
                    'note_book_id' => $notebook->id,
                    'title' => mb_substr($title, 0, 255),
                    'content' => $this->sanitizer->sanitize($rawHtml),
                    'entry_date' => $entryDate,
                    'mood' => $mood,
                    'tags' => $tags,
                ];

                if ($hasRichColumns) {
                    $attributes['is_pinned'] = (bool) ($item['is_pinned'] ?? false);
                    $attributes['photos'] = $this->sanitizePhotos($item['photos'] ?? []);
                }

                Note::create($attributes);
                $importedCount++;
            }

            $notebook->notes_count = $importedCount;
            $notebook->trashed_notes_count = 0;

            return [
                'notebook' => $notebook,
                'imported_count' => $importedCount,
            ];
        });
    }

    private function resolveUniqueTitle(User $user, string $baseTitle): string
    {
        $existing = $user->notebooks()->pluck('title')->all();
        if (! in_array($baseTitle, $existing, true)) {
            return $baseTitle;
        }

        $candidate = $baseTitle.' (Imported)';
        $suffix = 2;
        while (in_array($candidate, $existing, true)) {
            $candidate = $baseTitle." (Imported {$suffix})";
            $suffix++;
        }

        return mb_substr($candidate, 0, 255);
    }

    private function parseDate(mixed $value): string
    {
        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (\Throwable) {
                // fallback to today
            }
        }

        return now()->toDateString();
    }

    /**
     * @param  array<int, mixed>  $tags
     * @return array<int, string>
     */
    private function normalizeTags(array $tags): array
    {
        $cleaned = [];
        foreach ($tags as $tag) {
            if (! is_string($tag)) {
                continue;
            }
            $value = mb_strtolower(trim(ltrim($tag, '#')));
            if ($value !== '' && ! in_array($value, $cleaned, true)) {
                $cleaned[] = mb_substr($value, 0, 32);
            }
        }

        return array_slice($cleaned, 0, 12);
    }

    /**
     * @param  mixed  $photos
     * @return array<int, array<string, mixed>>
     */
    private function sanitizePhotos(mixed $photos): array
    {
        if (! is_array($photos)) {
            return [];
        }

        $safe = [];
        foreach ($photos as $photo) {
            if (! is_array($photo)) {
                continue;
            }
            $url = trim((string) ($photo['url'] ?? ''));
            if ($url === '' || (! str_starts_with($url, '/storage/') && ! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://'))) {
                continue;
            }
            $safe[] = [
                'id' => is_string($photo['id'] ?? null) && $photo['id'] !== '' ? $photo['id'] : uniqid('photo_', true),
                'url' => $url,
                'caption' => mb_substr(trim((string) ($photo['caption'] ?? '')), 0, 140),
                'rotation' => max(-4, min(4, (float) ($photo['rotation'] ?? 0))),
            ];
        }

        return array_slice($safe, 0, 20);
    }
}
