<template>
    <section class="journal-content">
        <div class="journal-writing">
            <note-content
                v-if="activeNote"
                :note="activeNote"
                :paper-color="notebook.paper_color || 'linen'"
                :font-family="notebook.font_family || 'serif'"
                @updated="updateEntry"
                @deleted="deleted"
            ></note-content>

            <div v-else class="first-page">
                <div class="first-page-icon"><i class="ti-pencil-alt"></i></div>
                <p class="diary-eyebrow">A FRESH PAGE</p>
                <h2>What would you like to remember?</h2>
                <p>Write about your day, a thought you can't shake, or something small that made you smile.</p>
                <button class="btn diary-primary-button" :disabled="creating" @click="add">
                    <i class="ti-pencil-alt"></i>
                    {{ creating ? "Opening a fresh page..." : "Write your first entry" }}
                </button>
            </div>
        </div>

        <aside class="entry-archive">
            <div class="archive-heading">
                <div>
                    <p class="diary-eyebrow">YOUR STORY, DAY BY DAY</p>
                    <h2>Past entries</h2>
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

            <p class="archive-note">No prompts, no pressure. Just your life, in your words.</p>

            <details class="appearance-settings">
                <summary><i class="ti-palette"></i> Customize this journal</summary>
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

                    <p v-if="appearanceSaving" class="appearance-status" role="status">Saving your journal style…</p>
                    <p v-else-if="appearanceError" class="appearance-status appearance-error" role="alert">{{ appearanceError }}</p>
                    <p v-else-if="appearanceStatus" class="appearance-status" role="status">{{ appearanceStatus }}</p>
                </div>
            </details>

            <div v-if="errorMessage" class="diary-error" role="alert">{{ errorMessage }}</div>

            <div v-if="notes.length" class="entry-list">
                <button
                    v-for="note in notes"
                    :key="note.id"
                    type="button"
                    class="entry-list-item"
                    :class="{ 'is-selected': activeNote && activeNote.id === note.id }"
                    @click="change(note)"
                >
                    <span class="entry-list-date">{{ note.date }} <span aria-hidden="true">·</span> {{ note.time }}</span>
                    <strong>{{ note.title }}</strong>
                </button>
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
        </aside>
    </section>
</template>

<script>
import NoteContent from "./NoteContent";

export default {
    props: {
        notebook: {
            type: Object,
            required: true
        }
    },
    data() {
        return {
            notes: [],
            activeNote: null,
            creating: false,
            errorMessage: null,
            appearanceSaving: false,
            appearanceError: null,
            appearanceStatus: null,
            papers: [
                { value: "linen", label: "Linen" },
                { value: "rosewater", label: "Rosewater" },
                { value: "sage", label: "Sage" },
                { value: "ocean", label: "Ocean" },
                { value: "lavender", label: "Lavender" },
                { value: "sand", label: "Warm sand" },
                { value: "midnight", label: "Midnight" }
            ],
            fonts: [
                { value: "serif", label: "Classic" },
                { value: "sans", label: "Simple" },
                { value: "typewriter", label: "Typewriter" }
            ]
        };
    },
    components: {
        "note-content": NoteContent
    },
    watch: {
        notebook() {
            this.get();
        }
    },
    methods: {
        get() {
            this.errorMessage = null;
            axios
                .get(`/notebook/${this.notebook.id}`)
                .then(response => {
                    this.notes = response.data;
                    this.activeNote = this.notes.length ? this.notes[0] : null;
                })
                .catch(error => {
                    this.errorMessage = "Your entries couldn't be loaded. Please try again.";
                    console.error(error);
                });
        },
        add() {
            if (this.creating) return;

            this.creating = true;
            this.errorMessage = null;
            axios
                .post("/note", { note_book_id: this.notebook.id })
                .then(response => {
                    const note = response.data;
                    this.notes.unshift(note);
                    this.activeNote = note;
                })
                .catch(error => {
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
            const note = this.notes.find(entry => entry.id === updatedNote.id);
            if (note) {
                note.title = updatedNote.title;
                note.content = updatedNote.content;
            }
        },
        setAppearance(field, value) {
            if (this.appearanceSaving || this.notebook[field] === value) return;

            this.appearanceSaving = true;
            this.appearanceError = null;
            this.appearanceStatus = null;
            axios
                .patch(`/notebook/${this.notebook.id}`, { [field]: value })
                .then(() => {
                    this.$emit("appearance-updated", {
                        id: this.notebook.id,
                        field: field,
                        value: value
                    });
                    this.appearanceStatus = "Journal style saved.";
                })
                .catch(error => {
                    this.appearanceError = "That style couldn't be saved. Please try again.";
                    console.error(error);
                })
                .finally(() => {
                    this.appearanceSaving = false;
                });
        },
        deleted() {
            this.notes = this.notes.filter(note => note.id !== this.activeNote.id);
            this.activeNote = this.notes.length ? this.notes[0] : null;
        }
    },
    mounted() {
        this.get();
    }
};
</script>
