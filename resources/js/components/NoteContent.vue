<template>
    <article
        class="diary-page"
        :class="[
            'paper-' + paperColor,
            'font-' + fontFamily,
            { 'is-focus-page': focusMode, 'is-read-mode': readMode }
        ]"
    >
        <header class="diary-page-header">
            <div class="page-top-bar">
                <div class="page-date">
                    <span class="page-date-icon"><i class="ti-calendar"></i></span>
                    <div>
                        <p class="diary-eyebrow">{{ readMode ? 'READING PAGE' : 'A PAGE FROM YOUR LIFE' }}</p>
                        <div class="page-date-controls">
                            <time
                                v-if="!editingDate || readMode"
                                class="page-date-display"
                                :class="{ 'is-clickable': !readMode }"
                                @click="!readMode && openDatePicker()"
                            >
                                {{ displayDate }} <span aria-hidden="true">·</span> {{ note.time }}
                                <template v-if="readMode && (draftLocation || draftWeather)">
                                    <template v-if="draftLocation"> <span aria-hidden="true">·</span> {{ draftLocation }}</template>
                                    <template v-if="draftWeather"> <span aria-hidden="true">·</span> {{ draftWeather }}</template>
                                </template>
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
                                v-if="!editingDate && !readMode"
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

                <div class="page-top-controls">
                    <div class="mode-switch" role="group" aria-label="Reading or writing mode">
                        <button
                            type="button"
                            class="mode-switch-btn"
                            :class="{ 'is-active': readMode }"
                            :aria-pressed="readMode"
                            title="Read your journal calmly (Ctrl+E)"
                            @click="$emit('set-read-mode', true)"
                        >
                            <i class="ti-book"></i> Read
                        </button>
                        <button
                            type="button"
                            class="mode-switch-btn"
                            :class="{ 'is-active': !readMode }"
                            :aria-pressed="!readMode"
                            title="Write and edit this page (Ctrl+E)"
                            @click="$emit('set-read-mode', false)"
                        >
                            <i class="ti-pencil"></i> Write
                        </button>
                    </div>

                    <button
                        type="button"
                        class="page-icon-pill"
                        :class="{ 'is-starred': draftPinned }"
                        :aria-pressed="draftPinned"
                        :title="draftPinned ? 'Unpin favorite entry' : 'Star as favorite entry'"
                        @click="togglePin"
                    >
                        <span>{{ draftPinned ? '★' : '☆' }}</span>
                    </button>

                    <button
                        type="button"
                        class="focus-mode-button"
                        :aria-pressed="focusMode"
                        title="Toggle distraction-free focus mode (Ctrl+Shift+F)"
                        @click="$emit('toggle-focus')"
                    >
                        <i :class="focusMode ? 'ti-fullscreen' : 'ti-layout-width-full'"></i>
                        <span>{{ focusMode ? 'Exit focus' : 'Focus' }}</span>
                    </button>
                </div>
            </div>

            <!-- Read Mode Title & Metadata -->
            <template v-if="readMode">
                <h1 class="diary-read-title">{{ draftTitle || displayDate }}</h1>

                <div v-if="currentMoodMeta || draftTags.length" class="read-meta-row">
                    <span v-if="currentMoodMeta" class="read-mood-badge">
                        {{ currentMoodMeta.icon }} Feeling {{ currentMoodMeta.label.toLowerCase() }}
                    </span>
                    <span v-for="tag in draftTags" :key="tag" class="tag-chip">#{{ tag }}</span>
                </div>
            </template>

            <!-- Write Mode Title & Metadata -->
            <template v-else>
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
                    <div class="stamp-bar">
                        <label class="stamp-field">
                            <span class="stamp-icon" aria-hidden="true">📍</span>
                            <input
                                v-model="draftLocation"
                                type="text"
                                maxlength="120"
                                class="stamp-input"
                                placeholder="Location (e.g. Nairobi)"
                                aria-label="Entry location"
                                @input="scheduleSave"
                                @blur="saveNow"
                            />
                        </label>
                        <label class="stamp-field">
                            <span class="stamp-icon" aria-hidden="true">🌤</span>
                            <input
                                v-model="draftWeather"
                                type="text"
                                maxlength="80"
                                class="stamp-input"
                                placeholder="Weather (e.g. 21°C · Clear evening)"
                                aria-label="Entry weather"
                                @input="scheduleSave"
                                @blur="saveNow"
                            />
                        </label>
                        <button
                            type="button"
                            class="stamp-detect-btn"
                            :disabled="detectingStamp"
                            title="Detect current city and weather"
                            @click="autoDetectStamp"
                        >
                            {{ detectingStamp ? 'Detecting…' : 'Auto-stamp' }}
                        </button>
                    </div>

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
            </template>
        </header>

        <!-- Optional Quiet Starters on Blank Write Pages -->
        <div v-if="!readMode && isBlankContent && !dismissedStarters" class="entry-starters">
            <div class="entry-starters-header">
                <span class="entry-starters-label">Need a gentle start?</span>
                <button type="button" class="entry-starters-dismiss" @click="dismissedStarters = true">Blank page</button>
            </div>
            <div class="entry-starters-pills">
                <button
                    v-for="tpl in templates"
                    :key="tpl.id"
                    type="button"
                    class="starter-pill"
                    @click="applyTemplate(tpl)"
                >
                    <span>{{ tpl.icon }}</span> {{ tpl.label }}
                </button>
                <button type="button" class="starter-pill starter-pill-prompt" @click="insertRandomPrompt">
                    <span>💭</span> Give me a prompt
                </button>
            </div>
            <p v-if="activePrompt" class="starter-prompt-callout">
                <em>“{{ activePrompt }}”</em>
            </p>
        </div>

        <!-- Write Mode Formatting Bar -->
        <div v-if="!readMode && editor" class="diary-toolbar" role="toolbar" aria-label="Formatting tools">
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
                title="Insert inline image"
                aria-label="Insert inline image"
                @click="triggerImageUpload"
            >
                <i class="ti-image"></i> {{ uploadingImage ? 'Uploading...' : 'Inline image' }}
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

        <!-- Read Mode Content vs Write Mode Ruled Editor -->
        <div v-if="readMode" class="diary-read-body ck-content">
            <div v-if="!isBlankContent" v-html="draftContent"></div>
            <p v-else class="diary-read-empty">
                This page is still blank. Switch to <strong>Write</strong> mode whenever you're ready to fill it in.
            </p>
        </div>
        <editor-content v-else-if="editor" :editor="editor" class="diary-editor-shell" />

        <!-- Pinned Polaroid Memories Board -->
        <polaroid-board
            :note-id="note.id"
            :photos="draftPhotos"
            :read-mode="readMode"
            @updated="onPhotosUpdated"
        ></polaroid-board>

        <!-- Voice Memos -->
        <voice-memo-recorder
            :note-id="note.id"
            :memos="draftVoiceMemos"
            :read-mode="readMode"
            @updated="onVoiceMemosUpdated"
        ></voice-memo-recorder>

        <div v-if="editorError" class="diary-error" role="alert">{{ editorError }}</div>

        <!-- Book Page Flip Bar in Read Mode -->
        <nav v-if="readMode" class="book-page-nav" aria-label="Page navigation">
            <button
                type="button"
                class="book-nav-btn"
                :disabled="!hasOlder"
                @click="$emit('navigate-older')"
            >
                ← Older page
            </button>
            <span class="book-page-position">
                Page {{ pageIndex + 1 }} of {{ totalPages }}
            </span>
            <button
                type="button"
                class="book-nav-btn"
                :disabled="!hasNewer"
                @click="$emit('navigate-newer')"
            >
                Newer page →
            </button>
        </nav>

        <footer class="diary-page-footer">
            <div class="footer-left">
                <div v-if="!readMode" class="save-status" :class="'save-status-' + saveState" role="status" aria-live="polite">
                    <i :class="saveState === 'saved' ? 'ti-check' : (saveState === 'error' ? 'ti-alert' : 'ti-cloud-up')"></i>
                    <span>{{ saveLabel }}</span>
                </div>
                <span v-if="!readMode" class="footer-dot" aria-hidden="true">·</span>
                <span class="word-count" aria-live="polite">
                    {{ wordCount }} {{ wordCount === 1 ? 'word' : 'words' }}
                    <template v-if="wordCount > 0"> · {{ readingMinutes }} min read</template>
                </span>
            </div>
            <div class="page-actions">
                <button
                    type="button"
                    class="footer-action-btn"
                    title="View entry revision history"
                    @click="$emit('open-history', note)"
                >
                    <i class="ti-time"></i> History
                    <span v-if="note.revisions_count" class="footer-pill-count">{{ note.revisions_count }}</span>
                </button>
                <a
                    :href="`/notebook/${note.note_book_id}/print?note=${note.id}`"
                    target="_blank"
                    rel="noopener"
                    class="footer-action-btn"
                    title="Print this page as PDF"
                >
                    <i class="ti-printer"></i> Print
                </a>
                <button
                    v-if="!readMode && (saveState === 'unsaved' || saveState === 'error')"
                    type="button"
                    class="save-entry-button"
                    @click="saveNow"
                >
                    <i class="ti-save"></i> Save now
                </button>
                <button v-if="!readMode" type="button" class="delete-entry-button" @click="deleteNote">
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
import PolaroidBoard from './PolaroidBoard.vue';
import VoiceMemoRecorder from './VoiceMemoRecorder.vue';
import { MOODS, getMoodMeta } from '../moods';
import { ENTRY_TEMPLATES, WRITING_PROMPTS } from '../templates';

export default {
    name: 'NoteContent',
    components: {
        EditorContent,
        'polaroid-board': PolaroidBoard,
        'voice-memo-recorder': VoiceMemoRecorder,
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
        readMode: {
            type: Boolean,
            default: false,
        },
        pageIndex: {
            type: Number,
            default: 0,
        },
        totalPages: {
            type: Number,
            default: 1,
        },
        hasOlder: {
            type: Boolean,
            default: false,
        },
        hasNewer: {
            type: Boolean,
            default: false,
        },
    },
    emits: [
        'updated',
        'deleted',
        'toggle-focus',
        'set-read-mode',
        'open-history',
        'navigate-older',
        'navigate-newer',
    ],
    data() {
        return {
            editor: null,
            moods: MOODS,
            templates: ENTRY_TEMPLATES,
            draftTitle: this.note.title || '',
            draftEntryDate: this.note.entry_date_value || '',
            draftLocation: this.note.location || '',
            draftWeather: this.note.weather || '',
            draftMood: this.note.mood || null,
            draftTags: Array.isArray(this.note.tags) ? [...this.note.tags] : [],
            draftPinned: Boolean(this.note.is_pinned),
            draftPhotos: Array.isArray(this.note.photos) ? [...this.note.photos] : [],
            draftVoiceMemos: Array.isArray(this.note.voice_memos) ? [...this.note.voice_memos] : [],
            draftContent: this.note.content || '',
            tagInput: '',
            editingDate: false,
            detectingStamp: false,
            dismissedStarters: false,
            activePrompt: '',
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
        currentMoodMeta() {
            return getMoodMeta(this.draftMood);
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
        isBlankContent() {
            const hasImage = /<img\b/i.test(this.draftContent || '');
            return this.wordCount === 0 && !hasImage;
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
        'note.content'(newContent) {
            if (this.saveState === 'saved' && newContent !== this.draftContent) {
                this.loadNoteIntoDraft(this.note);
            }
        },
        readMode(isReading) {
            if (isReading) {
                this.flushPendingById(this.note?.id);
            }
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
            this.draftLocation = note?.location || '';
            this.draftWeather = note?.weather || '';
            this.draftMood = note?.mood || null;
            this.draftTags = Array.isArray(note?.tags) ? [...note.tags] : [];
            this.draftPinned = Boolean(note?.is_pinned);
            this.draftPhotos = Array.isArray(note?.photos) ? [...note.photos] : [];
            this.draftVoiceMemos = Array.isArray(note?.voice_memos) ? [...note.voice_memos] : [];
            this.draftContent = note?.content || '';
            this.tagInput = '';
            this.editingDate = false;
            this.dismissedStarters = false;
            this.activePrompt = '';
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
                if (!this.readMode) this.saveNow();
                return;
            }

            if (this.readMode && !['INPUT', 'TEXTAREA'].includes(document.activeElement?.tagName)) {
                if (event.key === 'ArrowLeft' && this.hasOlder) {
                    event.preventDefault();
                    this.$emit('navigate-older');
                } else if (event.key === 'ArrowRight' && this.hasNewer) {
                    event.preventDefault();
                    this.$emit('navigate-newer');
                }
            }
        },
        applyTemplate(tpl) {
            if (!this.editor) return;
            this.editor.commands.setContent(tpl.content, true);
            this.draftContent = this.editor.getHTML();
            this.dismissedStarters = true;
            this.editor.commands.focus('end');
            this.saveNow();
        },
        insertRandomPrompt() {
            const choices = WRITING_PROMPTS.filter((p) => p !== this.activePrompt);
            const chosen = choices[Math.floor(Math.random() * choices.length)] || WRITING_PROMPTS[0];
            this.activePrompt = chosen;
            if (this.editor) {
                this.editor.commands.setContent(`<blockquote><p>${chosen}</p></blockquote><p></p>`, true);
                this.draftContent = this.editor.getHTML();
                this.editor.commands.focus('end');
                this.scheduleSave();
            }
        },
        togglePin() {
            this.draftPinned = !this.draftPinned;
            this.saveNow();
        },
        onPhotosUpdated(photos) {
            this.draftPhotos = photos;
            this.$emit('updated', {
                ...this.note,
                photos,
            });
        },
        onVoiceMemosUpdated(voiceMemos) {
            this.draftVoiceMemos = voiceMemos;
            this.$emit('updated', {
                ...this.note,
                voice_memos: voiceMemos,
            });
        },
        autoDetectStamp() {
            if (this.detectingStamp || typeof navigator === 'undefined' || !navigator.geolocation) {
                this.editorError = 'Location detection is unavailable in this browser. You can type your location and weather manually.';
                return;
            }

            this.detectingStamp = true;
            this.editorError = null;

            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    const { latitude, longitude } = position.coords;
                    try {
                        const [weatherRes, geoRes] = await Promise.allSettled([
                            fetch(`https://api.open-meteo.com/v1/forecast?latitude=${latitude}&longitude=${longitude}&current=temperature_2m,weather_code`),
                            fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${latitude}&lon=${longitude}`),
                        ]);

                        if (weatherRes.status === 'fulfilled' && weatherRes.value.ok) {
                            const wData = await weatherRes.value.json();
                            const temp = Math.round(wData?.current?.temperature_2m);
                            const code = wData?.current?.weather_code;
                            const label = this.describeWeatherCode(code);
                            if (!Number.isNaN(temp)) {
                                this.draftWeather = `${temp}°C · ${label}`;
                            }
                        }

                        if (geoRes.status === 'fulfilled' && geoRes.value.ok) {
                            const gData = await geoRes.value.json();
                            const addr = gData?.address || {};
                            const city = addr.city || addr.town || addr.village || addr.county || addr.state;
                            if (city) {
                                this.draftLocation = city;
                            }
                        }

                        this.saveNow();
                    } catch (error) {
                        console.error(error);
                        this.editorError = "Couldn't fetch live weather right now. Feel free to type it in manually.";
                    } finally {
                        this.detectingStamp = false;
                    }
                },
                () => {
                    this.detectingStamp = false;
                    this.editorError = 'Location permission was declined. You can type your location and weather manually.';
                },
                { timeout: 8000 }
            );
        },
        describeWeatherCode(code) {
            if (code === 0) return 'Clear skies';
            if ([1, 2, 3].includes(code)) return 'Partly cloudy';
            if ([45, 48].includes(code)) return 'Misty';
            if ([51, 53, 55, 61, 63, 65, 80, 81, 82].includes(code)) return 'Rainy';
            if ([71, 73, 75, 77, 85, 86].includes(code)) return 'Snowy';
            if ([95, 96, 99].includes(code)) return 'Thunderstorm';
            return 'Mild';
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
                location: this.draftLocation || null,
                weather: this.draftWeather || null,
                mood: this.draftMood,
                tags: [...this.draftTags],
                is_pinned: this.draftPinned,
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
                    location: this.draftLocation || null,
                    weather: this.draftWeather || null,
                    mood: this.draftMood,
                    tags: [...this.draftTags],
                    is_pinned: this.draftPinned,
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
                        this.draftPinned = Boolean(saved.is_pinned);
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
