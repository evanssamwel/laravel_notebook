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

    protected $table = 'note_books';

    protected $fillable = [
        'user_id',
        'title',
        'paper_color',
        'font_family',
    ];

    protected $hidden = [
        'user_id',
        'created_at',
        'updated_at',
        'deleted_at',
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
        return static::where('user_id', auth()->id())
            ->withCount([
                'notes',
                'notes as trashed_notes_count' => fn ($query) => $query->onlyTrashed(),
            ])
            ->latest()
            ->get();
    }
}
