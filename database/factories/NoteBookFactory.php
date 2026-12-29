<?php

namespace Database\Factories;

use App\Models\NoteBook;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NoteBook>
 */
class NoteBookFactory extends Factory
{
    protected $model = NoteBook::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->unique()->sentence(3),
            'paper_color' => 'linen',
            'font_family' => 'serif',
        ];
    }
}
