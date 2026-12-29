<?php

namespace App\Services;

use App\Models\Note;
use App\Models\NoteBook;
use Illuminate\Support\Collection;

class JournalExporter
{
    /**
     * @param  Collection<int, Note>  $notes
     */
    public function toMarkdown(NoteBook $notebook, Collection $notes): string
    {
        $lines = [
            '# '.$notebook->title,
            '',
            '_Exported on '.now()->format('F j, Y \a\t H:i').' · '.$notes->count().' '.($notes->count() === 1 ? 'entry' : 'entries').'_',
            '',
        ];

        foreach ($notes as $note) {
            $lines[] = '---';
            $lines[] = '';
            $lines[] = '## '.($note->is_pinned ? '★ ' : '').$note->title;
            $lines[] = '';

            $meta = ['**Date:** '.$note->date];
            if ($note->location) {
                $meta[] = '**Location:** '.$note->location;
            }
            if ($note->weather) {
                $meta[] = '**Weather:** '.$note->weather;
            }
            if ($note->mood) {
                $meta[] = '**Mood:** '.ucfirst($note->mood);
            }
            if (is_array($note->tags) && count($note->tags) > 0) {
                $meta[] = '**Tags:** '.implode(', ', array_map(fn (string $tag) => '#'.$tag, $note->tags));
            }
            $lines[] = implode(' · ', $meta);
            $lines[] = '';

            $body = $this->htmlToMarkdown((string) $note->content);
            if ($body !== '') {
                $lines[] = $body;
                $lines[] = '';
            }

            if (is_array($note->photos) && count($note->photos) > 0) {
                foreach ($note->photos as $photo) {
                    if (! is_array($photo) || empty($photo['url'])) {
                        continue;
                    }
                    $caption = trim((string) ($photo['caption'] ?? ''));
                    $lines[] = '!['.$caption.']('.$photo['url'].')';
                }
                $lines[] = '';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  Collection<int, Note>  $notes
     * @return array<string, mixed>
     */
    public function toJsonPayload(NoteBook $notebook, Collection $notes): array
    {
        return [
            'exported_at' => now()->toIso8601String(),
            'journal' => [
                'id' => $notebook->id,
                'title' => $notebook->title,
                'paper_color' => $notebook->paper_color,
                'font_family' => $notebook->font_family,
                'cover_color' => $notebook->cover_color ?? 'walnut',
                'cover_texture' => $notebook->cover_texture ?? 'linen',
                'entry_count' => $notes->count(),
            ],
            'entries' => $notes->map(fn (Note $note) => [
                'id' => $note->id,
                'title' => $note->title,
                'entry_date' => $note->entry_date_value,
                'location' => $note->location,
                'weather' => $note->weather,
                'mood' => $note->mood,
                'tags' => $note->tags ?? [],
                'is_pinned' => (bool) $note->is_pinned,
                'photos' => $note->photos ?? [],
                'voice_memos' => $note->voice_memos ?? [],
                'word_count' => $note->word_count,
                'content_html' => $note->content ?? '',
                'content_markdown' => $this->htmlToMarkdown((string) $note->content),
            ])->values()->all(),
        ];
    }

    private function htmlToMarkdown(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $text = $html;
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<h1[^>]*>(.*?)<\/h1>/is', "# $1\n\n", $text) ?? $text;
        $text = preg_replace('/<h2[^>]*>(.*?)<\/h2>/is', "### $1\n\n", $text) ?? $text;
        $text = preg_replace('/<h3[^>]*>(.*?)<\/h3>/is', "#### $1\n\n", $text) ?? $text;
        $text = preg_replace('/<blockquote[^>]*>(.*?)<\/blockquote>/is', "> $1\n\n", $text) ?? $text;
        $text = preg_replace('/<strong[^>]*>(.*?)<\/strong>/is', '**$1**', $text) ?? $text;
        $text = preg_replace('/<b[^>]*>(.*?)<\/b>/is', '**$1**', $text) ?? $text;
        $text = preg_replace('/<em[^>]*>(.*?)<\/em>/is', '*$1*', $text) ?? $text;
        $text = preg_replace('/<i[^>]*>(.*?)<\/i>/is', '*$1*', $text) ?? $text;
        $text = preg_replace('/<code[^>]*>(.*?)<\/code>/is', '`$1`', $text) ?? $text;
        $text = preg_replace('/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/is', '[$2]($1)', $text) ?? $text;
        $text = preg_replace('/<img[^>]*alt="([^"]*)"[^>]*src="([^"]*)"[^>]*\/?>/is', '![$1]($2)', $text) ?? $text;
        $text = preg_replace('/<img[^>]*src="([^"]*)"[^>]*\/?>/is', '![]($1)', $text) ?? $text;
        $text = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "- $1\n", $text) ?? $text;
        $text = preg_replace('/<hr\s*\/?>/i', "\n---\n\n", $text) ?? $text;
        $text = preg_replace('/<\/p>/i', "\n\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
