<template>
    <section class="journal-content">
        <div class="journal-writing">
            <note-content
                v-if="activeNote"
                :note="activeNote"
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
            errorMessage: null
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
