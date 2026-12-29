<template>
    <section class="journal-content" :class="{ 'is-focus-mode': focusMode }">
        <div class="journal-writing">
            <note-content
                v-if="activeNote"
                :note="activeNote"
                :paper-color="notebook.paper_color || 'linen'"
                :font-family="notebook.font_family || 'serif'"
                :available-tags="allTags"
                :focus-mode="focusMode"
                @updated="updateEntry"
                @deleted="handleTrashed"
                @toggle-focus="$emit('toggle-focus')"
            ></note-content>

            <div v-else class="first-page">
                <div class="first-page-icon"><i class="ti-pencil-alt"></i></div>
                <p class="diary-eyebrow">A FRESH PAGE</p>
                <h2>What would you like to remember?</h2>
                <p>Write about your day, a thought you can't shake, or something small that made you smile.</p>
                <button type="button" class="diary-primary-button" :disabled="creating" @click="add">
                    <i class="ti-pencil-alt"></i>
                    {{ creating ? "Opening a fresh page..." : "Write your first entry" }}
                </button>
            </div>
        </div>

        <aside v-show="!focusMode" class="entry-archive">
            <div class="archive-heading">
                <div>
                    <p class="diary-eyebrow">YOUR STORY, DAY BY DAY</p>
                    <h2>{{ showTrash ? "Trash" : "Past entries" }}</h2>
                </div>
                <button
                    class="archive-new-entry"
                    type="button"
                    aria-label="Write a new entry"
                    title="Write a new entry"
                    :disabled="creating"
                    @click="add"
                >
                    <i class="ti-plus"></i>
                </button>
            </div>

            <div class="archive-tabs" role="tablist">
                <button
                    type="button"
                    role="tab"
                    class="archive-tab"
                    :class="{ 'is-active': !showTrash }"
                    :aria-selected="!showTrash"
                    @click="showTrash = false"
                >
                    Entries <span>{{ notes.length }}</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    class="archive-tab"
                    :class="{ 'is-active': showTrash }"
                    :aria-selected="showTrash"
                    @click="openTrash"
                >
                    Trash <span>{{ trashedNotes.length }}</span>
                </button>
            </div>

            <template v-if="!showTrash">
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

                <div v-if="usedMoods.length || allTags.length" class="archive-filters">
                    <div v-if="usedMoods.length" class="archive-filter-row">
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
                    <summary><i class="ti-palette"></i> Customize &amp; export</summary>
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

                        <fieldset class="export-controls">
                            <legend>Export backup</legend>
                            <div class="export-links">
                                <a :href="`/notebook/${notebook.id}/export?format=markdown`" class="export-button">
                                    <i class="ti-download"></i> Markdown (.md)
                                </a>
                                <a :href="`/notebook/${notebook.id}/export?format=json`" class="export-button">
                                    <i class="ti-download"></i> JSON (.json)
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
                                <span v-if="moodFor(note.mood)" class="entry-list-mood" :title="moodFor(note.mood).label">
                                    {{ moodFor(note.mood).icon }}
                                </span>
                            </span>
                            <strong>{{ note.title }}</strong>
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
                    @click="add"
                >
                    <i class="ti-pencil-alt"></i> Write a new entry
                </button>
            </template>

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
    </section>
</template>

<script>
import NoteContent from './NoteContent.vue';
import { MOODS, getMoodMeta } from '../moods';

export default {
    name: 'Notes',
    components: {
        'note-content': NoteContent,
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
    },
    emits: ['appearance-updated', 'toggle-focus', 'counts-updated'],
    data() {
        return {
            notes: [],
            trashedNotes: [],
            activeNote: null,
            showTrash: false,
            creating: false,
            errorMessage: null,
            searchQuery: '',
            selectedMood: '',
            selectedTag: '',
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
        };
    },
    computed: {
        hasActiveFilters() {
            return Boolean(this.searchQuery.trim() || this.selectedMood || this.selectedTag);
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
        filteredNotes() {
            const query = this.searchQuery.trim().toLowerCase();
            return this.notes
                .filter((note) => {
                    if (this.selectedMood && note.mood !== this.selectedMood) return false;
                    if (this.selectedTag && !(note.tags || []).includes(this.selectedTag)) return false;
                    if (!query) return true;

                    const plain = (note.content || '').replace(/<[^>]+>/g, ' ');
                    const tags = (note.tags || []).map((t) => `#${t}`).join(' ');
                    const haystack = `${note.title || ''} ${plain} ${tags} ${note.date || ''}`.toLowerCase();
                    return haystack.includes(query);
                })
                .sort((a, b) => {
                    const dateA = a.entry_date_value || '';
                    const dateB = b.entry_date_value || '';
                    if (dateA !== dateB) return dateB.localeCompare(dateA);
                    return b.id - a.id;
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
    },
    watch: {
        'notebook.id'() {
            this.showTrash = false;
            this.clearFilters();
            this.loadNotebookData();
        },
    },
    mounted() {
        this.loadNotebookData();
    },
    methods: {
        moodFor(value) {
            return getMoodMeta(value);
        },
        loadNotebookData() {
            this.get();
            this.loadTrash();
        },
        emitCounts() {
            this.$emit('counts-updated', {
                id: this.notebook.id,
                notesCount: this.notes.length,
                trashedCount: this.trashedNotes.length,
            });
        },
        get() {
            this.errorMessage = null;
            window.axios
                .get(`/notebook/${this.notebook.id}`)
                .then((response) => {
                    this.notes = response.data;
                    this.activeNote = this.notes.length ? this.notes[0] : null;
                    this.emitCounts();
                })
                .catch((error) => {
                    this.errorMessage = "Your entries couldn't be loaded. Please try again.";
                    console.error(error);
                });
        },
        loadTrash() {
            window.axios
                .get(`/notebook/${this.notebook.id}/trash`)
                .then((response) => {
                    this.trashedNotes = response.data;
                    this.emitCounts();
                })
                .catch((error) => {
                    console.error(error);
                });
        },
        openTrash() {
            this.showTrash = true;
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
        },
        add() {
            if (this.creating) return;

            this.creating = true;
            this.errorMessage = null;
            this.showTrash = false;

            window.axios
                .post('/note', { note_book_id: this.notebook.id })
                .then((response) => {
                    const note = response.data;
                    this.notes.unshift(note);
                    this.activeNote = note;
                    this.clearFilters();
                    this.emitCounts();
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
        },
        handleTrashed(trashedNote) {
            this.notes = this.notes.filter((note) => note.id !== trashedNote.id);
            this.trashedNotes.unshift(trashedNote);
            this.activeNote = this.notes.length ? this.notes[0] : null;
            this.emitCounts();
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
                    this.showTrash = false;
                    this.emitCounts();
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
