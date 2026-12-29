<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Note extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const MOODS = [
        'calm',
        'happy',
        'grateful',
        'reflective',
        'inspired',
        'tired',
        'anxious',
    ];

    protected $fillable = [
        'note_book_id',
        'title',
        'content',
        'entry_date',
        'location',
        'weather',
        'mood',
        'tags',
        'is_pinned',
        'photos',
        'voice_memos',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected $appends = [
        'date',
        'time',
        'entry_date_value',
        'month_key',
        'month_label',
        'word_count',
        'excerpt',
    ];

    protected function casts(): array
    {
        return [
            'content' => SafeEncryptedString::class,
            'entry_date' => 'date:Y-m-d',
            'tags' => 'array',
            'is_pinned' => 'boolean',
            'photos' => 'array',
            'voice_memos' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    public function resolvedEntryDate(): Carbon
    {
        if ($this->entry_date instanceof Carbon) {
            return $this->entry_date;
        }

        if (is_string($this->entry_date) && $this->entry_date !== '') {
            return Carbon::parse($this->entry_date);
        }

        return $this->created_at ?? now();
    }

    public function getDateAttribute(): string
    {
        return $this->resolvedEntryDate()->format('d F Y');
    }

    public function getTimeAttribute(): string
    {
        return ($this->created_at ?? now())->format('h:ia');
    }

    public function getEntryDateValueAttribute(): string
    {
        return $this->resolvedEntryDate()->format('Y-m-d');
    }

    public function getMonthKeyAttribute(): string
    {
        return $this->resolvedEntryDate()->format('Y-m');
    }

    public function getMonthLabelAttribute(): string
    {
        return $this->resolvedEntryDate()->format('F Y');
    }

    public function getWordCountAttribute(): int
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->content)) ?? '');

        if ($plain === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $plain) ?: []);
    }

    public function getExcerptAttribute(): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $this->content), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return Str::limit($plain, 110);
    }

    public function notebook(): BelongsTo
    {
        return $this->belongsTo(NoteBook::class, 'note_book_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(NoteRevision::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}
