<template>
    <article class="diary-page" :class="['paper-' + paperColor, 'font-' + fontFamily, { 'is-focus-page': focusMode }]">
        <header class="diary-page-header">
            <div class="page-top-bar">
                <div class="page-date">
                    <span class="page-date-icon"><i class="ti-calendar"></i></span>
                    <div>
                        <p class="diary-eyebrow">A PAGE FROM YOUR LIFE</p>
                        <div class="page-date-controls">
                            <time v-if="!editingDate" class="page-date-display" @click="openDatePicker">
                                {{ displayDate }} <span aria-hidden="true">·</span> {{ note.time }}
                            </time>
                            <input
                                v-else
                                ref="dateInput"
                                v-model="draftEntryDate"
                                type="date"
                                class="page-date-input"
                                aria-label="Entry date"
                                @change="onDateChange"
                                @blur="editingDate = false"
                            />
                            <button
                                v-if="!editingDate"
                                type="button"
                                class="page-date-edit-btn"
                                title="Change entry date"
                                aria-label="Change entry date"
                                @click="openDatePicker"
                            >
                                Change date
                            </button>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    class="focus-mode-button"
                    :aria-pressed="focusMode"
                    title="Toggle distraction-free focus mode (Ctrl+Shift+F)"
                    @click="$emit('toggle-focus')"
                >
                    <i :class="focusMode ? 'ti-fullscreen' : 'ti-layout-width-full'"></i>
                    <span>{{ focusMode ? "Exit focus" : "Focus" }}</span>
                </button>
            </div>

            <input
                v-model="draftTitle"
                class="diary-entry-title"
                type="text"
                maxlength="255"
                aria-label="Entry title"
                placeholder="Give this day a title..."
                @input="scheduleSave"
                @blur="saveNow"
            />

            <div class="entry-metadata-bar">
                <div class="mood-selector" role="group" aria-label="Entry mood">
                    <button
                        v-for="mood in moods"
                        :key="mood.value"
                        type="button"
                        class="mood-pill"
                        :class="{ 'is-selected': draftMood === mood.value }"
                        :aria-pressed="draftMood === mood.value"
                        :title="mood.label"
                        @click="selectMood(mood.value)"
                    >
                        <span aria-hidden="true">{{ mood.icon }}</span>
                        <span class="mood-pill-label">{{ mood.label }}</span>
                    </button>
                </div>

                <div class="tags-editor" aria-label="Entry tags">
                    <span v-for="tag in draftTags" :key="tag" class="tag-chip">
                        #{{ tag }}
                        <button
                            type="button"
                            class="tag-chip-remove"
                            :aria-label="'Remove tag ' + tag"
                            @click="removeTag(tag)"
                        >
                            ×
                        </button>
                    </span>
                    <input
                        v-if="draftTags.length < 12"
                        v-model="tagInput"
                        type="text"
                        list="journal-tag-suggestions"
                        class="tag-input"
                        maxlength="32"
                        aria-label="Add a tag"
                        placeholder="+ add tag"
                        @keydown.enter.prevent="commitTag"
                        @keydown="onTagKeydown"
                        @blur="commitTag"
                    />
                    <datalist id="journal-tag-suggestions">
                        <option v-for="tag in availableTags" :key="tag" :value="tag" />
                    </datalist>
                </div>
            </div>
        </header>

        <div v-if="editor" class="diary-toolbar" role="toolbar" aria-label="Formatting tools">
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('bold') }"
                title="Bold"
                aria-label="Bold"
                @click="editor.chain().focus().toggleBold().run()"
            >
                <strong>B</strong>
            </button>
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('italic') }"
                title="Italic"
                aria-label="Italic"
                @click="editor.chain().focus().toggleItalic().run()"
            >
                <em>I</em>
            </button>
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('underline') }"
                title="Underline"
                aria-label="Underline"
                @click="editor.chain().focus().toggleUnderline().run()"
            >
                <u>U</u>
            </button>
            <span class="toolbar-divider" aria-hidden="true"></span>
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('heading', { level: 2 }) }"
                title="Heading"
                aria-label="Heading"
                @click="editor.chain().focus().toggleHeading({ level: 2 }).run()"
            >
                H2
            </button>
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('blockquote') }"
                title="Quote"
                aria-label="Quote"
                @click="editor.chain().focus().toggleBlockquote().run()"
            >
                “”
            </button>
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('bulletList') }"
                title="Bullet list"
                aria-label="Bullet list"
                @click="editor.chain().focus().toggleBulletList().run()"
            >
                • List
            </button>
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('orderedList') }"
                title="Numbered list"
                aria-label="Numbered list"
                @click="editor.chain().focus().toggleOrderedList().run()"
            >
                1. List
            </button>
            <button
                type="button"
                class="toolbar-btn"
                :class="{ 'is-active': editor.isActive('taskList') }"
                title="Checklist"
                aria-label="Checklist"
                @click="editor.chain().focus().toggleTaskList().run()"
            >
                ☑ Tasks
            </button>
            <span class="toolbar-divider" aria-hidden="true"></span>
            <button
                type="button"
                class="toolbar-btn"
                :disabled="uploadingImage"
                title="Insert photo"
                aria-label="Insert photo"
                @click="triggerImageUpload"
            >
                <i class="ti-image"></i> {{ uploadingImage ? "Uploading..." : "Photo" }}
            </button>
            <input
                ref="imageInput"
                type="file"
                accept="image/jpeg,image/png,image/gif,image/webp"
                class="sr-only"
                @change="onImageSelected"
            />
        </div>

        <div class="diary-rule"></div>

        <editor-content v-if="editor" :editor="editor" class="diary-editor-shell" />

        <div v-if="editorError" class="diary-error" role="alert">{{ editorError }}</div>

        <footer class="diary-page-footer">
            <div class="footer-left">
                <div class="save-status" :class="'save-status-' + saveState" role="status" aria-live="polite">
                    <i :class="saveState === 'saved' ? 'ti-check' : (saveState === 'error' ? 'ti-alert' : 'ti-cloud-up')"></i>
                    <span>{{ saveLabel }}</span>
                </div>
                <span class="footer-dot" aria-hidden="true">·</span>
                <span class="word-count" aria-live="polite">
                    {{ wordCount }} {{ wordCount === 1 ? "word" : "words" }}
                    <template v-if="wordCount > 0"> · {{ readingMinutes }} min read</template>
                </span>
            </div>
            <div class="page-actions">
                <button
                    v-if="saveState === 'unsaved' || saveState === 'error'"
                    type="button"
                    class="save-entry-button"
                    @click="saveNow"
                >
                    <i class="ti-save"></i> Save now
                </button>
                <button type="button" class="delete-entry-button" @click="deleteNote">
                    <i class="ti-trash"></i> Move to trash
                </button>
            </div>
        </footer>
    </article>
</template>

<script>
import { Editor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import Link from '@tiptap/extension-link';
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import TaskList from '@tiptap/extension-task-list';
import TaskItem from '@tiptap/extension-task-item';
import { MOODS } from '../moods';

export default {
    name: 'NoteContent',
    components: {
        EditorContent,
    },
    props: {
        note: {
            type: Object,
            required: true,
        },
        paperColor: {
            type: String,
            default: 'linen',
        },
        fontFamily: {
            type: String,
            default: 'serif',
        },
        availableTags: {
            type: Array,
            default: () => [],
        },
        focusMode: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['updated', 'deleted', 'toggle-focus'],
    data() {
        return {
            editor: null,
            moods: MOODS,
            draftTitle: this.note.title || '',
            draftEntryDate: this.note.entry_date_value || '',
            draftMood: this.note.mood || null,
            draftTags: Array.isArray(this.note.tags) ? [...this.note.tags] : [],
            draftContent: this.note.content || '',
            tagInput: '',
            editingDate: false,
            uploadingImage: false,
            saveState: 'saved',
            saveTimer: null,
            saveQueue: Promise.resolve(),
            editorError: null,
            syncingFromProp: false,
        };
    },
    computed: {
        saveLabel() {
            if (this.saveState === 'saving') return 'Saving your words...';
            if (this.saveState === 'unsaved') return 'Changes not saved yet';
            if (this.saveState === 'error') return "Couldn't save. Try again.";
            return 'Your words are saved';
        },
        displayDate() {
            if (!this.draftEntryDate) return this.note.date;
            const parsed = new Date(`${this.draftEntryDate}T12:00:00`);
            if (Number.isNaN(parsed.getTime())) return this.note.date;
            return parsed.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: 'long',
                year: 'numeric',
            });
        },
        wordCount() {
            const plain = (this.draftContent || '')
                .replace(/<[^>]+>/g, ' ')
                .replace(/&nbsp;/g, ' ')
                .trim();
            if (!plain) return 0;
            return plain.split(/\s+/).filter(Boolean).length;
        },
        readingMinutes() {
            return Math.max(1, Math.ceil(this.wordCount / 200));
        },
    },
    watch: {
        'note.id'(newId, oldId) {
            if (oldId && newId !== oldId) {
                this.flushPendingById(oldId);
            }
            this.loadNoteIntoDraft(this.note);
        },
    },
    mounted() {
        this.initEditor();
        window.addEventListener('beforeunload', this.handleBeforeUnload);
        window.addEventListener('keydown', this.handleShortcuts);
    },
    beforeUnmount() {
        this.flushPendingById(this.note?.id);
        clearTimeout(this.saveTimer);
        window.removeEventListener('beforeunload', this.handleBeforeUnload);
        window.removeEventListener('keydown', this.handleShortcuts);
        this.editor?.destroy();
    },
    methods: {
        initEditor() {
            this.editor = new Editor({
                content: this.draftContent || '',
                extensions: [
                    StarterKit,
                    Underline,
                    Link.configure({
                        openOnClick: true,
                        HTMLAttributes: {
                            rel: 'noopener noreferrer',
                            target: '_blank',
                        },
                    }),
                    Image.configure({
                        inline: false,
                    }),
                    TaskList,
                    TaskItem.configure({
                        nested: true,
                    }),
                    Placeholder.configure({
                        placeholder: 'Dear diary, ...',
                    }),
                ],
                editorProps: {
                    attributes: {
                        class: 'diary-editor ck-content',
                        'aria-label': 'Diary entry',
                    },
                    handleDrop: (view, event) => {
                        const file = event.dataTransfer?.files?.[0];
                        if (file && file.type.startsWith('image/')) {
                            event.preventDefault();
                            this.uploadImageFile(file);
                            return true;
                        }
                        return false;
                    },
                    handlePaste: (view, event) => {
                        const file = event.clipboardData?.files?.[0];
                        if (file && file.type.startsWith('image/')) {
                            event.preventDefault();
                            this.uploadImageFile(file);
                            return true;
                        }
                        return false;
                    },
                },
                onUpdate: ({ editor }) => {
                    if (this.syncingFromProp) return;
                    this.draftContent = editor.getHTML();
                    this.scheduleSave();
                },
            });
        },
        loadNoteIntoDraft(note) {
            clearTimeout(this.saveTimer);
            this.saveTimer = null;
            this.draftTitle = note?.title || '';
            this.draftEntryDate = note?.entry_date_value || '';
            this.draftMood = note?.mood || null;
            this.draftTags = Array.isArray(note?.tags) ? [...note.tags] : [];
            this.draftContent = note?.content || '';
            this.tagInput = '';
            this.editingDate = false;
            this.saveState = 'saved';
            this.editorError = null;

            if (this.editor) {
                this.syncingFromProp = true;
                this.editor.commands.setContent(this.draftContent || '', false);
                this.$nextTick(() => {
                    this.syncingFromProp = false;
                });
            }
        },
        handleBeforeUnload(event) {
            if (this.saveState === 'unsaved' || this.saveState === 'saving') {
                event.preventDefault();
                event.returnValue = '';
            }
        },
        handleShortcuts(event) {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                this.saveNow();
            }
        },
        openDatePicker() {
            this.editingDate = true;
            this.$nextTick(() => {
                this.$refs.dateInput?.focus();
            });
        },
        onDateChange() {
            this.editingDate = false;
            this.saveNow();
        },
        selectMood(moodValue) {
            this.draftMood = this.draftMood === moodValue ? null : moodValue;
            this.saveNow();
        },
        onTagKeydown(event) {
            if (event.key === ',' || event.key === 'Tab') {
                if (this.tagInput.trim()) {
                    event.preventDefault();
                    this.commitTag();
                }
            } else if (event.key === 'Backspace' && !this.tagInput && this.draftTags.length) {
                this.draftTags.pop();
                this.saveNow();
            }
        },
        commitTag() {
            const cleaned = this.tagInput
                .replace(/^#+/, '')
                .replace(/,/g, '')
                .trim()
                .toLowerCase();
            this.tagInput = '';
            if (!cleaned || this.draftTags.includes(cleaned) || this.draftTags.length >= 12) return;
            this.draftTags.push(cleaned.slice(0, 32));
            this.saveNow();
        },
        removeTag(tag) {
            this.draftTags = this.draftTags.filter((item) => item !== tag);
            this.saveNow();
        },
        triggerImageUpload() {
            this.$refs.imageInput?.click();
        },
        onImageSelected(event) {
            const file = event.target?.files?.[0];
            if (file) {
                this.uploadImageFile(file);
            }
            event.target.value = '';
        },
        uploadImageFile(file) {
            if (this.uploadingImage) return;

            this.uploadingImage = true;
            this.editorError = null;
            const formData = new FormData();
            formData.append('upload', file);

            window.axios
                .post('/upload', formData, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                })
                .then((response) => {
                    const url = response.data?.url;
                    if (url && this.editor) {
                        this.editor.chain().focus().setImage({ src: url }).run();
                        this.draftContent = this.editor.getHTML();
                        this.saveNow();
                    }
                })
                .catch((error) => {
                    const msg = error?.response?.data?.errors?.upload?.[0];
                    this.editorError = msg || "That image couldn't be uploaded. Please use a JPEG, PNG, GIF, or WebP under 5MB.";
                    console.error(error);
                })
                .finally(() => {
                    this.uploadingImage = false;
                });
        },
        scheduleSave() {
            if (!this.note) return;

            this.saveState = 'unsaved';
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => {
                this.saveNow();
            }, 900);
        },
        saveNow() {
            clearTimeout(this.saveTimer);
            this.saveTimer = null;
            if (!this.note) return Promise.resolve();

            return this.persistSnapshot(this.note.id, {
                title: (this.draftTitle || '').trim() || this.displayDate,
                content: this.editor ? this.editor.getHTML() : this.draftContent,
                entry_date: this.draftEntryDate || this.note.entry_date_value,
                mood: this.draftMood,
                tags: [...this.draftTags],
            });
        },
        flushPendingById(noteId) {
            if (this.saveTimer) {
                clearTimeout(this.saveTimer);
                this.saveTimer = null;
            }
            if (noteId && this.saveState === 'unsaved') {
                return this.persistSnapshot(noteId, {
                    title: (this.draftTitle || '').trim() || this.displayDate,
                    content: this.editor ? this.editor.getHTML() : this.draftContent,
                    entry_date: this.draftEntryDate || this.note?.entry_date_value,
                    mood: this.draftMood,
                    tags: [...this.draftTags],
                });
            }
            return Promise.resolve();
        },
        persistSnapshot(noteId, payload) {
            if (this.note && this.note.id === noteId) {
                this.saveState = 'saving';
            }

            const request = this.saveQueue
                .catch(() => {})
                .then(() => window.axios.patch(`/note/${noteId}`, payload));

            this.saveQueue = request
                .then((response) => {
                    const saved = response.data;
                    this.$emit('updated', saved);
                    if (this.note && this.note.id === noteId) {
                        this.draftTitle = saved.title;
                        this.draftEntryDate = saved.entry_date_value;
                        this.saveState = 'saved';
                    }
                })
                .catch((error) => {
                    console.error(error);
                    if (this.note && this.note.id === noteId) {
                        this.saveState = 'error';
                    }
                });

            return this.saveQueue;
        },
        deleteNote() {
            const target = this.note;
            window.axios
                .delete(`/note/${target.id}`)
                .then(() => {
                    clearTimeout(this.saveTimer);
                    this.saveTimer = null;
                    this.saveState = 'saved';
                    this.$emit('deleted', target);
                })
                .catch((error) => {
                    console.error(error);
                    this.editorError = "This entry couldn't be moved to trash. Please try again.";
                });
        },
    },
};
</script>
