<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\NoteBook;
use App\Models\NoteRevision;
use App\Services\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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
            'location' => ['nullable', 'string', 'max:120'],
            'weather' => ['nullable', 'string', 'max:80'],
            'mood' => ['nullable', 'string', Rule::in(Note::MOODS)],
            'tags' => ['nullable', 'array', 'max:12'],
            'tags.*' => ['string', 'max:32'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        /** @var NoteBook $notebook */
        $notebook = $request->user()->notebooks()->findOrFail($validated['note_book_id']);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $entryDate = $validated['entry_date'] ?? now()->toDateString();
        $defaultTitle = Carbon::parse($entryDate)->format('F j, Y');

        $note = Note::create([
            'title' => $request->filled('title') ? trim((string) $validated['title']) : $defaultTitle,
            'content' => $this->sanitizer->sanitize($validated['content'] ?? null),
            'entry_date' => $entryDate,
            'location' => isset($validated['location']) ? trim((string) $validated['location']) ?: null : null,
            'weather' => isset($validated['weather']) ? trim((string) $validated['weather']) ?: null : null,
            'mood' => $validated['mood'] ?? null,
            'tags' => $this->normalizeTags($validated['tags'] ?? []),
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'photos' => [],
            'voice_memos' => [],
            'note_book_id' => $notebook->id,
        ]);

        $fresh = $note->fresh()->loadCount('revisions');

        return response()->json($fresh, 200);
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'entry_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'location' => ['sometimes', 'nullable', 'string', 'max:120'],
            'weather' => ['sometimes', 'nullable', 'string', 'max:80'],
            'mood' => ['sometimes', 'nullable', 'string', Rule::in(Note::MOODS)],
            'tags' => ['sometimes', 'nullable', 'array', 'max:12'],
            'tags.*' => ['string', 'max:32'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        $sanitizedContent = $this->sanitizer->sanitize($validated['content'] ?? null);
        $newTitle = trim($validated['title']);

        $this->maybeCaptureRevision($note, $newTitle, $sanitizedContent);

        $payload = [
            'title' => $newTitle,
            'content' => $sanitizedContent,
        ];

        if (array_key_exists('entry_date', $validated)) {
            $payload['entry_date'] = $validated['entry_date'];
        }

        if (array_key_exists('location', $validated)) {
            $loc = trim((string) ($validated['location'] ?? ''));
            $payload['location'] = $loc !== '' ? $loc : null;
        }

        if (array_key_exists('weather', $validated)) {
            $w = trim((string) ($validated['weather'] ?? ''));
            $payload['weather'] = $w !== '' ? $w : null;
        }

        if (array_key_exists('mood', $validated)) {
            $payload['mood'] = $validated['mood'] ?: null;
        }

        if (array_key_exists('tags', $validated)) {
            $payload['tags'] = $this->normalizeTags($validated['tags'] ?? []);
        }

        if (array_key_exists('is_pinned', $validated)) {
            $payload['is_pinned'] = (bool) $validated['is_pinned'];
        }

        $note->update($payload);

        return response()->json($note->fresh()->loadCount('revisions'), 200);
    }

    public function destroy(Request $request, Note $note): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $note->delete();

        return response()->json(['trashed' => true], 200);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $note = Note::onlyTrashed()->findOrFail($id);
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $note->restore();

        return response()->json($note->fresh()->loadCount('revisions'), 200);
    }

    public function forceDestroy(Request $request, int $id): JsonResponse
    {
        $note = Note::withTrashed()->findOrFail($id);
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $note->forceDelete();

        return response()->json(['deleted' => true], 200);
    }

    public function revisions(Request $request, Note $note): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        return response()->json($note->revisions()->limit(25)->get(), 200);
    }

    public function restoreRevision(Request $request, Note $note, NoteRevision $revision): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null && (int) $revision->note_id === (int) $note->id, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $this->storeRevisionSnapshot($note);

        $note->update([
            'title' => $revision->title,
            'content' => $revision->content,
            'entry_date' => $revision->entry_date_value ?? $note->entry_date_value,
            'mood' => $revision->mood,
            'tags' => $revision->tags ?? [],
        ]);

        return response()->json($note->fresh()->loadCount('revisions'), 200);
    }

    public function addPhoto(Request $request, Note $note): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:140'],
        ]);

        $photos = is_array($note->photos) ? $note->photos : [];
        if (count($photos) >= 20) {
            return response()->json(['message' => 'You can pin up to 20 photos per entry.'], 422);
        }

        $path = $validated['photo']->store('uploads/'.$request->user()->id.'/polaroids', 'public');
        $rotations = [-2.2, 1.8, -1.4, 2.1, -0.9, 1.3];
        $rotation = $rotations[count($photos) % count($rotations)];

        $photoItem = [
            'id' => (string) Str::uuid(),
            'url' => '/storage/'.$path,
            'caption' => trim((string) ($validated['caption'] ?? '')),
            'rotation' => $rotation,
        ];

        $photos[] = $photoItem;
        $note->update(['photos' => $photos]);

        return response()->json([
            'photo' => $photoItem,
            'photos' => $photos,
        ], 201);
    }

    public function updatePhoto(Request $request, Note $note, string $photoId): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:140'],
        ]);

        $photos = is_array($note->photos) ? $note->photos : [];
        $found = false;

        foreach ($photos as &$photo) {
            if (($photo['id'] ?? null) === $photoId) {
                $photo['caption'] = trim((string) ($validated['caption'] ?? ''));
                $found = true;
                break;
            }
        }
        unset($photo);

        abort_unless($found, 404);

        $note->update(['photos' => $photos]);

        return response()->json(['photos' => $photos], 200);
    }

    public function deletePhoto(Request $request, Note $note, string $photoId): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $photos = is_array($note->photos) ? $note->photos : [];
        $remaining = array_values(array_filter($photos, fn ($photo) => ($photo['id'] ?? null) !== $photoId));

        $note->update(['photos' => $remaining]);

        return response()->json(['photos' => $remaining], 200);
    }

    public function addVoiceMemo(Request $request, Note $note): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $validated = $request->validate([
            'audio' => [
                'required',
                'file',
                'max:15360',
                'mimetypes:audio/webm,video/webm,audio/ogg,application/ogg,audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/mp4,audio/x-m4a,audio/aac',
            ],
            'title' => ['nullable', 'string', 'max:120'],
            'duration' => ['nullable', 'numeric', 'min:0', 'max:3600'],
        ]);

        $memos = is_array($note->voice_memos) ? $note->voice_memos : [];
        if (count($memos) >= 12) {
            return response()->json(['message' => 'You can attach up to 12 voice memos per entry.'], 422);
        }

        $ext = strtolower((string) $validated['audio']->getClientOriginalExtension());
        if (! in_array($ext, ['webm', 'ogg', 'oga', 'mp3', 'wav', 'm4a', 'mp4', 'aac'], true)) {
            $ext = 'webm';
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $path = $validated['audio']->storeAs('uploads/'.$request->user()->id.'/voice', $filename, 'public');

        $memoItem = [
            'id' => (string) Str::uuid(),
            'url' => '/storage/'.$path,
            'title' => trim((string) ($validated['title'] ?? '')) ?: 'Voice reflection '.(count($memos) + 1),
            'duration' => isset($validated['duration']) ? (int) round((float) $validated['duration']) : null,
            'created_at' => now()->format('h:ia'),
        ];

        $memos[] = $memoItem;
        $note->update(['voice_memos' => $memos]);

        return response()->json([
            'memo' => $memoItem,
            'voice_memos' => $memos,
        ], 201);
    }

    public function updateVoiceMemo(Request $request, Note $note, string $memoId): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
        ]);

        $memos = is_array($note->voice_memos) ? $note->voice_memos : [];
        $found = false;

        foreach ($memos as &$memo) {
            if (($memo['id'] ?? null) === $memoId) {
                $memo['title'] = trim($validated['title']);
                $found = true;
                break;
            }
        }
        unset($memo);

        abort_unless($found, 404);

        $note->update(['voice_memos' => $memos]);

        return response()->json(['voice_memos' => $memos], 200);
    }

    public function deleteVoiceMemo(Request $request, Note $note, string $memoId): JsonResponse
    {
        $notebook = $note->notebook()->where('user_id', $request->user()->id)->first();
        abort_unless($notebook !== null, 404);

        if (! $notebook->is_unlocked) {
            return response()->json(['locked' => true, 'message' => 'This journal is locked.'], 423);
        }

        $memos = is_array($note->voice_memos) ? $note->voice_memos : [];
        $remaining = array_values(array_filter($memos, fn ($memo) => ($memo['id'] ?? null) !== $memoId));

        $note->update(['voice_memos' => $remaining]);

        return response()->json(['voice_memos' => $remaining], 200);
    }

    private function maybeCaptureRevision(Note $note, string $newTitle, ?string $newContent): void
    {
        $oldContent = (string) ($note->content ?? '');
        $oldTitle = (string) ($note->title ?? '');

        if ($oldContent === '' && $oldTitle === $newTitle) {
            return;
        }

        if ($oldContent === (string) ($newContent ?? '') && $oldTitle === $newTitle) {
            return;
        }

        $latest = $note->revisions()->first();
        if ($latest) {
            $sameAsLatest = $latest->title === $oldTitle && (string) ($latest->content ?? '') === $oldContent;
            if ($sameAsLatest) {
                return;
            }

            $deltaChars = abs(mb_strlen(strip_tags($oldContent)) - mb_strlen(strip_tags((string) ($newContent ?? ''))));
            $recentlySnapshotted = $latest->created_at && $latest->created_at->gt(now()->subMinutes(5));
            if ($recentlySnapshotted && $deltaChars < 60 && $oldTitle === $newTitle) {
                return;
            }
        }

        $this->storeRevisionSnapshot($note);
    }

    private function storeRevisionSnapshot(Note $note): void
    {
        NoteRevision::create([
            'note_id' => $note->id,
            'title' => $note->title,
            'content' => $note->content,
            'entry_date' => $note->entry_date_value,
            'mood' => $note->mood,
            'tags' => $note->tags ?? [],
            'created_at' => now(),
        ]);

        $keepIds = $note->revisions()->limit(25)->pluck('id')->all();
        if ($keepIds !== []) {
            $note->revisions()->whereNotIn('id', $keepIds)->delete();
        }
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
