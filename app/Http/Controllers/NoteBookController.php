<?php

namespace App\Http\Controllers;

use App\NoteBook;
use Illuminate\Http\Request;

class NoteBookController extends Controller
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
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax() || $request->isJson()) {
            return response()->json(NoteBook::userNotebooks(), 200);
        }

        return view('home');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('notebook.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate(['title' => 'required|unique:note_books,title']);

        NoteBook::create([
            'title' => $request->title, 
            'user_id' => auth()->id()
        ]);

        return redirect()->route('notebook.index');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\NoteBook  $notebook
     * @return \Illuminate\Http\Response
     */
    public function show(NoteBook $notebook)
    {
        abort_unless((int) $notebook->user_id === (int) auth()->id(), 404);

        $notes = $notebook->notes()->latest()->get();

        return response()->json($notes, 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\NoteBook  $noteBook
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, NoteBook $notebook)
    {
        abort_unless((int) $notebook->user_id === (int) auth()->id(), 404);

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'paper_color' => 'sometimes|required|in:linen,rosewater,sage,ocean,lavender,sand,midnight',
            'font_family' => 'sometimes|required|in:serif,sans,handwritten,typewriter',
        ]);

        if ($data) {
            $notebook->update($data);
        }

        return response()->json(true, 200);
    }

    /**
     * Notebook Image Upload
     *
     * @param Request $request
     * @return string $url
     */
    public function upload(Request $request)
    {
        $v = validator($request->all(), ['upload' => 'required']);

        if($v->fails()) {
            return response()->json([
                'error' => ['message' => $v->errors()->first()]
            ]);
        }

        $url = $request->upload->store('uploads', 'public');

        $url = asset("storage/$url");

        return response()->json(compact("url"), 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\NoteBook  $noteBook
     * @return \Illuminate\Http\Response
     */
    public function destroy(NoteBook $notebook)
    {
        abort_unless((int) $notebook->user_id === (int) auth()->id(), 404);

        $notebook->delete();

        return response()->json(true, 200);
    }
}
