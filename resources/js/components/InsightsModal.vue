<template>
    <div class="diary-modal-backdrop" role="dialog" aria-modal="true" aria-label="Writing insights" @click.self="$emit('close')">
        <div class="diary-modal insights-modal">
            <header class="diary-modal-header">
                <div>
                    <p class="diary-eyebrow">WRITING INSIGHTS</p>
                    <h3>{{ journalTitle }}</h3>
                </div>
                <button type="button" class="diary-modal-close" aria-label="Close insights" @click="$emit('close')">×</button>
            </header>

            <div v-if="loading" class="diary-modal-body">
                <p class="modal-muted">Gathering your journal statistics…</p>
            </div>

            <div v-else-if="insights" class="diary-modal-body">
                <div class="insights-stats-grid">
                    <div class="insight-stat-card">
                        <span class="insight-stat-label">Current streak</span>
                        <strong class="insight-stat-value">{{ insights.current_streak }}</strong>
                        <span class="insight-stat-sub">{{ insights.current_streak === 1 ? 'day' : 'days' }}</span>
                    </div>
                    <div class="insight-stat-card">
                        <span class="insight-stat-label">Longest streak</span>
                        <strong class="insight-stat-value">{{ insights.longest_streak }}</strong>
                        <span class="insight-stat-sub">{{ insights.longest_streak === 1 ? 'day' : 'days' }}</span>
                    </div>
                    <div class="insight-stat-card">
                        <span class="insight-stat-label">Total entries</span>
                        <strong class="insight-stat-value">{{ insights.total_entries }}</strong>
                        <span class="insight-stat-sub">{{ insights.pinned_count || 0 }} pinned</span>
                    </div>
                    <div class="insight-stat-card">
                        <span class="insight-stat-label">Words written</span>
                        <strong class="insight-stat-value">{{ formattedWords }}</strong>
                        <span class="insight-stat-sub">{{ insights.photo_count || 0 }} pinned photos</span>
                    </div>
                </div>

                <section v-if="moodEntries.length" class="insights-section">
                    <h4>Mood reflection</h4>
                    <div class="mood-bars">
                        <div v-for="item in moodEntries" :key="item.value" class="mood-bar-row">
                            <span class="mood-bar-name">{{ item.icon }} {{ item.label }}</span>
                            <div class="mood-bar-track">
                                <div class="mood-bar-fill" :style="{ width: item.percent + '%' }"></div>
                            </div>
                            <span class="mood-bar-count">{{ item.count }}</span>
                        </div>
                    </div>
                </section>

                <section class="insights-section">
                    <h4>On this day</h4>
                    <div v-if="insights.on_this_day && insights.on_this_day.length" class="on-this-day-list">
                        <button
                            v-for="memory in insights.on_this_day"
                            :key="memory.id"
                            type="button"
                            class="on-this-day-card"
                            @click="openMemory(memory.id)"
                        >
                            <span class="on-this-day-badge">
                                {{ memory.years_ago }} {{ memory.years_ago === 1 ? 'year' : 'years' }} ago · {{ memory.date }}
                            </span>
                            <strong>{{ memory.title }}</strong>
                            <p v-if="memory.excerpt">{{ memory.excerpt }}</p>
                        </button>
                    </div>
                    <p v-else class="modal-muted">
                        No entries from this date in previous years yet. Keep writing—future you will love revisiting these pages.
                    </p>
                </section>
            </div>
        </div>
    </div>
</template>

<script>
import { getMoodMeta } from '../moods';

export default {
    name: 'InsightsModal',
    props: {
        journalTitle: {
            type: String,
            required: true,
        },
        insights: {
            type: Object,
            default: null,
        },
        loading: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['close', 'open-entry'],
    computed: {
        formattedWords() {
            return (this.insights?.total_words || 0).toLocaleString();
        },
        moodEntries() {
            const counts = this.insights?.mood_counts || {};
            const values = Object.values(counts);
            const max = values.length ? Math.max(...values) : 1;

            return Object.entries(counts).map(([key, count]) => {
                const meta = getMoodMeta(key) || { value: key, label: key, icon: '•' };
                return {
                    ...meta,
                    count,
                    percent: Math.max(8, Math.round((count / max) * 100)),
                };
            });
        },
    },
    methods: {
        openMemory(noteId) {
            this.$emit('open-entry', noteId);
            this.$emit('close');
        },
    },
};
</script>
