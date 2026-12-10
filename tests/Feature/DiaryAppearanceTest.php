<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\NoteBook;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiaryAppearanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_a_user_can_save_their_journals_paper_and_font_preferences()
    {
        $user = factory(User::class)->create();
        $notebook = factory(NoteBook::class)->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->patchJson('/notebook/' . $notebook->id, [
                'paper_color' => 'ocean',
                'font_family' => 'handwritten',
            ])
            ->assertOk();

        $this->assertDatabaseHas('note_books', [
            'id' => $notebook->id,
            'paper_color' => 'ocean',
            'font_family' => 'handwritten',
        ]);
    }

    public function test_unsupported_journal_appearance_values_are_rejected()
    {
        $user = factory(User::class)->create();
        $notebook = factory(NoteBook::class)->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->patchJson('/notebook/' . $notebook->id, [
                'paper_color' => 'not-a-paper-color',
            ])
            ->assertStatus(422);
    }
}
