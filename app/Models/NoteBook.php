<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NoteBook extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const PAPER_COLORS = [
        'linen',
        'rosewater',
        'sage',
        'ocean',
        'lavender',
        'sand',
        'midnight',
    ];

    public const FONT_FAMILIES = [
        'serif',
        'sans',
        'handwritten',
        'typewriter',
    ];

    public const COVER_COLORS = [
        'walnut',
        'forest',
        'navy',
        'burgundy',
        'terracotta',
        'charcoal',
        'cream',
    ];

    public const COVER_TEXTURES = [
        'linen',
        'leather',
    ];

    protected $table = 'note_books';

    protected $fillable = [
        'user_id',
        'title',
        'paper_color',
        'font_family',
        'cover_color',
        'cover_texture',
        'passcode_hash',
    ];

    protected $hidden = [
        'user_id',
        'passcode_hash',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $appends = [
        'is_locked',
        'is_unlocked',
    ];

    protected static function booted(): void
    {
        static::deleting(function (NoteBook $notebook) {
            if ($notebook->isForceDeleting()) {
                $notebook->notes()->withTrashed()->forceDelete();
            } else {
                $notebook->notes()->delete();
            }
        });

        static::restoring(function (NoteBook $notebook) {
            $notebook->notes()->onlyTrashed()->restore();
        });
    }

    public function getIsLockedAttribute(): bool
    {
        return is_string($this->passcode_hash) && $this->passcode_hash !== '';
    }

    public function getIsUnlockedAttribute(): bool
    {
        if (! $this->is_locked) {
            return true;
        }

        if (! app()->bound('session.store')) {
            return false;
        }

        $unlocked = session()->get('unlocked_notebooks', []);

        return in_array((int) $this->id, array_map('intval', is_array($unlocked) ? $unlocked : []), true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'note_book_id');
    }

    public static function userNotebooks(): Collection
    {
        $today = now()->toDateString();

        return static::where('user_id', auth()->id())
            ->withCount([
                'notes',
                'notes as trashed_notes_count' => fn ($query) => $query->onlyTrashed(),
            ])
            ->withExists([
                'notes as has_today_entry' => fn ($query) => $query->whereRaw('COALESCE(entry_date, substr(created_at, 1, 10)) = ?', [$today]),
            ])
            ->latest()
            ->get();
    }
}
