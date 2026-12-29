<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\NoteBook;
use App\Services\JournalExporter;
use App\Services\JournalImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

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
        ]);

        $notebook = NoteBook::create([
            'title' => trim($validated['title']),
            'user_id' => $request->user()->id,
            'paper_color' => $validated['paper_color'] ?? 'linen',
            'font_family' => $validated['font_family'] ?? 'serif',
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

        $notes = $notebook->notes()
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

    public function trash(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        $trashed = $notebook->notes()
            ->onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get();

        return response()->json($trashed, 200);
    }

    public function emptyTrash(Request $request, NoteBook $notebook): JsonResponse
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

        $notebook->notes()->onlyTrashed()->forceDelete();

        return response()->json(['emptied' => true], 200);
    }

    public function export(Request $request, NoteBook $notebook, JournalExporter $exporter): Response
    {
        abort_unless((int) $notebook->user_id === (int) $request->user()->id, 404);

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
}
