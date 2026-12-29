<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'note_book_id' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'entry_date' => ['nullable', 'date_format:Y-m-d'],
            'mood' => ['nullable', 'string', Rule::in(Note::MOODS)],
            'tags' => ['nullable', 'array', 'max:12'],
            'tags.*' => ['string', 'max:32'],
        ]);

        $notebook = $request->user()->notebooks()->findOrFail($validated['note_book_id']);

        $entryDate = $validated['entry_date'] ?? now()->toDateString();
        $defaultTitle = Carbon::parse($entryDate)->format('F j, Y');

        $note = Note::create([
            'title' => $request->filled('title') ? trim((string) $validated['title']) : $defaultTitle,
            'content' => $this->sanitizer->sanitize($validated['content'] ?? null),
            'entry_date' => $entryDate,
            'mood' => $validated['mood'] ?? null,
            'tags' => $this->normalizeTags($validated['tags'] ?? []),
            'note_book_id' => $notebook->id,
        ]);

        return response()->json($note->fresh(), 200);
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        abort_unless($note->notebook()->where('user_id', $request->user()->id)->exists(), 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'entry_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'mood' => ['sometimes', 'nullable', 'string', Rule::in(Note::MOODS)],
            'tags' => ['sometimes', 'nullable', 'array', 'max:12'],
            'tags.*' => ['string', 'max:32'],
        ]);

        $payload = [
            'title' => trim($validated['title']),
            'content' => $this->sanitizer->sanitize($validated['content'] ?? null),
        ];

        if (array_key_exists('entry_date', $validated)) {
            $payload['entry_date'] = $validated['entry_date'];
        }

        if (array_key_exists('mood', $validated)) {
            $payload['mood'] = $validated['mood'] ?: null;
        }

        if (array_key_exists('tags', $validated)) {
            $payload['tags'] = $this->normalizeTags($validated['tags'] ?? []);
        }

        $note->update($payload);

        return response()->json($note->fresh(), 200);
    }

    public function destroy(Request $request, Note $note): JsonResponse
    {
        abort_unless($note->notebook()->where('user_id', $request->user()->id)->exists(), 404);

        $note->delete();

        return response()->json(['trashed' => true], 200);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $note = Note::onlyTrashed()->findOrFail($id);
        abort_unless($note->notebook()->where('user_id', $request->user()->id)->exists(), 404);

        $note->restore();

        return response()->json($note->fresh(), 200);
    }

    public function forceDestroy(Request $request, int $id): JsonResponse
    {
        $note = Note::withTrashed()->findOrFail($id);
        abort_unless($note->notebook()->where('user_id', $request->user()->id)->exists(), 404);

        $note->forceDelete();

        return response()->json(['deleted' => true], 200);
    }

    /**
     * @param  array<int, string>|null  $tags
     * @return array<int, string>
     */
    private function normalizeTags(?array $tags): array
    {
        if (! is_array($tags)) {
            return [];
        }

        $cleaned = [];
        foreach ($tags as $tag) {
            $value = trim(ltrim((string) $tag, '#'));
            $value = preg_replace('/\s+/', ' ', $value) ?? $value;
            $value = mb_strtolower($value);
            if ($value !== '' && ! in_array($value, $cleaned, true)) {
                $cleaned[] = mb_substr($value, 0, 32);
            }
        }

        return array_slice($cleaned, 0, 12);
    }
}
