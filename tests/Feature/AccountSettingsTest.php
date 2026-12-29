<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\NoteBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_account_page_with_stats(): void
    {
        $user = User::factory()->create(['name' => 'Evans']);
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);
        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'content' => '<p>One two three four five.</p>',
        ]);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertSee('Evans')
            ->assertSee('Download full ZIP archive')
            ->assertSee('5 words written');
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->actingAs($user)
            ->patch('/account/profile', [
                'name' => 'New Name',
                'email' => 'new@example.com',
            ])
            ->assertRedirect('/account');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.com', $user->email);

        $this->actingAs($user)
            ->patch('/account/password', [
                'current_password' => 'wrongpassword',
                'password' => 'newpassword456',
                'password_confirmation' => 'newpassword456',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->patch('/account/password', [
                'current_password' => 'oldpassword123',
                'password' => 'newpassword456',
                'password_confirmation' => 'newpassword456',
            ])
            ->assertRedirect('/account');

        $this->assertTrue(Hash::check('newpassword456', $user->fresh()->password));
    }

    public function test_notebook_index_reports_daily_writing_habit_status(): void
    {
        $user = User::factory()->create();
        $notebook = NoteBook::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->getJson('/notebook')
            ->assertOk()
            ->assertJsonPath('0.has_today_entry', false);

        Note::factory()->create([
            'note_book_id' => $notebook->id,
            'entry_date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->getJson('/notebook')
            ->assertOk()
            ->assertJsonPath('0.has_today_entry', true);
    }
}
