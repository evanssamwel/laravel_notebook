<template>
    <div>
        <header v-show="!focusMode" class="diary-heading">
            <div>
                <p class="diary-eyebrow">YOUR PRIVATE JOURNAL</p>
                <h1>A little space for your life</h1>
                <p class="diary-intro">Keep the moments, thoughts, and small details you want to remember.</p>
            </div>
            <div class="diary-today">
                <span>Today</span>
                <time>{{ resolvedTodayLabel }}</time>
                <div class="daily-habit-row">
                    <span v-if="writtenToday" class="daily-habit-pill is-done" role="status">
                        <i class="ti-check" aria-hidden="true"></i> Written today
                    </span>
                    <button
                        v-else
                        type="button"
                        class="daily-habit-pill is-pending"
                        @click="startTodaysEntry"
                    >
                        <i class="ti-pencil-alt" aria-hidden="true"></i> Start today's entry
                    </button>
                </div>
            </div>
        </header>

        <bookshelf-view
            v-if="showBookshelf"
            :notebooks="notebooks"
            :active-notebook-id="activeNotebook ? activeNotebook.id : null"
            :submitting="submittingJournal"
            @open-journal="openFromShelf"
            @close-shelf="showBookshelf = false"
            @create-journal="createJournalFromShelf"
        ></bookshelf-view>

        <div v-else class="journal-layout" :class="{ 'is-focus-mode': focusMode }">
        <aside v-show="!focusMode" class="journal-sidebar">
            <div class="journal-sidebar-heading">
                <div>
                    <p class="diary-eyebrow">YOUR COLLECTION</p>
                    <h2>Journals</h2>
                </div>
                <div class="sidebar-heading-btns">
                    <button
                        type="button"
                        class="journal-add journal-shelf-btn"
                        aria-label="Open Bookshelf view"
                        title="Bookshelf view"
                        @click="showBookshelf = true"
                    >
                        <i class="ti-layout-grid2"></i>
                    </button>
                    <button
                        type="button"
                        class="journal-add"
                        :aria-expanded="creatingJournal"
                        aria-label="Create a journal"
                        title="Create a journal"
                        @click="toggleCreateJournal"
                    >
                        {{ creatingJournal ? '×' : '+' }}
                    </button>
                </div>
            </div>

            <button
                type="button"
                class="sidebar-quick-search"
                title="Search across all journals (Ctrl+K)"
                @click="showCommandPalette = true"
            >
                <i class="ti-search" aria-hidden="true"></i>
                <span>Quick search…</span>
                <kbd>Ctrl+K</kbd>
            </button>

            <form
                v-if="creatingJournal"
                class="journal-inline-create"
                @submit.prevent="createJournal"
            >
                <input
                    ref="newJournalInput"
                    v-model="newJournalTitle"
                    type="text"
                    maxlength="255"
                    class="journal-rename"
                    aria-label="New journal name"
                    placeholder="Journal name..."
                    :disabled="submittingJournal"
                    @keydown.escape="cancelCreateJournal"
                />
                <div class="journal-inline-create-actions">
                    <button
                        type="submit"
                        class="diary-mini-primary"
                        :disabled="submittingJournal || !newJournalTitle.trim()"
                    >
                        {{ submittingJournal ? 'Creating...' : 'Create' }}
                    </button>
                    <button
                        type="button"
                        class="diary-mini-ghost"
                        :disabled="submittingJournal"
                        @click="cancelCreateJournal"
                    >
                        Cancel
                    </button>
                </div>
            </form>

            <p class="journal-sidebar-hint">Choose a journal to open its pages.</p>

            <div v-if="notebooks.length" class="journal-list">
                <div
                    v-for="notebook in notebooks"
                    :key="notebook.id"
                    class="journal-list-item"
                    :class="{ 'is-active': activeNotebook && activeNotebook.id === notebook.id }"
                >
                    <button type="button" class="journal-select" @click="change(notebook)">
                        <span
                            class="journal-cover-pip"
                            :class="'cover-dot-' + (notebook.cover_color || 'walnut')"
                            aria-hidden="true"
                        ></span>
                        <span class="journal-book-icon">
                            <i :class="notebook.is_locked ? (notebook.is_unlocked ? 'ti-unlock' : 'ti-lock') : 'ti-book'"></i>
                        </span>
                        <span v-if="!isActiveEdit(notebook)" class="journal-name">{{ notebook.title }}</span>
                        <input
                            v-else
                            :id="activeNoteBookEditId"
                            v-model="activeNoteBookEditTitle"
                            type="text"
                            class="journal-rename"
                            aria-label="Journal name"
                            @click.stop
                            @keyup.enter="updateActiveEdit"
                            @keyup.escape="closeActiveEdit"
                        />
                        <span
                            v-if="!isActiveEdit(notebook) && typeof notebook.notes_count === 'number'"
                            class="journal-count"
                            :title="notebook.notes_count + ' entries'"
                        >
                            {{ notebook.notes_count }}
                        </span>
                    </button>
                    <div v-if="isActiveEdit(notebook)" class="journal-actions is-visible">
                        <button type="button" aria-label="Cancel rename" @click="closeActiveEdit"><i class="ti-close"></i></button>
                        <button type="button" aria-label="Save journal name" @click="updateActiveEdit"><i class="ti-check"></i></button>
                    </div>
                    <div v-else class="journal-actions">
                        <button type="button" aria-label="Rename journal" title="Rename journal" @click="edit(notebook)"><i class="ti-pencil"></i></button>
                        <button type="button" class="journal-delete" aria-label="Delete journal" title="Delete journal" @click="destroy(notebook)"><i class="ti-trash"></i></button>
                    </div>
                </div>
            </div>

            <div v-else-if="!loading" class="journal-sidebar-empty">
                <i class="ti-book"></i>
                <p>Your journals will live here.</p>
            </div>

            <div class="sidebar-footer">
                <a href="/account/export-zip" class="sidebar-import-btn sidebar-zip-btn">
                    <i class="ti-zip"></i>
                    Download full archive (.zip)
                </a>
                <button
                    type="button"
                    class="sidebar-import-btn"
                    :disabled="importingBackup"
                    @click="triggerImport"
                >
                    <i class="ti-upload"></i>
                    {{ importingBackup ? 'Importing backup…' : 'Import JSON backup' }}
                </button>
                <input
                    ref="importInput"
                    type="file"
                    accept="application/json,.json"
                    class="sr-only"
                    @change="onImportSelected"
                />
                <p v-if="importSuccess" class="sidebar-import-status" role="status">{{ importSuccess }}</p>
            </div>
        </aside>

        <notes
            v-if="activeNotebook"
            ref="notesPane"
            :notebook="activeNotebook"
            :focus-mode="focusMode"
            :read-mode="readMode"
            :requested-note-id="requestedNoteId"
            :today-iso="resolvedTodayIso"
            @appearance-updated="updateAppearance"
            @lock-updated="updateLockState"
            @toggle-focus="toggleFocusMode"
            @set-read-mode="readMode = $event"
            @counts-updated="updateCounts"
            @today-status="updateTodayStatus"
            @note-selected-handled="requestedNoteId = null"
        ></notes>
        <section v-else-if="!loading" class="journal-welcome">
            <div class="welcome-mark"><i class="ti-book"></i></div>
            <p class="diary-eyebrow">BEGIN WHEN YOU'RE READY</p>
            <h2>Your story belongs here.</h2>
            <p>Create a journal, then start with whatever is on your mind today. There are no rules and no perfect way to begin.</p>
            <button type="button" class="diary-primary-button" @click="openCreateJournal">
                Create your first journal
            </button>
        </section>

        <p v-if="errorMessage" class="diary-error" role="alert">{{ errorMessage }}</p>

        <command-palette
            v-if="showCommandPalette"
            :has-active-journal="Boolean(activeNotebook)"
            :read-mode="readMode"
            @close="showCommandPalette = false"
            @select-entry="jumpToEntry"
            @action="handlePaletteAction"
        ></command-palette>
    </div>
    </div>
</template>

<script>
import Notes from './Notes.vue';
import CommandPalette from './CommandPalette.vue';
import BookshelfView from './BookshelfView.vue';

export default {
    name: 'Notebooks',
    components: {
        notes: Notes,
        'command-palette': CommandPalette,
        'bookshelf-view': BookshelfView,
    },
    props: {
        todayLabel: {
            type: String,
            default: '',
        },
        todayIso: {
            type: String,
            default: '',
        },
    },
    data() {
        return {
            notebooks: [],
            activeNotebook: null,
            activeNoteBookEdit: null,
            activeNoteBookEditTitle: '',
            creatingJournal: false,
            newJournalTitle: '',
            submittingJournal: false,
            importingBackup: false,
            importSuccess: null,
            showBookshelf: false,
            focusMode: false,
            readMode: false,
            showCommandPalette: false,
            requestedNoteId: null,
            loading: true,
            errorMessage: null,
        };
    },
    computed: {
        activeNoteBookEditId() {
            return this.activeNoteBookEdit ? `notebook-input-${this.activeNoteBookEdit.id}` : '';
        },
        resolvedTodayLabel() {
            if (this.todayLabel) return this.todayLabel;
            return new Date().toLocaleDateString('en-US', {
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric',
            });
        },
        resolvedTodayIso() {
            if (this.todayIso) return this.todayIso;
            const d = new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },
        writtenToday() {
            return this.notebooks.some((nb) => Boolean(nb.has_today_entry));
        },
    },
    watch: {
        focusMode(enabled) {
            document.body.classList.toggle('diary-focus-active', enabled);
        },
    },
    mounted() {
        this.get();
        window.addEventListener('keydown', this.handleKeydown);
    },
    beforeUnmount() {
        document.body.classList.remove('diary-focus-active');
        window.removeEventListener('keydown', this.handleKeydown);
    },
    methods: {
        handleKeydown(event) {
            const key = event.key.toLowerCase();
            if ((event.metaKey || event.ctrlKey) && key === 'k') {
                event.preventDefault();
                this.showCommandPalette = !this.showCommandPalette;
            } else if ((event.metaKey || event.ctrlKey) && key === 'e' && !event.shiftKey) {
                event.preventDefault();
                if (this.activeNotebook) {
                    this.readMode = !this.readMode;
                }
            } else if ((event.metaKey || event.ctrlKey) && event.shiftKey && key === 'f') {
                event.preventDefault();
                if (this.activeNotebook) {
                    this.toggleFocusMode();
                }
            } else if (event.key === 'Escape') {
                if (this.showCommandPalette) {
                    this.showCommandPalette = false;
                } else if (this.focusMode) {
                    this.focusMode = false;
                }
            }
        },
        toggleFocusMode() {
            this.focusMode = !this.focusMode;
        },
        get() {
            this.loading = true;
            window.axios
                .get('/notebook')
                .then((response) => {
                    this.notebooks = response.data;
                    this.activeNotebook = this.notebooks[0] || null;
                })
                .catch((error) => {
                    this.errorMessage = "Your journals couldn't be loaded. Please refresh the page.";
                    console.error(error);
                })
                .finally(() => {
                    this.loading = false;
                });
        },
        jumpToEntry(item) {
            const targetNotebook = this.notebooks.find((n) => n.id === item.notebook_id);
            if (!targetNotebook) return;
            this.requestedNoteId = item.note_id;
            if (!this.activeNotebook || this.activeNotebook.id !== targetNotebook.id) {
                this.activeNotebook = targetNotebook;
            }
        },
        handlePaletteAction(actionId) {
            if (actionId === 'new-entry') {
                this.$refs.notesPane?.add();
            } else if (actionId === 'toggle-mode') {
                this.readMode = !this.readMode;
            } else if (actionId === 'toggle-focus') {
                this.toggleFocusMode();
            } else if (actionId === 'open-insights') {
                this.$refs.notesPane?.openInsights();
            } else if (actionId === 'print-book' && this.activeNotebook) {
                window.open(`/notebook/${this.activeNotebook.id}/print`, '_blank', 'noopener');
            } else if (actionId === 'new-journal') {
                this.focusMode = false;
                this.openCreateJournal();
            }
        },
        triggerImport() {
            this.$refs.importInput?.click();
        },
        onImportSelected(event) {
            const file = event.target?.files?.[0];
            event.target.value = '';
            if (!file || this.importingBackup) return;

            this.importingBackup = true;
            this.errorMessage = null;
            this.importSuccess = null;

            const formData = new FormData();
            formData.append('backup', file);

            window.axios
                .post('/notebook/import', formData, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                })
                .then((response) => {
                    const { notebook, imported_count: count } = response.data;
                    this.notebooks.unshift(notebook);
                    this.activeNotebook = notebook;
                    this.importSuccess = `Imported "${notebook.title}" (${count} ${count === 1 ? 'entry' : 'entries'}).`;
                })
                .catch((error) => {
                    this.errorMessage = error?.response?.data?.message || "That backup couldn't be imported.";
                    console.error(error);
                })
                .finally(() => {
                    this.importingBackup = false;
                });
        },
        openCreateJournal() {
            this.creatingJournal = true;
            this.errorMessage = null;
            this.$nextTick(() => {
                this.$refs.newJournalInput?.focus();
            });
        },
        toggleCreateJournal() {
            if (this.creatingJournal) {
                this.cancelCreateJournal();
            } else {
                this.openCreateJournal();
            }
        },
        cancelCreateJournal() {
            this.creatingJournal = false;
            this.newJournalTitle = '';
        },
        createJournal() {
            const title = this.newJournalTitle.trim();
            if (!title || this.submittingJournal) return;

            this.submitNewJournal({ title });
        },
        createJournalFromShelf(payload) {
            this.submitNewJournal(payload, true);
        },
        submitNewJournal(payload, closeShelfAfter = false) {
            if (!payload.title || this.submittingJournal) return;

            this.submittingJournal = true;
            this.errorMessage = null;

            window.axios
                .post('/notebook', payload)
                .then((response) => {
                    const created = response.data;
                    this.notebooks.unshift(created);
                    this.activeNotebook = created;
                    this.cancelCreateJournal();
                    if (closeShelfAfter) this.showBookshelf = false;
                })
                .catch((error) => {
                    const msg = error?.response?.data?.errors?.title?.[0];
                    this.errorMessage = msg || "That journal couldn't be created. Please try again.";
                    console.error(error);
                })
                .finally(() => {
                    this.submittingJournal = false;
                });
        },
        openFromShelf(notebook) {
            this.activeNotebook = notebook;
            this.showBookshelf = false;
        },
        edit(notebook) {
            this.activeNoteBookEdit = notebook;
            this.activeNoteBookEditTitle = notebook.title;
            this.$nextTick(() => {
                const input = document.getElementById(this.activeNoteBookEditId);
                input?.focus();
                input?.select();
            });
        },
        destroy(notebook) {
            if (!window.confirm(`Delete "${notebook.title}" and move its entries to trash?`)) return;

            this.errorMessage = null;
            window.axios
                .delete(`/notebook/${notebook.id}`)
                .then(() => {
                    this.notebooks = this.notebooks.filter((el) => el.id !== notebook.id);
                    if (this.activeNotebook && this.activeNotebook.id === notebook.id) {
                        this.activeNotebook = this.notebooks[0] || null;
                    }
                })
                .catch((error) => {
                    this.errorMessage = "That journal couldn't be deleted. Please try again.";
                    console.error(error);
                });
        },
        change(notebook) {
            this.activeNotebook = notebook;
            this.errorMessage = null;

            if (this.activeNoteBookEdit && this.activeNotebook.id !== this.activeNoteBookEdit.id) {
                this.closeActiveEdit();
            }
        },
        updateAppearance({ id, field, value }) {
            const notebook = this.notebooks.find((entry) => entry.id === id);
            if (notebook) {
                notebook[field] = value;
            }
        },
        updateLockState({ id, is_locked: isLocked, is_unlocked: isUnlocked }) {
            const notebook = this.notebooks.find((entry) => entry.id === id);
            if (notebook) {
                notebook.is_locked = isLocked;
                notebook.is_unlocked = isUnlocked;
            }
        },
        updateCounts({ id, notesCount, trashedCount }) {
            const notebook = this.notebooks.find((entry) => entry.id === id);
            if (notebook) {
                if (typeof notesCount === 'number') notebook.notes_count = notesCount;
                if (typeof trashedCount === 'number') notebook.trashed_notes_count = trashedCount;
            }
        },
        updateTodayStatus({ id, hasTodayEntry }) {
            const notebook = this.notebooks.find((entry) => entry.id === id);
            if (notebook) {
                notebook.has_today_entry = Boolean(hasTodayEntry);
            }
        },
        startTodaysEntry() {
            if (!this.activeNotebook) {
                this.showBookshelf = false;
                this.openCreateJournal();
                return;
            }
            this.showBookshelf = false;
            this.readMode = false;
            this.$nextTick(() => {
                this.$refs.notesPane?.add(this.resolvedTodayIso);
            });
        },
        isActiveEdit(notebook) {
            return Boolean(this.activeNoteBookEdit && notebook.id === this.activeNoteBookEdit.id);
        },
        updateActiveEdit() {
            const trimmed = (this.activeNoteBookEditTitle || '').trim();
            if (!trimmed || !this.activeNoteBookEdit) return;

            if (this.activeNoteBookEdit.title === trimmed) {
                this.closeActiveEdit();
                return;
            }

            const target = this.activeNoteBookEdit;
            this.errorMessage = null;

            window.axios
                .patch(`/notebook/${target.id}`, { title: trimmed })
                .then(() => {
                    const notebook = this.notebooks.find((entry) => entry.id === target.id);
                    if (notebook) notebook.title = trimmed;
                })
                .catch((error) => {
                    const msg = error?.response?.data?.errors?.title?.[0];
                    this.errorMessage = msg || "The journal name couldn't be saved. Please try again.";
                    console.error(error);
                })
                .finally(() => {
                    this.closeActiveEdit();
                });
        },
        closeActiveEdit() {
            this.activeNoteBookEdit = null;
            this.activeNoteBookEditTitle = '';
        },
    },
};
</script>
