<?php

namespace Tests\Feature;

use App\NoteBook;
use App\User;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiaryEntriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_a_user_can_create_a_dated_entry_without_entering_a_title()
    {
        $user = factory(User::class)->create();
        $notebook = factory(NoteBook::class)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->postJson('/note', [
            'note_book_id' => $notebook->id,
        ]);

        $response->assertOk()->assertJson([
            'title' => now()->format('F j, Y'),
            'note_book_id' => $notebook->id,
            'content' => null,
        ]);
    }

    public function test_a_user_cannot_write_in_another_users_journal()
    {
        $owner = factory(User::class)->create();
        $notebook = factory(NoteBook::class)->create(['user_id' => $owner->id]);
        $otherUser = factory(User::class)->create();

        $this->actingAs($otherUser)
            ->postJson('/note', ['note_book_id' => $notebook->id])
            ->assertNotFound();
    }
}
