<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\NoteBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BonusDiaryFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_customize_journal_cover_color_and_binding_texture(): void
    {
        $user = User::factory()->create();

        $create = $this->actingAs($user)
            ->postJson('/notebook', [
                'title' => 'Leather Field Notes',
                'cover_color' => 'forest',
                'cover_texture' => 'leather',
            ])
            ->assertCreated()
            ->assertJson([
                'title' => 'Leather Field Notes',
                'cover_color' => 'forest',
                'cover_texture' => 'leather',
            ]);

        $notebookId = $create->json('id');

        $this->actingAs($user)
            ->patchJson('/notebook/'.$notebookId, [
                'cover_color' => 'burgundy',
                'cover_texture' => 'linen',
            ])
            ->assertOk()
            ->assertJson([
                'cover_color' => 'burgundy',
                'cover_texture' => 'linen',
            ]);

        $this->actingAs($user)
            ->patchJson('/notebook/'.$notebookId, [
                'cover_color' => 'neon-invalid',
            ])
            ->assertStatus(422);
    }

    public function test_entries_persist_weather_and_location_stamps_across_exports_and_print(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id, 'title' => 'Daily Moments']);
        $note = Note::factory()->create(['note_book_id' => $notebook->id]);

        $this->actingAs($user)
            ->patchJson('/note/'.$note->id, [
                'title' => 'Evening Rain',
                'content' => '<p>Listening to rain on the roof.</p>',
                'location' => 'Nairobi',
                'weather' => '21°C · Light rain',
            ])
            ->assertOk()
            ->assertJson([
                'location' => 'Nairobi',
                'weather' => '21°C · Light rain',
            ]);

        $md = $this->actingAs($user)
            ->get('/notebook/'.$notebook->id.'/export?format=markdown')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('**Location:** Nairobi', $md);
        $this->assertStringContainsString('**Weather:** 21°C · Light rain', $md);

        $this->actingAs($user)
            ->get('/notebook/'.$notebook->id.'/print')
            ->assertOk()
            ->assertSee('Nairobi')
            ->assertSee('21°C · Light rain');
    }

    public function test_user_can_upload_rename_and_delete_voice_memos(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);
        $note = Note::factory()->create(['note_book_id' => $notebook->id]);

        $this->actingAs($user)
            ->postJson('/note/'.$note->id.'/voice-memos', [
                'audio' => UploadedFile::fake()->createWithContent('bad.php', '<?php echo 1; ?>'),
            ])
            ->assertStatus(422);

        $wavBytes = "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x40\x1f\x00\x00\x80\x3e\x00\x00\x02\x00\x10\x00data\x00\x00\x00\x00";
        $audioFile = UploadedFile::fake()->createWithContent('morning-note.wav', $wavBytes);

        $upload = $this->actingAs($user)
            ->postJson('/note/'.$note->id.'/voice-memos', [
                'audio' => $audioFile,
                'title' => 'Morning walk thoughts',
                'duration' => 18,
            ])
            ->assertCreated();

        $memoId = $upload->json('memo.id');
        $this->assertNotEmpty($memoId);
        $this->assertSame('Morning walk thoughts', $upload->json('memo.title'));
        $this->assertSame(18, $upload->json('memo.duration'));

        $this->actingAs($user)
            ->patchJson('/note/'.$note->id.'/voice-memos/'.$memoId, [
                'title' => 'Sunrise walk memo',
            ])
            ->assertOk()
            ->assertJsonPath('voice_memos.0.title', 'Sunrise walk memo');

        $this->actingAs($user)
            ->deleteJson('/note/'.$note->id.'/voice-memos/'.$memoId)
            ->assertOk()
            ->assertJsonCount(0, 'voice_memos');
    }

    public function test_full_account_zip_backup_bundles_unlocked_journals_and_media_and_skips_locked(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $openJournal = NoteBook::factory()->create([
            'user_id' => $user->id,
            'title' => 'Open Diary',
        ]);

        $lockedJournal = NoteBook::factory()->create([
            'user_id' => $user->id,
            'title' => 'Vault Diary',
            'passcode_hash' => Hash::make('secret123'),
        ]);

        Storage::disk('public')->put('uploads/'.$user->id.'/polaroids/test-photo.png', 'fake-png-bytes');
        Storage::disk('public')->put('uploads/'.$user->id.'/voice/test-memo.wav', 'fake-wav-bytes');

        Note::factory()->create([
            'note_book_id' => $openJournal->id,
            'title' => 'Sunny Afternoon',
            'content' => '<p>Captured a polaroid and voice memo.</p>',
            'photos' => [[
                'id' => 'p1',
                'url' => '/storage/uploads/'.$user->id.'/polaroids/test-photo.png',
                'caption' => 'Garden bench',
                'rotation' => -1.5,
            ]],
            'voice_memos' => [[
                'id' => 'v1',
                'url' => '/storage/uploads/'.$user->id.'/voice/test-memo.wav',
                'title' => 'Afternoon audio',
                'duration' => 12,
                'created_at' => '03:10pm',
            ]],
        ]);

        Note::factory()->create([
            'note_book_id' => $lockedJournal->id,
            'title' => 'Secret Entry',
            'content' => '<p>Must stay excluded when locked.</p>',
        ]);

        $response = $this->actingAs($user)
            ->get('/account/export-zip')
            ->assertOk();

        $zipFile = $response->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipFile) === true);

        $this->assertNotFalse($zip->locateName('README.txt'));
        $this->assertNotFalse($zip->locateName('account-backup.json'));
        $this->assertNotFalse($zip->locateName('journals/open-diary.json'));
        $this->assertNotFalse($zip->locateName('journals/open-diary.md'));
        $this->assertFalse($zip->locateName('journals/vault-diary.json'));
        $this->assertNotFalse($zip->locateName('media/uploads/'.$user->id.'/polaroids/test-photo.png'));
        $this->assertNotFalse($zip->locateName('media/uploads/'.$user->id.'/voice/test-memo.wav'));

        $manifest = json_decode((string) $zip->getFromName('account-backup.json'), true);
        $this->assertSame(2, $manifest['media_files_count']);
        $this->assertSame(['Vault Diary'], $manifest['skipped_locked_journals']);

        $zip->close();
    }
}
