<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\NoteBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DiaryEntriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_create_a_dated_entry_without_entering_a_title(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->postJson('/note', [
            'note_book_id' => $notebook->id,
        ]);

        $response->assertOk()->assertJson([
            'title' => now()->format('F j, Y'),
            'note_book_id' => $notebook->id,
            'content' => null,
            'entry_date_value' => now()->toDateString(),
        ]);
    }

    public function test_a_user_cannot_write_in_another_users_journal(): void
    {
        $owner = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $owner->id]);
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->postJson('/note', ['note_book_id' => $notebook->id])
            ->assertNotFound();
    }

    public function test_entry_content_is_sanitized_and_encrypted_at_rest(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);
        $entry = $notebook->notes()->create([
            'title' => 'A day to remember',
            'content' => null,
            'entry_date' => '2026-12-20',
        ]);

        $this->actingAs($user)
            ->patchJson('/note/'.$entry->id, [
                'title' => 'A day to remember',
                'content' => '<p>Today I felt <strong>grateful</strong>.<script>alert("xss")</script><a href="javascript:alert(1)" onclick="evil()">bad</a></p>',
                'entry_date' => '2026-12-19',
                'mood' => 'grateful',
                'tags' => ['#Family', '  Gratitude  ', 'family'],
            ])
            ->assertOk()
            ->assertJson([
                'entry_date_value' => '2026-12-19',
                'mood' => 'grateful',
                'tags' => ['family', 'gratitude'],
            ]);

        $rawContent = DB::table('notes')->where('id', $entry->id)->value('content');
        $this->assertStringStartsWith('enc::', $rawContent);
        $this->assertStringNotContainsString('grateful', $rawContent);

        $fresh = $entry->fresh();
        $this->assertStringContainsString('<strong>grateful</strong>', $fresh->content);
        $this->assertStringNotContainsString('<script>', $fresh->content);
        $this->assertStringNotContainsString('javascript:', $fresh->content);
        $this->assertStringNotContainsString('onclick', $fresh->content);
    }

    public function test_legacy_unencrypted_entries_can_still_be_read(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);

        $id = DB::table('notes')->insertGetId([
            'note_book_id' => $notebook->id,
            'title' => 'Legacy page',
            'content' => '<p>Written before encryption.</p>',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $note = Note::findOrFail($id);
        $this->assertSame('<p>Written before encryption.</p>', $note->content);
    }

    public function test_journal_titles_are_unique_per_user_not_globally(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)
            ->postJson('/notebook', ['title' => 'Daily Diary'])
            ->assertCreated();

        $this->actingAs($alice)
            ->postJson('/notebook', ['title' => 'Daily Diary'])
            ->assertStatus(422);

        $this->actingAs($bob)
            ->postJson('/notebook', ['title' => 'Daily Diary'])
            ->assertCreated();
    }

    public function test_entries_can_be_trashed_restored_and_force_deleted(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);
        $entry = Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'Recoverable entry',
        ]);

        $this->actingAs($user)
            ->deleteJson('/note/'.$entry->id)
            ->assertOk();

        $this->assertSoftDeleted('notes', ['id' => $entry->id]);

        $this->actingAs($user)
            ->getJson('/notebook/'.$notebook->id.'/trash')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['title' => 'Recoverable entry']);

        $this->actingAs($user)
            ->postJson('/note/'.$entry->id.'/restore')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Recoverable entry']);

        $this->assertDatabaseHas('notes', [
            'id' => $entry->id,
            'deleted_at' => null,
        ]);

        $this->actingAs($user)
            ->deleteJson('/note/'.$entry->id.'/force')
            ->assertOk();

        $this->assertDatabaseMissing('notes', ['id' => $entry->id]);
    }

    public function test_user_can_search_filter_and_export_journal(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create([
            'user_id' => $user->id,
            'title' => 'Travel Log',
        ]);

        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'Kyoto Morning',
            'content' => '<p>Walked through quiet cedar groves.</p>',
            'entry_date' => '2026-11-12',
            'mood' => 'calm',
            'tags' => ['japan', 'morning'],
        ]);

        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'Rainy Evening',
            'content' => '<p>Read by the window.</p>',
            'entry_date' => '2026-11-15',
            'mood' => 'reflective',
            'tags' => ['reading'],
        ]);

        $this->actingAs($user)
            ->getJson('/notebook/'.$notebook->id.'?q=cedar&mood=calm&tag=japan')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['title' => 'Kyoto Morning']);

        $mdResponse = $this->actingAs($user)
            ->get('/notebook/'.$notebook->id.'/export?format=markdown')
            ->assertOk();
        $this->assertStringContainsString('# Travel Log', $mdResponse->getContent());
        $this->assertStringContainsString('Kyoto Morning', $mdResponse->getContent());
        $this->assertStringContainsString('#japan', $mdResponse->getContent());

        $jsonResponse = $this->actingAs($user)
            ->get('/notebook/'.$notebook->id.'/export?format=json')
            ->assertOk();
        $decoded = json_decode($jsonResponse->getContent(), true);
        $this->assertSame('Travel Log', $decoded['journal']['title']);
        $this->assertCount(2, $decoded['entries']);
    }

    public function test_image_uploads_validate_file_type(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/upload', [
                'upload' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            ])
            ->assertStatus(422);

        $response = $this->actingAs($user)
            ->postJson('/upload', [
                'upload' => UploadedFile::fake()->image('memory.png', 400, 300),
            ])
            ->assertOk();

        $url = $response->json('url');
        $this->assertStringStartsWith('/storage/uploads/'.$user->id.'/', $url);
    }
}
