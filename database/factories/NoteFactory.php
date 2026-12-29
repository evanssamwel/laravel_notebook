<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\NoteBook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    protected $model = Note::class;

    public function definition(): array
    {
        return [
            'note_book_id' => NoteBook::factory(),
            'title' => fake()->sentence(4),
            'content' => '<p>'.fake()->paragraphs(2, true).'</p>',
            'entry_date' => now()->toDateString(),
            'mood' => null,
            'tags' => [],
        ];
    }
}
