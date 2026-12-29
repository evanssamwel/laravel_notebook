<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $notebooks = $user->notebooks()->with('notes')->get();

        $totalEntries = 0;
        $totalWords = 0;
        $totalPhotos = 0;
        $totalVoiceMemos = 0;
        $lockedJournals = 0;

        foreach ($notebooks as $notebook) {
            if ($notebook->is_locked) {
                $lockedJournals++;
            }

            /** @var Note $note */
            foreach ($notebook->notes as $note) {
                $totalEntries++;
                $totalWords += $note->word_count;
                if (is_array($note->photos)) {
                    $totalPhotos += count($note->photos);
                }
                if (is_array($note->voice_memos)) {
                    $totalVoiceMemos += count($note->voice_memos);
                }
            }
        }

        return view('account.show', [
            'user' => $user,
            'stats' => [
                'journals' => $notebooks->count(),
                'locked_journals' => $lockedJournals,
                'entries' => $totalEntries,
                'words' => $totalWords,
                'photos' => $totalPhotos,
                'voice_memos' => $totalVoiceMemos,
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
        ]);

        return redirect()
            ->route('account.show')
            ->with('profile_status', 'Your profile details have been updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('account.show')
            ->with('password_status', 'Your password has been updated.');
    }
}
