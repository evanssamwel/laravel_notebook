<template>
    <div class="journal-layout">
        <aside class="journal-sidebar">
            <div class="journal-sidebar-heading">
                <div>
                    <p class="diary-eyebrow">YOUR COLLECTION</p>
                    <h2>Journals</h2>
                </div>
                <a href="/notebook/create" class="journal-add" aria-label="Create a journal" title="Create a journal">+</a>
            </div>

            <p class="journal-sidebar-hint">Choose a journal to open its pages.</p>
            <div class="journal-list" v-if="notebooks.length">
                <div
                    class="journal-list-item"
                    v-for="notebook in notebooks"
                    :key="notebook.id"
                    :class="{ 'is-active': activeNotebook && activeNotebook.id === notebook.id }"
                >
                    <button class="journal-select" @click="change(notebook)">
                        <span class="journal-book-icon"><i class="ti-book"></i></span>
                        <span class="journal-name" v-if="!isActiveEdit(notebook)">{{ notebook.title }}</span>
                        <input
                            v-else
                            type="text"
                            class="journal-rename"
                            v-model="activeNoteBookEditTitle"
                            :id="activeNoteBookEditId"
                            aria-label="Journal name"
                            @click.stop
                            @keyup.enter="updateActiveEdit"
                        />
                    </button>
                    <div class="journal-actions" v-if="isActiveEdit(notebook)">
                        <button type="button" aria-label="Cancel rename" @click="closeActiveEdit"><i class="ti-close"></i></button>
                        <button type="button" aria-label="Save journal name" @click="updateActiveEdit"><i class="ti-check"></i></button>
                    </div>
                    <div class="journal-actions" v-else>
                        <button type="button" aria-label="Rename journal" title="Rename journal" @click="edit(notebook)"><i class="ti-pencil"></i></button>
                        <button type="button" class="journal-delete" aria-label="Delete journal" title="Delete journal" @click="destroy(notebook)"><i class="ti-trash"></i></button>
                    </div>
                </div>
            </div>

            <div v-else class="journal-sidebar-empty">
                <i class="ti-book"></i>
                <p>Your journals will live here.</p>
            </div>
        </aside>

        <notes
            v-if="activeNotebook"
            :notebook="activeNotebook"
            @appearance-updated="updateAppearance"
        ></notes>
        <section v-else class="journal-welcome">
            <div class="welcome-mark"><i class="ti-book"></i></div>
            <p class="diary-eyebrow">BEGIN WHEN YOU'RE READY</p>
            <h2>Your story belongs here.</h2>
            <p>Create a journal, then start with whatever is on your mind today. There are no rules and no perfect way to begin.</p>
            <a href="/notebook/create" class="btn diary-primary-button">Create your first journal</a>
        </section>

        <p v-if="errorMessage" class="diary-error" role="alert">{{ errorMessage }}</p>
    </div>
</template>

<script>
import Note from "./Notes";

export default {
    data() {
        return {
            notebooks: [],
            activeNotebook: null,
            activeNoteBookEdit: null,
            activeNoteBookEditTitle: null,
            errorMessage: null
        };
    },
    components: {
        notes: Note
    },
    methods: {
        get() {
            axios
                .get("/notebook")
                .then(response => {
                    this.notebooks = response.data;
                    this.activeNotebook = this.notebooks[0];
                })
                .catch(error => {
                    this.errorMessage = "Your journals couldn't be loaded. Please refresh the page.";
                    console.error(error);
                });
        },
        edit(notebook) {
            this.activeNoteBookEdit = notebook;
            this.activeNoteBookEditTitle = notebook.title;
            this.$nextTick(() =>
                document.getElementById(this.activeNoteBookEditId).focus()
            );
        },
        destroy(notebook) {
            if (!window.confirm(`Delete "${notebook.title}" and all of its entries? This cannot be undone.`)) return;

            axios
                .delete(`/notebook/${notebook.id}`)
                .then(response => {
                    this.notebooks = this.notebooks.filter(
                        el => el.id !== notebook.id
                    );
                    this.activeNotebook = this.notebooks[0];
                })
                .catch(error => {
                    this.errorMessage = "That journal couldn't be deleted. Please try again.";
                    console.error(error);
                });
        },
        change(notebook) {
            this.activeNotebook = notebook;

            if(this.activeNoteBookEdit && this.activeNotebook.id !== this.activeNoteBookEdit.id) {
                this.closeActiveEdit();
            }
        },
        updateAppearance({ id, field, value }) {
            const notebook = this.notebooks.find(entry => entry.id === id);
            if (notebook) this.$set(notebook, field, value);
        },
        isActiveEdit(notebook) {
            return (
                this.activeNoteBookEdit &&
                notebook.id == this.activeNoteBookEdit.id
            );
        },
        updateActiveEdit() {
            if (!this.activeNoteBookEditTitle || !this.activeNoteBookEditTitle.trim()) return;

            if (this.activeNoteBookEdit.title == this.activeNoteBookEditTitle)
                return this.closeActiveEdit();

            let index = this.notebooks.findIndex(
                notebook => notebook.id == this.activeNoteBookEdit.id
            );

            axios
                .patch(`/notebook/${this.activeNoteBookEdit.id}`, {
                    title: this.activeNoteBookEditTitle
                })
                .then(response => {
                    this.notebooks[index].title = this.activeNoteBookEditTitle;
                })
                .catch(error => {
                    this.errorMessage = "The journal name couldn't be saved. Please try again.";
                    console.error(error);
                })
                .finally(() => {
                    this.closeActiveEdit();
                });
        },
        closeActiveEdit() {
            this.activeNoteBookEdit = null;
            this.activeNoteBookEditTitle = null;
        }
    },
    computed: {
        activeNoteBookEditId() {
            return `notebook-input-${this.activeNoteBookEdit.id}`;
        }
    },
    mounted() {
        this.get();
    }
};
</script>
