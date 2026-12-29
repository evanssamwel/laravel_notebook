<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class NoteRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'note_id',
        'title',
        'content',
        'entry_date',
        'mood',
        'tags',
        'created_at',
    ];

    protected $appends = [
        'entry_date_value',
        'created_label',
        'word_count',
    ];

    protected function casts(): array
    {
        return [
            'content' => SafeEncryptedString::class,
            'entry_date' => 'date:Y-m-d',
            'tags' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function getEntryDateValueAttribute(): ?string
    {
        if ($this->entry_date instanceof Carbon) {
            return $this->entry_date->format('Y-m-d');
        }

        return is_string($this->entry_date) ? $this->entry_date : null;
    }

    public function getCreatedLabelAttribute(): string
    {
        return ($this->created_at ?? now())->format('d M Y · h:ia');
    }

    public function getWordCountAttribute(): int
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->content)) ?? '');

        if ($plain === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $plain) ?: []);
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }
}
