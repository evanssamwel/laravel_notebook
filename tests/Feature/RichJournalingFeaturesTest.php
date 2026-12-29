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

class RichJournalingFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_pin_polaroid_photos_update_caption_and_unpin(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);
        $note = Note::factory()->create(['note_book_id' => $notebook->id]);

        $this->actingAs($user)
            ->postJson('/note/'.$note->id.'/photos', [
                'photo' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
            ])
            ->assertStatus(422);

        $upload = $this->actingAs($user)
            ->postJson('/note/'.$note->id.'/photos', [
                'photo' => UploadedFile::fake()->image('sunset.jpg', 600, 400),
                'caption' => 'Golden hour walk',
            ])
            ->assertCreated();

        $photoId = $upload->json('photo.id');
        $this->assertNotEmpty($photoId);
        $this->assertSame('Golden hour walk', $upload->json('photo.caption'));

        $this->actingAs($user)
            ->patchJson('/note/'.$note->id.'/photos/'.$photoId, [
                'caption' => 'Evening walk by the lake',
            ])
            ->assertOk()
            ->assertJsonPath('photos.0.caption', 'Evening walk by the lake');

        $this->actingAs($user)
            ->deleteJson('/note/'.$note->id.'/photos/'.$photoId)
            ->assertOk()
            ->assertJsonCount(0, 'photos');
    }

    public function test_user_can_star_entries_and_search_across_unlocked_journals(): void
    {
        $user = User::factory()->create();
        $daily = NoteBook::factory()->create(['user_id' => $user->id, 'title' => 'Daily']);
        $travel = NoteBook::factory()->create(['user_id' => $user->id, 'title' => 'Travel']);

        $entry = Note::factory()->create([
            'note_book_id' => $daily->id,
            'title' => 'Milestone Day',
            'content' => '<p>Watched the sunrise over Mount Kenya.</p>',
        ]);

        Note::factory()->create([
            'note_book_id' => $travel->id,
            'title' => 'Coast Trip',
            'content' => '<p>Quiet ocean breeze near Mombasa.</p>',
        ]);

        $this->actingAs($user)
            ->patchJson('/note/'.$entry->id, [
                'title' => 'Milestone Day',
                'content' => '<p>Watched the sunrise over Mount Kenya.</p>',
                'is_pinned' => true,
            ])
            ->assertOk()
            ->assertJson(['is_pinned' => true]);

        $this->actingAs($user)
            ->getJson('/search?q=Mombasa')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'notebook_title' => 'Travel',
                'title' => 'Coast Trip',
            ]);
    }

    public function test_journal_privacy_lock_blocks_access_until_unlocked(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id, 'title' => 'Secret Diary']);
        $note = Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'Private Thought',
            'content' => '<p>Very private reflection.</p>',
        ]);

        $this->actingAs($user)
            ->postJson('/notebook/'.$notebook->id.'/lock', ['passcode' => '1234'])
            ->assertOk()
            ->assertJson(['is_locked' => true, 'is_unlocked' => true]);

        $this->actingAs($user)
            ->postJson('/notebook/'.$notebook->id.'/lock')
            ->assertOk()
            ->assertJson(['is_locked' => true, 'is_unlocked' => false]);

        $this->actingAs($user)
            ->getJson('/notebook/'.$notebook->id)
            ->assertStatus(423);

        $this->actingAs($user)
            ->getJson('/search?q=Very private')
            ->assertOk()
            ->assertJsonCount(0);

        $this->actingAs($user)
            ->postJson('/notebook/'.$notebook->id.'/unlock', ['passcode' => 'wrong'])
            ->assertStatus(422);

        $this->actingAs($user)
            ->postJson('/notebook/'.$notebook->id.'/unlock', ['passcode' => '1234'])
            ->assertOk()
            ->assertJson(['is_locked' => true, 'is_unlocked' => true]);

        $this->actingAs($user)
            ->getJson('/notebook/'.$notebook->id)
            ->assertOk()
            ->assertJsonFragment(['title' => 'Private Thought']);

        $this->actingAs($user)
            ->deleteJson('/notebook/'.$notebook->id.'/lock', ['passcode' => '1234'])
            ->assertOk()
            ->assertJson(['is_locked' => false, 'is_unlocked' => true]);
    }

    public function test_insights_compute_streaks_moods_and_on_this_day(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);

        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'Today page',
            'content' => '<p>One two three four.</p>',
            'entry_date' => now()->toDateString(),
            'mood' => 'calm',
        ]);

        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'Yesterday page',
            'content' => '<p>Five six.</p>',
            'entry_date' => now()->subDay()->toDateString(),
            'mood' => 'calm',
        ]);

        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'One year ago memory',
            'content' => '<p>Looking back fondly.</p>',
            'entry_date' => now()->subYear()->toDateString(),
            'mood' => 'grateful',
        ]);

        $this->actingAs($user)
            ->getJson('/notebook/'.$notebook->id.'/insights')
            ->assertOk()
            ->assertJson([
                'total_entries' => 3,
                'current_streak' => 2,
                'longest_streak' => 2,
                'mood_counts' => [
                    'calm' => 2,
                    'grateful' => 1,
                ],
            ])
            ->assertJsonCount(1, 'on_this_day')
            ->assertJsonPath('on_this_day.0.title', 'One year ago memory')
            ->assertJsonPath('on_this_day.0.years_ago', 1);
    }

    public function test_entry_revisions_are_captured_and_can_be_restored(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);
        $note = Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'First Draft',
            'content' => '<p>Original paragraph written in the morning.</p>',
        ]);

        $this->actingAs($user)
            ->patchJson('/note/'.$note->id, [
                'title' => 'Revised Draft',
                'content' => '<p>Completely rewritten afternoon reflection with new thoughts.</p>',
            ])
            ->assertOk();

        $revisionsResponse = $this->actingAs($user)
            ->getJson('/note/'.$note->id.'/revisions')
            ->assertOk()
            ->assertJsonCount(1);

        $revisionId = $revisionsResponse->json('0.id');
        $this->assertSame('First Draft', $revisionsResponse->json('0.title'));

        $this->actingAs($user)
            ->postJson('/note/'.$note->id.'/revisions/'.$revisionId.'/restore')
            ->assertOk()
            ->assertJson([
                'title' => 'First Draft',
                'content' => '<p>Original paragraph written in the morning.</p>',
            ]);

        $this->assertGreaterThanOrEqual(2, $note->revisions()->count());
    }

    public function test_json_backup_round_trip_import_and_print_book_view(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create([
            'user_id' => $user->id,
            'title' => 'Life Chapters',
            'paper_color' => 'sage',
            'font_family' => 'serif',
        ]);

        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'title' => 'Chapter One',
            'content' => '<p>A fresh start.<script>alert(1)</script></p>',
            'entry_date' => '2026-10-10',
            'mood' => 'inspired',
            'tags' => ['beginnings'],
            'is_pinned' => true,
        ]);

        $exportResponse = $this->actingAs($user)
            ->get('/notebook/'.$notebook->id.'/export?format=json')
            ->assertOk();

        $backupFile = UploadedFile::fake()->createWithContent('life-chapters.json', $exportResponse->getContent());

        $importResponse = $this->actingAs($user)
            ->postJson('/notebook/import', ['backup' => $backupFile])
            ->assertCreated()
            ->assertJson([
                'imported_count' => 1,
                'notebook' => [
                    'title' => 'Life Chapters (Imported)',
                    'paper_color' => 'sage',
                ],
            ]);

        $importedNotebookId = $importResponse->json('notebook.id');
        $importedNote = Note::where('note_book_id', $importedNotebookId)->firstOrFail();

        $this->assertSame('Chapter One', $importedNote->title);
        $this->assertTrue($importedNote->is_pinned);
        $this->assertSame('inspired', $importedNote->mood);
        $this->assertSame(['beginnings'], $importedNote->tags);
        $this->assertStringNotContainsString('<script>', (string) $importedNote->content);

        $rawContent = DB::table('notes')->where('id', $importedNote->id)->value('content');
        $this->assertStringStartsWith('enc::', $rawContent);

        $this->actingAs($user)
            ->get('/notebook/'.$notebook->id.'/print')
            ->assertOk()
            ->assertSee('Life Chapters')
            ->assertSee('Chapter One');
    }
}
