<template>
    <lock-screen
        v-if="isLockedOut"
        :notebook-id="notebook.id"
        :journal-title="notebook.title"
        @unlocked="handleUnlocked"
    ></lock-screen>

    <section v-else class="journal-content" :class="{ 'is-focus-mode': focusMode }">
        <div class="journal-writing">
            <note-content
                v-if="activeNote"
                :note="activeNote"
                :paper-color="notebook.paper_color || 'linen'"
                :font-family="notebook.font_family || 'serif'"
                :available-tags="allTags"
                :focus-mode="focusMode"
                :read-mode="readMode"
                :page-index="activeIndex"
                :total-pages="orderedNotes.length"
                :has-older="hasOlderPage"
                :has-newer="hasNewerPage"
                @updated="updateEntry"
                @deleted="handleTrashed"
                @toggle-focus="$emit('toggle-focus')"
                @set-read-mode="$emit('set-read-mode', $event)"
                @open-history="openHistory"
                @navigate-older="goOlderPage"
                @navigate-newer="goNewerPage"
            ></note-content>

            <div v-else class="first-page">
                <div class="first-page-icon"><i class="ti-pencil-alt"></i></div>
                <p class="diary-eyebrow">A FRESH PAGE</p>
                <h2>What would you like to remember?</h2>
                <p>Write about your day, a thought you can't shake, or something small that made you smile.</p>
                <button type="button" class="diary-primary-button" :disabled="creating" @click="add()">
                    <i class="ti-pencil-alt"></i>
                    {{ creating ? 'Opening a fresh page...' : 'Write your first entry' }}
                </button>
            </div>
        </div>

        <aside v-show="!focusMode" class="entry-archive">
            <div class="archive-heading">
                <div>
                    <p class="diary-eyebrow">YOUR STORY, DAY BY DAY</p>
                    <h2>{{ activeTab === 'trash' ? 'Trash' : (activeTab === 'calendar' ? 'Calendar' : 'Past entries') }}</h2>
                </div>
                <div class="archive-heading-actions">
                    <button
                        type="button"
                        class="insights-pill-btn"
                        title="View streaks, mood insights, and On This Day"
                        @click="openInsights"
                    >
                        <span v-if="insights && insights.current_streak > 0">🔥 {{ insights.current_streak }}d</span>
                        <span v-else><i class="ti-stats-up"></i></span>
                    </button>
                    <button
                        v-if="notebook.is_locked"
                        type="button"
                        class="insights-pill-btn"
                        title="Lock this journal now"
                        aria-label="Lock this journal now"
                        @click="lockNow"
                    >
                        <i class="ti-lock"></i>
                    </button>
                    <button
                        class="archive-new-entry"
                        type="button"
                        aria-label="Write a new entry"
                        title="Write a new entry"
                        :disabled="creating"
                        @click="add()"
                    >
                        <i class="ti-plus"></i>
                    </button>
                </div>
            </div>

            <div class="archive-tabs" role="tablist">
                <button
                    type="button"
                    role="tab"
                    class="archive-tab"
                    :class="{ 'is-active': activeTab === 'entries' }"
                    :aria-selected="activeTab === 'entries'"
                    @click="activeTab = 'entries'"
                >
                    Entries <span>{{ notes.length }}</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    class="archive-tab"
                    :class="{ 'is-active': activeTab === 'calendar' }"
                    :aria-selected="activeTab === 'calendar'"
                    @click="openCalendarTab"
                >
                    Calendar
                </button>
                <button
                    type="button"
                    role="tab"
                    class="archive-tab"
                    :class="{ 'is-active': activeTab === 'trash' }"
                    :aria-selected="activeTab === 'trash'"
                    @click="openTrash"
                >
                    Trash <span>{{ trashedNotes.length }}</span>
                </button>
            </div>

            <!-- Entries Tab -->
            <template v-if="activeTab === 'entries'">
                <div class="archive-search-wrap">
                    <i class="ti-search archive-search-icon" aria-hidden="true"></i>
                    <input
                        v-model="searchQuery"
                        type="search"
                        class="archive-search"
                        aria-label="Search entries"
                        placeholder="Search entries or #tags..."
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        class="archive-search-clear"
                        aria-label="Clear search"
                        @click="searchQuery = ''"
                    >
                        ×
                    </button>
                </div>

                <div v-if="pinnedNotes.length || usedMoods.length || allTags.length" class="archive-filters">
                    <div class="archive-filter-row">
                        <button
                            v-if="pinnedNotes.length"
                            type="button"
                            class="filter-pill filter-pill-star"
                            :class="{ 'is-selected': onlyPinned }"
                            @click="onlyPinned = !onlyPinned"
                        >
                            ★ Pinned ({{ pinnedNotes.length }})
                        </button>
                        <button
                            v-for="mood in usedMoods"
                            :key="mood.value"
                            type="button"
                            class="filter-pill"
                            :class="{ 'is-selected': selectedMood === mood.value }"
                            @click="toggleMoodFilter(mood.value)"
                        >
                            <span>{{ mood.icon }}</span> {{ mood.label }}
                        </button>
                    </div>
                    <div v-if="allTags.length" class="archive-filter-row">
                        <button
                            v-for="tag in allTags"
                            :key="tag"
                            type="button"
                            class="filter-pill filter-pill-tag"
                            :class="{ 'is-selected': selectedTag === tag }"
                            @click="toggleTagFilter(tag)"
                        >
                            #{{ tag }}
                        </button>
                    </div>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="archive-clear-filters"
                        @click="clearFilters"
                    >
                        Clear filters
                    </button>
                </div>

                <details class="appearance-settings">
                    <summary><i class="ti-palette"></i> Customize, lock &amp; export</summary>
                    <div class="appearance-controls">
                        <fieldset>
                            <legend>Paper color</legend>
                            <div class="paper-swatches">
                                <button
                                    v-for="paper in papers"
                                    :key="paper.value"
                                    type="button"
                                    class="paper-swatch"
                                    :class="{ 'is-selected': notebook.paper_color === paper.value }"
                                    :aria-label="paper.label + ' paper'"
                                    :aria-pressed="notebook.paper_color === paper.value"
                                    :disabled="appearanceSaving"
                                    @click="setAppearance('paper_color', paper.value)"
                                >
                                    <span class="paper-swatch-chip" :class="'swatch-' + paper.value"></span>
                                    <span>{{ paper.label }}</span>
                                </button>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend>Writing font</legend>
                            <div class="font-choices">
                                <button
                                    v-for="font in fonts"
                                    :key="font.value"
                                    type="button"
                                    class="font-choice"
                                    :class="['font-preview-' + font.value, { 'is-selected': notebook.font_family === font.value || (font.value === 'typewriter' && notebook.font_family === 'handwritten') }]"
                                    :aria-pressed="notebook.font_family === font.value || (font.value === 'typewriter' && notebook.font_family === 'handwritten')"
                                    :disabled="appearanceSaving"
                                    @click="setAppearance('font_family', font.value)"
                                >{{ font.label }}</button>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend>Book cover &amp; binding</legend>
                            <div class="cover-color-row">
                                <button
                                    v-for="cover in coverColors"
                                    :key="cover.value"
                                    type="button"
                                    class="cover-dot"
                                    :class="['cover-dot-' + cover.value, { 'is-selected': (notebook.cover_color || 'walnut') === cover.value }]"
                                    :title="cover.label + ' cover'"
                                    :aria-label="cover.label + ' cover'"
                                    :disabled="appearanceSaving"
                                    @click="setAppearance('cover_color', cover.value)"
                                ></button>
                            </div>
                            <div class="cover-texture-row">
                                <button
                                    v-for="tex in coverTextures"
                                    :key="tex.value"
                                    type="button"
                                    class="texture-chip"
                                    :class="{ 'is-selected': (notebook.cover_texture || 'linen') === tex.value }"
                                    :disabled="appearanceSaving"
                                    @click="setAppearance('cover_texture', tex.value)"
                                >
                                    {{ tex.label }}
                                </button>
                            </div>
                        </fieldset>

                        <fieldset class="privacy-lock-controls">
                            <legend>Journal privacy lock</legend>
                            <template v-if="!notebook.is_locked">
                                <form class="lock-setup-form" @submit.prevent="setPasscode">
                                    <input
                                        v-model="newPasscode"
                                        type="password"
                                        minlength="4"
                                        maxlength="64"
                                        class="lock-inline-input"
                                        placeholder="Set passcode (4+ chars)"
                                        aria-label="Set journal passcode"
                                    />
                                    <button type="submit" class="diary-mini-primary" :disabled="lockBusy || newPasscode.length < 4">
                                        Enable lock
                                    </button>
                                </form>
                            </template>
                            <template v-else>
                                <div class="lock-active-actions">
                                    <button type="button" class="export-button" :disabled="lockBusy" @click="lockNow">
                                        <i class="ti-lock"></i> Lock now
                                    </button>
                                    <button type="button" class="export-button" @click="showRemoveLock = !showRemoveLock">
                                        Remove lock
                                    </button>
                                </div>
                                <form v-if="showRemoveLock" class="lock-setup-form" @submit.prevent="removePasscode">
                                    <input
                                        v-model="removePasscodeInput"
                                        type="password"
                                        class="lock-inline-input"
                                        placeholder="Current passcode"
                                        aria-label="Confirm current passcode"
                                    />
                                    <button type="submit" class="diary-mini-primary" :disabled="lockBusy || !removePasscodeInput">
                                        Confirm
                                    </button>
                                </form>
                            </template>
                            <p v-if="lockMessage" class="appearance-status" :class="{ 'appearance-error': lockError }">{{ lockMessage }}</p>
                        </fieldset>

                        <fieldset class="export-controls">
                            <legend>Export &amp; print</legend>
                            <div class="export-links">
                                <a :href="`/notebook/${notebook.id}/export?format=markdown`" class="export-button">
                                    <i class="ti-download"></i> Markdown
                                </a>
                                <a :href="`/notebook/${notebook.id}/export?format=json`" class="export-button">
                                    <i class="ti-download"></i> JSON
                                </a>
                                <a
                                    :href="`/notebook/${notebook.id}/print`"
                                    target="_blank"
                                    rel="noopener"
                                    class="export-button export-button-full"
                                >
                                    <i class="ti-printer"></i> Print journal as Book / PDF
                                </a>
                            </div>
                        </fieldset>

                        <p v-if="appearanceSaving" class="appearance-status" role="status">Saving your journal style…</p>
                        <p v-else-if="appearanceError" class="appearance-status appearance-error" role="alert">{{ appearanceError }}</p>
                        <p v-else-if="appearanceStatus" class="appearance-status" role="status">{{ appearanceStatus }}</p>
                    </div>
                </details>

                <div v-if="errorMessage" class="diary-error" role="alert">{{ errorMessage }}</div>

                <div v-if="groupedNotes.length" class="entry-list">
                    <!-- Pinned Favorites Section -->
                    <div v-if="!hasActiveFilters && pinnedNotes.length" class="entry-month-group">
                        <p class="entry-month-label">★ Pinned favorites</p>
                        <button
                            v-for="note in pinnedNotes"
                            :key="'pin-' + note.id"
                            type="button"
                            class="entry-list-item"
                            :class="{ 'is-selected': activeNote && activeNote.id === note.id }"
                            @click="change(note)"
                        >
                            <span class="entry-list-meta">
                                <span class="entry-list-date">{{ note.date }}</span>
                                <span class="entry-list-badges">
                                    <span v-if="note.voice_memos && note.voice_memos.length" class="entry-list-photo-badge" :title="note.voice_memos.length + ' voice memos'">🎙</span>
                                    <span v-if="note.photos && note.photos.length" class="entry-list-photo-badge" :title="note.photos.length + ' pinned photos'">📷 {{ note.photos.length }}</span>
                                    <span v-if="moodFor(note.mood)" class="entry-list-mood" :title="moodFor(note.mood).label">{{ moodFor(note.mood).icon }}</span>
                                </span>
                            </span>
                            <strong><span class="star-mark">★</span> {{ note.title }}</strong>
                        </button>
                    </div>

                    <div v-for="group in groupedNotes" :key="group.key" class="entry-month-group">
                        <p class="entry-month-label">{{ group.label }}</p>
                        <button
                            v-for="note in group.items"
                            :key="note.id"
                            type="button"
                            class="entry-list-item"
                            :class="{ 'is-selected': activeNote && activeNote.id === note.id }"
                            @click="change(note)"
                        >
                            <span class="entry-list-meta">
                                <span class="entry-list-date">{{ note.date }}</span>
                                <span class="entry-list-badges">
                                    <span v-if="note.voice_memos && note.voice_memos.length" class="entry-list-photo-badge" :title="note.voice_memos.length + ' voice memos'">🎙</span>
                                    <span v-if="note.photos && note.photos.length" class="entry-list-photo-badge" :title="note.photos.length + ' pinned photos'">📷 {{ note.photos.length }}</span>
                                    <span v-if="moodFor(note.mood)" class="entry-list-mood" :title="moodFor(note.mood).label">{{ moodFor(note.mood).icon }}</span>
                                </span>
                            </span>
                            <strong>
                                <span v-if="note.is_pinned" class="star-mark">★</span>
                                {{ note.title }}
                            </strong>
                            <span v-if="note.excerpt" class="entry-list-excerpt">{{ note.excerpt }}</span>
                            <span v-if="note.tags && note.tags.length" class="entry-list-tags">
                                <span v-for="tag in note.tags.slice(0, 3)" :key="tag" class="entry-tag-chip">#{{ tag }}</span>
                            </span>
                        </button>
                    </div>
                </div>
                <div v-else-if="notes.length && hasActiveFilters" class="archive-empty">
                    <i class="ti-search"></i>
                    <p>No entries match those filters.</p>
                </div>
                <div v-else-if="!errorMessage" class="archive-empty">
                    <i class="ti-bookmark"></i>
                    <p>Your pages will gather here, one day at a time.</p>
                </div>

                <button
                    v-if="notes.length"
                    class="archive-write-link"
                    type="button"
                    :disabled="creating"
                    @click="add()"
                >
                    <i class="ti-pencil-alt"></i> Write a new entry
                </button>
            </template>

            <!-- Calendar Tab -->
            <template v-else-if="activeTab === 'calendar'">
                <calendar-widget
                    :entry-dates="entryDatesMap"
                    :selected-date="activeNote ? activeNote.entry_date_value : ''"
                    @select-date="handleCalendarSelect"
                ></calendar-widget>

                <button type="button" class="archive-write-link" @click="openInsights">
                    <i class="ti-stats-up"></i> Open streaks &amp; On This Day
                </button>
            </template>

            <!-- Trash Tab -->
            <template v-else>
                <p class="archive-note">Trashed entries can be restored anytime or removed permanently.</p>

                <div v-if="errorMessage" class="diary-error" role="alert">{{ errorMessage }}</div>

                <div v-if="trashedNotes.length" class="trash-list">
                    <div v-for="note in trashedNotes" :key="note.id" class="trash-item">
                        <span class="entry-list-date">{{ note.date }}</span>
                        <strong>{{ note.title }}</strong>
                        <div class="trash-item-actions">
                            <button type="button" class="trash-restore-button" @click="restoreNote(note)">
                                <i class="ti-back-left"></i> Restore
                            </button>
                            <button type="button" class="trash-force-button" @click="forceDeleteNote(note)">
                                <i class="ti-trash"></i> Delete forever
                            </button>
                        </div>
                    </div>

                    <button type="button" class="trash-empty-button" @click="emptyTrash">
                        Empty trash
                    </button>
                </div>
                <div v-else class="archive-empty">
                    <i class="ti-trash"></i>
                    <p>Trash is empty.</p>
                </div>
            </template>
        </aside>

        <insights-modal
            v-if="showInsightsModal"
            :journal-title="notebook.title"
            :insights="insights"
            :loading="insightsLoading"
            @close="showInsightsModal = false"
            @open-entry="selectEntryById"
        ></insights-modal>

        <revision-history-modal
            v-if="historyNote"
            :note-id="historyNote.id"
            :entry-title="historyNote.title"
            @close="historyNote = null"
            @restored="handleRevisionRestored"
        ></revision-history-modal>
    </section>
</template>

<script>
import NoteContent from './NoteContent.vue';
import CalendarWidget from './CalendarWidget.vue';
import InsightsModal from './InsightsModal.vue';
import LockScreen from './LockScreen.vue';
import RevisionHistoryModal from './RevisionHistoryModal.vue';
import { MOODS, getMoodMeta } from '../moods';
import { COVER_COLORS, COVER_TEXTURES } from '../covers';

export default {
    name: 'Notes',
    components: {
        'note-content': NoteContent,
        'calendar-widget': CalendarWidget,
        'insights-modal': InsightsModal,
        'lock-screen': LockScreen,
        'revision-history-modal': RevisionHistoryModal,
    },
    props: {
        notebook: {
            type: Object,
            required: true,
        },
        focusMode: {
            type: Boolean,
            default: false,
        },
        readMode: {
            type: Boolean,
            default: false,
        },
        requestedNoteId: {
            type: Number,
            default: null,
        },
        todayIso: {
            type: String,
            default: '',
        },
    },
    emits: [
        'appearance-updated',
        'toggle-focus',
        'set-read-mode',
        'counts-updated',
        'today-status',
        'lock-updated',
        'note-selected-handled',
    ],
    data() {
        return {
            notes: [],
            trashedNotes: [],
            activeNote: null,
            activeTab: 'entries',
            creating: false,
            errorMessage: null,
            searchQuery: '',
            selectedMood: '',
            selectedTag: '',
            onlyPinned: false,
            insights: null,
            insightsLoading: false,
            showInsightsModal: false,
            historyNote: null,
            newPasscode: '',
            removePasscodeInput: '',
            showRemoveLock: false,
            lockBusy: false,
            lockMessage: null,
            lockError: false,
            inactivityTimer: null,
            appearanceSaving: false,
            appearanceError: null,
            appearanceStatus: null,
            papers: [
                { value: 'linen', label: 'Linen' },
                { value: 'rosewater', label: 'Rosewater' },
                { value: 'sage', label: 'Sage' },
                { value: 'ocean', label: 'Ocean' },
                { value: 'lavender', label: 'Lavender' },
                { value: 'sand', label: 'Warm sand' },
                { value: 'midnight', label: 'Midnight' },
            ],
            fonts: [
                { value: 'serif', label: 'Classic' },
                { value: 'sans', label: 'Simple' },
                { value: 'typewriter', label: 'Typewriter' },
            ],
            coverColors: COVER_COLORS,
            coverTextures: COVER_TEXTURES,
        };
    },
    computed: {
        isLockedOut() {
            return Boolean(this.notebook.is_locked && !this.notebook.is_unlocked);
        },
        hasActiveFilters() {
            return Boolean(this.searchQuery.trim() || this.selectedMood || this.selectedTag || this.onlyPinned);
        },
        pinnedNotes() {
            return this.orderedNotes.filter((note) => note.is_pinned);
        },
        usedMoods() {
            const present = new Set(this.notes.map((n) => n.mood).filter(Boolean));
            return MOODS.filter((m) => present.has(m.value));
        },
        allTags() {
            const set = new Set();
            this.notes.forEach((note) => {
                (note.tags || []).forEach((tag) => set.add(tag));
            });
            return Array.from(set).sort();
        },
        orderedNotes() {
            return [...this.notes].sort((a, b) => {
                const dateA = a.entry_date_value || '';
                const dateB = b.entry_date_value || '';
                if (dateA !== dateB) return dateB.localeCompare(dateA);
                return b.id - a.id;
            });
        },
        entryDatesMap() {
            const map = {};
            this.notes.forEach((note) => {
                const key = note.entry_date_value;
                if (key) map[key] = (map[key] || 0) + 1;
            });
            return map;
        },
        filteredNotes() {
            const query = this.searchQuery.trim().toLowerCase();
            return this.orderedNotes.filter((note) => {
                if (this.onlyPinned && !note.is_pinned) return false;
                if (this.selectedMood && note.mood !== this.selectedMood) return false;
                if (this.selectedTag && !(note.tags || []).includes(this.selectedTag)) return false;
                if (!query) return true;

                const plain = (note.content || '').replace(/<[^>]+>/g, ' ');
                const tags = (note.tags || []).map((t) => `#${t}`).join(' ');
                const haystack = `${note.title || ''} ${plain} ${tags} ${note.date || ''}`.toLowerCase();
                return haystack.includes(query);
            });
        },
        groupedNotes() {
            const groups = [];
            const map = new Map();

            this.filteredNotes.forEach((note) => {
                const key = note.month_key || 'other';
                const label = note.month_label || 'Entries';
                if (!map.has(key)) {
                    const group = { key, label, items: [] };
                    map.set(key, group);
                    groups.push(group);
                }
                map.get(key).items.push(note);
            });

            return groups;
        },
        activeIndex() {
            if (!this.activeNote) return 0;
            const idx = this.orderedNotes.findIndex((n) => n.id === this.activeNote.id);
            return idx === -1 ? 0 : idx;
        },
        hasNewerPage() {
            return this.activeIndex > 0;
        },
        hasOlderPage() {
            return this.activeIndex < this.orderedNotes.length - 1;
        },
    },
    watch: {
        'notebook.id'() {
            this.activeTab = 'entries';
            this.showInsightsModal = false;
            this.historyNote = null;
            this.lockMessage = null;
            this.showRemoveLock = false;
            this.clearFilters();
            this.loadNotebookData();
        },
        requestedNoteId(noteId) {
            if (noteId) {
                this.selectEntryById(noteId);
            }
        },
    },
    mounted() {
        this.loadNotebookData();
        window.addEventListener('mousemove', this.resetInactivityLock);
        window.addEventListener('keydown', this.resetInactivityLock);
    },
    beforeUnmount() {
        clearTimeout(this.inactivityTimer);
        window.removeEventListener('mousemove', this.resetInactivityLock);
        window.removeEventListener('keydown', this.resetInactivityLock);
    },
    methods: {
        moodFor(value) {
            return getMoodMeta(value);
        },
        resetInactivityLock() {
            clearTimeout(this.inactivityTimer);
            if (this.notebook.is_locked && this.notebook.is_unlocked) {
                this.inactivityTimer = setTimeout(() => {
                    this.lockNow();
                }, 15 * 60 * 1000);
            }
        },
        loadNotebookData() {
            if (this.isLockedOut) {
                this.notes = [];
                this.trashedNotes = [];
                this.activeNote = null;
                this.insights = null;
                return;
            }
            this.get();
            this.loadTrash();
            this.loadInsights();
            this.resetInactivityLock();
        },
        handleUnlocked() {
            this.$emit('lock-updated', {
                id: this.notebook.id,
                is_locked: true,
                is_unlocked: true,
            });
            this.$nextTick(() => {
                this.loadNotebookData();
            });
        },
        setPasscode() {
            if (this.lockBusy || this.newPasscode.length < 4) return;
            this.lockBusy = true;
            this.lockMessage = null;
            this.lockError = false;

            window.axios
                .post(`/notebook/${this.notebook.id}/lock`, { passcode: this.newPasscode })
                .then(() => {
                    this.newPasscode = '';
                    this.$emit('lock-updated', {
                        id: this.notebook.id,
                        is_locked: true,
                        is_unlocked: true,
                    });
                    this.lockMessage = 'Passcode lock enabled for this journal.';
                    this.resetInactivityLock();
                })
                .catch((error) => {
                    this.lockError = true;
                    this.lockMessage = error?.response?.data?.message || "Couldn't enable lock.";
                })
                .finally(() => {
                    this.lockBusy = false;
                });
        },
        lockNow() {
            if (!this.notebook.is_locked || this.lockBusy) return;
            this.lockBusy = true;
            clearTimeout(this.inactivityTimer);

            window.axios
                .post(`/notebook/${this.notebook.id}/lock`)
                .then(() => {
                    this.notes = [];
                    this.trashedNotes = [];
                    this.activeNote = null;
                    this.insights = null;
                    this.$emit('lock-updated', {
                        id: this.notebook.id,
                        is_locked: true,
                        is_unlocked: false,
                    });
                })
                .catch((error) => {
                    console.error(error);
                })
                .finally(() => {
                    this.lockBusy = false;
                });
        },
        removePasscode() {
            if (!this.removePasscodeInput || this.lockBusy) return;
            this.lockBusy = true;
            this.lockMessage = null;
            this.lockError = false;

            window.axios
                .delete(`/notebook/${this.notebook.id}/lock`, {
                    data: { passcode: this.removePasscodeInput },
                })
                .then(() => {
                    this.removePasscodeInput = '';
                    this.showRemoveLock = false;
                    this.$emit('lock-updated', {
                        id: this.notebook.id,
                        is_locked: false,
                        is_unlocked: true,
                    });
                    this.lockMessage = 'Passcode lock removed.';
                })
                .catch((error) => {
                    this.lockError = true;
                    this.lockMessage = error?.response?.data?.message || 'Incorrect passcode.';
                })
                .finally(() => {
                    this.lockBusy = false;
                });
        },
        emitCounts() {
            this.$emit('counts-updated', {
                id: this.notebook.id,
                notesCount: this.notes.length,
                trashedCount: this.trashedNotes.length,
            });
            if (this.todayIso) {
                const hasToday = this.notes.some((n) => n.entry_date_value === this.todayIso);
                this.$emit('today-status', {
                    id: this.notebook.id,
                    hasTodayEntry: hasToday,
                });
            }
        },
        get() {
            this.errorMessage = null;
            window.axios
                .get(`/notebook/${this.notebook.id}`)
                .then((response) => {
                    this.notes = response.data;
                    if (this.requestedNoteId) {
                        this.selectEntryById(this.requestedNoteId);
                    } else {
                        this.activeNote = this.orderedNotes.length ? this.orderedNotes[0] : null;
                    }
                    this.emitCounts();
                })
                .catch((error) => {
                    if (error?.response?.status === 423) {
                        this.$emit('lock-updated', {
                            id: this.notebook.id,
                            is_locked: true,
                            is_unlocked: false,
                        });
                        return;
                    }
                    this.errorMessage = "Your entries couldn't be loaded. Please try again.";
                    console.error(error);
                });
        },
        loadInsights() {
            this.insightsLoading = true;
            window.axios
                .get(`/notebook/${this.notebook.id}/insights`)
                .then((response) => {
                    this.insights = response.data;
                })
                .catch((error) => {
                    if (error?.response?.status !== 423) {
                        console.error(error);
                    }
                })
                .finally(() => {
                    this.insightsLoading = false;
                });
        },
        openInsights() {
            this.showInsightsModal = true;
            this.loadInsights();
        },
        openCalendarTab() {
            this.activeTab = 'calendar';
        },
        handleCalendarSelect({ date, hasEntry }) {
            if (hasEntry) {
                const match = this.orderedNotes.find((n) => n.entry_date_value === date);
                if (match) {
                    this.activeNote = match;
                    this.activeTab = 'entries';
                }
            } else {
                this.add(date);
            }
        },
        selectEntryById(noteId) {
            const match = this.notes.find((n) => n.id === noteId);
            if (match) {
                this.activeNote = match;
                this.activeTab = 'entries';
                this.$emit('note-selected-handled');
            }
        },
        goOlderPage() {
            if (this.hasOlderPage) {
                this.activeNote = this.orderedNotes[this.activeIndex + 1];
            }
        },
        goNewerPage() {
            if (this.hasNewerPage) {
                this.activeNote = this.orderedNotes[this.activeIndex - 1];
            }
        },
        openHistory(note) {
            this.historyNote = note;
        },
        handleRevisionRestored(restoredNote) {
            this.updateEntry(restoredNote);
            if (this.activeNote && this.activeNote.id === restoredNote.id) {
                this.activeNote = { ...restoredNote };
            }
        },
        loadTrash() {
            window.axios
                .get(`/notebook/${this.notebook.id}/trash`)
                .then((response) => {
                    this.trashedNotes = response.data;
                    this.emitCounts();
                })
                .catch((error) => {
                    if (error?.response?.status !== 423) {
                        console.error(error);
                    }
                });
        },
        openTrash() {
            this.activeTab = 'trash';
            this.loadTrash();
        },
        toggleMoodFilter(mood) {
            this.selectedMood = this.selectedMood === mood ? '' : mood;
        },
        toggleTagFilter(tag) {
            this.selectedTag = this.selectedTag === tag ? '' : tag;
        },
        clearFilters() {
            this.searchQuery = '';
            this.selectedMood = '';
            this.selectedTag = '';
            this.onlyPinned = false;
        },
        add(entryDate = null) {
            if (this.creating || this.isLockedOut) return;

            this.creating = true;
            this.errorMessage = null;
            this.activeTab = 'entries';

            const payload = { note_book_id: this.notebook.id };
            if (typeof entryDate === 'string' && entryDate) {
                payload.entry_date = entryDate;
            }

            window.axios
                .post('/note', payload)
                .then((response) => {
                    const note = response.data;
                    this.notes.unshift(note);
                    this.activeNote = note;
                    this.clearFilters();
                    this.$emit('set-read-mode', false);
                    this.emitCounts();
                    this.loadInsights();
                })
                .catch((error) => {
                    this.errorMessage = "A new entry couldn't be created. Please try again.";
                    console.error(error);
                })
                .finally(() => {
                    this.creating = false;
                });
        },
        change(note) {
            this.activeNote = note;
            this.errorMessage = null;
        },
        updateEntry(updatedNote) {
            const index = this.notes.findIndex((entry) => entry.id === updatedNote.id);
            if (index !== -1) {
                Object.assign(this.notes[index], updatedNote);
            }
            this.emitCounts();
            this.loadInsights();
        },
        handleTrashed(trashedNote) {
            this.notes = this.notes.filter((note) => note.id !== trashedNote.id);
            this.trashedNotes.unshift(trashedNote);
            this.activeNote = this.orderedNotes.length ? this.orderedNotes[0] : null;
            this.emitCounts();
            this.loadInsights();
        },
        restoreNote(note) {
            this.errorMessage = null;
            window.axios
                .post(`/note/${note.id}/restore`)
                .then((response) => {
                    const restored = response.data;
                    this.trashedNotes = this.trashedNotes.filter((item) => item.id !== note.id);
                    this.notes.unshift(restored);
                    this.activeNote = restored;
                    this.activeTab = 'entries';
                    this.emitCounts();
                    this.loadInsights();
                })
                .catch((error) => {
                    this.errorMessage = "That entry couldn't be restored. Please try again.";
                    console.error(error);
                });
        },
        forceDeleteNote(note) {
            if (!window.confirm(`Permanently delete "${note.title}"? This cannot be undone.`)) return;

            this.errorMessage = null;
            window.axios
                .delete(`/note/${note.id}/force`)
                .then(() => {
                    this.trashedNotes = this.trashedNotes.filter((item) => item.id !== note.id);
                    this.emitCounts();
                })
                .catch((error) => {
                    this.errorMessage = "That entry couldn't be permanently deleted.";
                    console.error(error);
                });
        },
        emptyTrash() {
            if (!window.confirm('Permanently delete all trashed entries in this journal? This cannot be undone.')) return;

            this.errorMessage = null;
            window.axios
                .delete(`/notebook/${this.notebook.id}/trash`)
                .then(() => {
                    this.trashedNotes = [];
                    this.emitCounts();
                })
                .catch((error) => {
                    this.errorMessage = "Trash couldn't be emptied. Please try again.";
                    console.error(error);
                });
        },
        setAppearance(field, value) {
            if (this.appearanceSaving || this.notebook[field] === value) return;

            this.appearanceSaving = true;
            this.appearanceError = null;
            this.appearanceStatus = null;
            window.axios
                .patch(`/notebook/${this.notebook.id}`, { [field]: value })
                .then(() => {
                    this.$emit('appearance-updated', {
                        id: this.notebook.id,
                        field,
                        value,
                    });
                    this.appearanceStatus = 'Journal style saved.';
                })
                .catch((error) => {
                    this.appearanceError = "That style couldn't be saved. Please try again.";
                    console.error(error);
                })
                .finally(() => {
                    this.appearanceSaving = false;
                });
        },
    },
};
</script>
