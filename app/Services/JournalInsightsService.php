<?php

namespace App\Services;

use App\Models\Note;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class JournalInsightsService
{
    /**
     * @param  Collection<int, Note>  $notes
     * @return array<string, mixed>
     */
    public function compute(Collection $notes, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();

        $dateCounts = [];
        $moodCounts = [];
        $totalWords = 0;
        $pinnedCount = 0;
        $photoCount = 0;
        $onThisDay = [];

        $todayMonthDay = $today->format('m-d');
        $currentYear = (int) $today->format('Y');

        foreach ($notes as $note) {
            $dateStr = $note->entry_date_value;
            $dateCounts[$dateStr] = ($dateCounts[$dateStr] ?? 0) + 1;
            $totalWords += $note->word_count;

            if ($note->is_pinned) {
                $pinnedCount++;
            }

            if (is_array($note->photos)) {
                $photoCount += count($note->photos);
            }

            if ($note->mood) {
                $moodCounts[$note->mood] = ($moodCounts[$note->mood] ?? 0) + 1;
            }

            $entryCarbon = $note->resolvedEntryDate();
            if ($entryCarbon->format('m-d') === $todayMonthDay && (int) $entryCarbon->format('Y') < $currentYear) {
                $yearsAgo = $currentYear - (int) $entryCarbon->format('Y');
                $onThisDay[] = [
                    'id' => $note->id,
                    'title' => $note->title,
                    'date' => $note->date,
                    'entry_date_value' => $dateStr,
                    'years_ago' => $yearsAgo,
                    'mood' => $note->mood,
                    'excerpt' => $note->excerpt,
                ];
            }
        }

        $uniqueDates = array_keys($dateCounts);
        sort($uniqueDates);

        [$currentStreak, $longestStreak] = $this->calculateStreaks($uniqueDates, $today);
        arsort($moodCounts);

        return [
            'total_entries' => $notes->count(),
            'total_words' => $totalWords,
            'pinned_count' => $pinnedCount,
            'photo_count' => $photoCount,
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'mood_counts' => $moodCounts,
            'entry_dates' => $dateCounts,
            'on_this_day' => $onThisDay,
        ];
    }

    /**
     * @param  array<int, string>  $sortedDates
     * @return array{0: int, 1: int}
     */
    private function calculateStreaks(array $sortedDates, Carbon $today): array
    {
        if ($sortedDates === []) {
            return [0, 0];
        }

        $longest = 1;
        $run = 1;
        $dateSet = array_flip($sortedDates);

        for ($i = 1, $count = count($sortedDates); $i < $count; $i++) {
            $prev = Carbon::parse($sortedDates[$i - 1]);
            $curr = Carbon::parse($sortedDates[$i]);

            if ($prev->copy()->addDay()->toDateString() === $curr->toDateString()) {
                $run++;
                if ($run > $longest) {
                    $longest = $run;
                }
            } else {
                $run = 1;
            }
        }

        $cursor = $today->copy();
        if (! isset($dateSet[$cursor->toDateString()])) {
            $cursor->subDay();
        }

        $current = 0;
        while (isset($dateSet[$cursor->toDateString()])) {
            $current++;
            $cursor->subDay();
        }

        return [$current, $longest];
    }
}
