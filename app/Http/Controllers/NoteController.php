<?php

namespace App\Http\Controllers;

use App\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NoteController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }
    
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'note_book_id' => 'required|integer',
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
        ]);

        if ($v->fails()) {
            return response()->json($v->errors()->all(), 422);
        }

        $notebook = $request->user()->notebooks()->findOrFail($request->note_book_id);

        $note = Note::create([
            'title' => $request->filled('title') ? $request->title : now()->format('F j, Y'),
            'content' => $request->input('content'),
            'note_book_id' => $notebook->id,
        ]);

        return response()->json($note, 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Note  $note
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Note $note)
    {
        abort_unless($note->notebook()->where('user_id', $request->user()->id)->exists(), 404);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
        ]);

        $note->update($data);

        return response()->json(true, 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Note  $note
     * @return \Illuminate\Http\Response
     */
    public function destroy(Note $note)
    {
        abort_unless($note->notebook()->where('user_id', auth()->id())->exists(), 404);

        $note->delete();

        return response()->json(true);
    }
}
