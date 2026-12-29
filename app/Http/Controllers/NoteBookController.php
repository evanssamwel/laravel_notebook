<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\NoteBook;
use App\Services\AccountZipExporter;
use App\Services\JournalExporter;
use App\Services\JournalImporter;
use App\Services\JournalInsightsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NoteBookController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(NoteBook::userNotebooks(), 200);
        }

        return view('home');
    }

    public function create(): View
    {
        return view('notebook.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('note_books', 'title')
                    ->where(fn ($query) => $query
                        ->where('user_id', $request->user()->id)
                        ->whereNull('deleted_at')),
            ],
            'paper_color' => ['sometimes', 'string', Rule::in(NoteBook::PAPER_COLORS)],
            'font_family' => ['sometimes', 'string', Rule::in(NoteBook::FONT_FAMILIES)],
            'cover_color' => ['sometimes', 'string', Rule::in(NoteBook::COVER_COLORS)],
            'cover_texture' => ['sometimes', 'string', Rule::in(NoteBook::COVER_TEXTURES)],
        ]);

        $notebook = NoteBook::create([
            'title' => trim($validated['title']),
            'user_id' => $request->user()->id,
            'paper_color' => $validated['paper_color'] ?? 'linen',
            'font_family' => $validated['font_family'] ?? 'serif',
            'cover_color' => $validated['cover_color'] ?? 'walnut',
            'cover_texture' => $validated['cover_texture'] ?? 'linen',
        ]);

        $notebook->notes_count = 0;
        $notebook->trashed_notes_count = 0;

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($notebook, 201);
        }

        return redirect()->route('notebook.index');
    }

    public function show(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if ($locked = $this->lockedResponseIfNeeded($notebook)) {
            return $locked;
        }

        $notes = $notebook->notes()
            ->withCount('revisions')
            ->orderByRaw('COALESCE(entry_date, substr(created_at, 1, 10)) DESC')
            ->orderByDesc('id')
            ->get();

        $search = trim((string) $request->query('q', ''));
        $mood = trim((string) $request->query('mood', ''));
        $tag = trim((string) $request->query('tag', ''));

        if ($mood !== '') {
            $notes = $notes->filter(fn (Note $note) => $note->mood === $mood);
        }

        if ($tag !== '') {
            $lowerTag = mb_strtolower($tag);
            $notes = $notes->filter(function (Note $note) use ($lowerTag) {
                $tags = is_array($note->tags) ? $note->tags : [];

                return in_array($lowerTag, array_map('mb_strtolower', $tags), true);
            });
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $notes = $notes->filter(function (Note $note) use ($needle) {
                $haystack = mb_strtolower(
                    $note->title.' '.strip_tags((string) $note->content).' '.implode(' ', $note->tags ?? [])
                );

                return str_contains($haystack, $needle);
            });
        }

        return response()->json($notes->values(), 200);
    }

    public function insights(Request $request, NoteBook $notebook, JournalInsightsService $insights): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if ($locked = $this->lockedResponseIfNeeded($notebook)) {
            return $locked;
        }

        $notes = $notebook->notes()
            ->orderByRaw('COALESCE(entry_date, substr(created_at, 1, 10)) DESC')
            ->orderByDesc('id')
            ->get();

        return response()->json($insights->compute($notes), 200);
    }

    public function globalSearch(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $notebooks = $request->user()->notebooks()->get()->filter(fn (NoteBook $nb) => $nb->is_unlocked);

        $results = [];
        $needle = mb_strtolower($query);

        foreach ($notebooks as $notebook) {
            $notes = $notebook->notes()
                ->orderByRaw('COALESCE(entry_date, substr(created_at, 1, 10)) DESC')
                ->orderByDesc('id')
                ->get();

            foreach ($notes as $note) {
                if ($needle !== '') {
                    $haystack = mb_strtolower(
                        $notebook->title.' '.$note->title.' '.strip_tags((string) $note->content).' '.implode(' ', $note->tags ?? []).' '.$note->date
                    );
                    if (! str_contains($haystack, $needle)) {
                        continue;
                    }
                }

                $results[] = [
                    'notebook_id' => $notebook->id,
                    'notebook_title' => $notebook->title,
                    'note_id' => $note->id,
                    'title' => $note->title,
                    'date' => $note->date,
                    'entry_date_value' => $note->entry_date_value,
                    'mood' => $note->mood,
                    'tags' => $note->tags ?? [],
                    'is_pinned' => (bool) $note->is_pinned,
                    'excerpt' => $note->excerpt,
                ];

                if (count($results) >= 25) {
                    break 2;
                }
            }
        }

        return response()->json($results, 200);
    }

    public function trash(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if ($locked = $this->lockedResponseIfNeeded($notebook)) {
            return $locked;
        }

        $trashed = $notebook->notes()
            ->onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get();

        return response()->json($trashed, 200);
    }

    public function emptyTrash(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if ($locked = $this->lockedResponseIfNeeded($notebook)) {
            return $locked;
        }

        $notebook->notes()->onlyTrashed()->forceDelete();

        return response()->json(['emptied' => true], 200);
    }

    public function export(Request $request, NoteBook $notebook, JournalExporter $exporter): Response|JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if ($locked = $this->lockedResponseIfNeeded($notebook)) {
            return $locked;
        }

        $format = strtolower((string) $request->query('format', 'markdown'));
        abort_unless(in_array($format, ['markdown', 'md', 'json'], true), 422);

        $notes = $notebook->notes()
            ->orderByRaw('COALESCE(entry_date, substr(created_at, 1, 10)) DESC')
            ->orderByDesc('id')
            ->get();

        $slug = Str::slug($notebook->title) ?: 'journal';
        $dateSuffix = now()->format('Y-m-d');

        if ($format === 'json') {
            $payload = json_encode($exporter->toJsonPayload($notebook, $notes), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            return response($payload, 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$slug.'-'.$dateSuffix.'.json"',
            ]);
        }

        $markdown = $exporter->toMarkdown($notebook, $notes);

        return response($markdown, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$slug.'-'.$dateSuffix.'.md"',
        ]);
    }

    public function printView(Request $request, NoteBook $notebook): View|RedirectResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if (! $notebook->is_unlocked) {
            return redirect()->route('notebook.index');
        }

        $query = $notebook->notes()
            ->orderByRaw('COALESCE(entry_date, substr(created_at, 1, 10)) ASC')
            ->orderBy('id');

        $singleNoteId = $request->query('note');
        if ($singleNoteId) {
            $query->where('id', (int) $singleNoteId);
        }

        $notes = $query->get();

        return view('notebook.print', [
            'notebook' => $notebook,
            'notes' => $notes,
            'singleMode' => (bool) $singleNoteId,
        ]);
    }

    public function lock(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if ($request->filled('passcode')) {
            if ($notebook->is_locked && ! $notebook->is_unlocked) {
                return response()->json(['message' => 'Unlock this journal before changing its passcode.'], 423);
            }

            $validated = $request->validate([
                'passcode' => ['required', 'string', 'min:4', 'max:64'],
            ]);

            $notebook->update([
                'passcode_hash' => Hash::make($validated['passcode']),
            ]);

            $this->markSessionUnlocked($request, $notebook->id);

            return response()->json([
                'is_locked' => true,
                'is_unlocked' => true,
            ], 200);
        }

        if (! $notebook->is_locked) {
            return response()->json(['message' => 'Set a passcode first to lock this journal.'], 422);
        }

        $this->markSessionLocked($request, $notebook->id);

        return response()->json([
            'is_locked' => true,
            'is_unlocked' => false,
        ], 200);
    }

    public function unlock(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        $validated = $request->validate([
            'passcode' => ['required', 'string'],
        ]);

        if (! $notebook->is_locked) {
            return response()->json(['is_locked' => false, 'is_unlocked' => true], 200);
        }

        if (! Hash::check($validated['passcode'], (string) $notebook->passcode_hash)) {
            return response()->json(['message' => 'Incorrect passcode. Please try again.'], 422);
        }

        $this->markSessionUnlocked($request, $notebook->id);

        return response()->json([
            'is_locked' => true,
            'is_unlocked' => true,
        ], 200);
    }

    public function removeLock(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        if (! $notebook->is_locked) {
            return response()->json(['is_locked' => false, 'is_unlocked' => true], 200);
        }

        $validated = $request->validate([
            'passcode' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['passcode'], (string) $notebook->passcode_hash)) {
            return response()->json(['message' => 'Incorrect passcode.'], 422);
        }

        $notebook->update(['passcode_hash' => null]);
        $this->markSessionLocked($request, $notebook->id);

        return response()->json([
            'is_locked' => false,
            'is_unlocked' => true,
        ], 200);
    }

    public function update(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        $data = $request->validate([
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('note_books', 'title')
                    ->ignore($notebook->id)
                    ->where(fn ($query) => $query
                        ->where('user_id', $request->user()->id)
                        ->whereNull('deleted_at')),
            ],
            'paper_color' => ['sometimes', 'required', Rule::in(NoteBook::PAPER_COLORS)],
            'font_family' => ['sometimes', 'required', Rule::in(NoteBook::FONT_FAMILIES)],
            'cover_color' => ['sometimes', 'required', Rule::in(NoteBook::COVER_COLORS)],
            'cover_texture' => ['sometimes', 'required', Rule::in(NoteBook::COVER_TEXTURES)],
        ]);

        if (isset($data['title'])) {
            $data['title'] = trim($data['title']);
        }

        if ($data !== []) {
            $notebook->update($data);
        }

        return response()->json($notebook->fresh(), 200);
    }

    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
        ]);

        $path = $validated['upload']->store('uploads/'.$request->user()->id, 'public');
        $url = '/storage/'.$path;

        return response()->json(['url' => $url], 200);
    }

    public function destroy(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        $notebook->delete();

        return response()->json(true, 200);
    }

    public function import(Request $request, JournalImporter $importer): JsonResponse
    {
        $validated = $request->validate([
            'backup' => ['required', 'file', 'max:10240'],
        ]);

        $raw = file_get_contents($validated['backup']->getRealPath());
        $decoded = json_decode((string) $raw, true);

        if (! is_array($decoded)) {
            return response()->json([
                'message' => 'The uploaded file is not valid JSON.',
            ], 422);
        }

        try {
            $result = $importer->importJson($request->user(), $decoded);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'notebook' => $result['notebook'],
            'imported_count' => $result['imported_count'],
        ], 201);
    }

    public function exportAccountZip(Request $request, AccountZipExporter $zipExporter): BinaryFileResponse
    {
        $zipPath = $zipExporter->buildForUser($request->user());
        $filename = 'notebook-archive-'.now()->format('Y-m-d').'.zip';

        return response()
            ->download($zipPath, $filename, [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    private function lockedResponseIfNeeded(NoteBook $notebook): ?JsonResponse
    {
        if (! $notebook->is_unlocked) {
            return response()->json([
                'locked' => true,
                'message' => 'This journal is locked. Enter its passcode to view entries.',
            ], 423);
        }

        return null;
    }

    private function markSessionUnlocked(Request $request, int $notebookId): void
    {
        $unlocked = array_map('intval', (array) $request->session()->get('unlocked_notebooks', []));
        if (! in_array($notebookId, $unlocked, true)) {
            $unlocked[] = $notebookId;
        }
        $request->session()->put('unlocked_notebooks', $unlocked);
    }

    private function markSessionLocked(Request $request, int $notebookId): void
    {
        $unlocked = array_map('intval', (array) $request->session()->get('unlocked_notebooks', []));
        $unlocked = array_values(array_filter($unlocked, fn (int $id) => $id !== $notebookId));
        $request->session()->put('unlocked_notebooks', $unlocked);
    }
}
