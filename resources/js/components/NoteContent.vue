<template>
    <article class="diary-page" :class="['paper-' + paperColor, 'font-' + fontFamily]">
        <header class="diary-page-header">
            <div class="page-date">
                <span class="page-date-icon"><i class="ti-calendar"></i></span>
                <div>
                    <p class="diary-eyebrow">A PAGE FROM YOUR LIFE</p>
                    <time>{{ note.date }} <span aria-hidden="true">·</span> {{ note.time }}</time>
                </div>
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
            <p class="page-prompt">Start anywhere. What has been on your mind today?</p>
        </header>

        <div class="diary-rule"></div>
        <div
            ref="content"
            class="diary-editor ck-content"
            aria-label="Diary entry"
            v-html="note.content || ''"
        ></div>

        <div v-if="editorError" class="diary-error" role="alert">{{ editorError }}</div>

        <footer class="diary-page-footer">
            <div class="save-status" :class="'save-status-' + saveState" role="status" aria-live="polite">
                <i :class="saveState === 'saved' ? 'ti-check' : (saveState === 'error' ? 'ti-alert' : 'ti-cloud-up')"></i>
                <span>{{ saveLabel }}</span>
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
                    <i class="ti-trash"></i> Delete entry
                </button>
            </div>
        </footer>
    </article>
</template>

<script>
require("../ckeditor5-build-balloon-block/build/ckeditor");

export default {
    props: {
        note: {
            type: Object,
            required: true
        },
        paperColor: {
            type: String,
            default: "linen"
        },
        fontFamily: {
            type: String,
            default: "serif"
        }
    },
    data() {
        return {
            contentEditor: null,
            draftTitle: this.note.title,
            saveState: "saved",
            saveTimer: null,
            saveQueue: Promise.resolve(),
            editorVersion: 0,
            editorError: null,
            editorOptions: {
                placeholder: "Dear diary, ...",
                image: {
                    toolbar: ["imageTextAlternative", "|", "imageStyle:alignLeft", "imageStyle:full", "imageStyle:alignRight"],
                    styles: ["full", "alignLeft", "alignRight"]
                },
                mediaEmbed: {
                    previewsInData: true
                },
                simpleUpload: {
                    uploadUrl: "/upload",
                    headers: {
                        "X-CSRF-TOKEN": window.csrf
                    }
                }
            }
        };
    },
    computed: {
        saveLabel() {
            if (this.saveState === "saving") return "Saving your words...";
            if (this.saveState === "unsaved") return "Changes not saved yet";
            if (this.saveState === "error") return "Couldn't save. Try again.";
            return "Your words are saved";
        }
    },
    watch: {
        note(note, previousNote) {
            if (previousNote) this.flushPending(previousNote);
            this.draftTitle = note ? note.title : "";
            this.saveState = "saved";
            this.editorError = null;
            this.initializeEditor(note);
        }
    },
    methods: {
        scheduleSave() {
            if (!this.note) return;

            this.saveState = "unsaved";
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => {
                this.saveNow();
            }, 900);
        },
        saveNow() {
            clearTimeout(this.saveTimer);
            this.saveTimer = null;
            if (!this.note) return Promise.resolve();

            return this.persistNote(
                this.note,
                this.draftTitle,
                this.contentEditor ? this.contentEditor.getData() : (this.note.content || "")
            );
        },
        flushPending(note) {
            if (this.saveTimer) {
                clearTimeout(this.saveTimer);
                this.saveTimer = null;
            }

            if (this.saveState === "unsaved") {
                return this.persistNote(
                    note,
                    this.draftTitle,
                    this.contentEditor ? this.contentEditor.getData() : (note.content || "")
                );
            }
        },
        persistNote(note, title, content) {
            const entryTitle = (title || "").trim() || note.date;
            this.saveState = "saving";

            const request = this.saveQueue
                .catch(() => {})
                .then(() => axios.patch(`/note/${note.id}`, {
                    title: entryTitle,
                    content: content
                }));

            this.saveQueue = request
                .then(() => {
                    this.$emit("updated", {
                        id: note.id,
                        title: entryTitle,
                        content: content
                    });
                    if (this.note && this.note.id === note.id) {
                        this.draftTitle = entryTitle;
                        this.saveState = "saved";
                    }
                })
                .catch(error => {
                    console.error(error);
                    if (this.note && this.note.id === note.id) {
                        this.saveState = "error";
                    }
                });

            return this.saveQueue;
        },
        async initializeEditor(note) {
            const version = ++this.editorVersion;
            const previousEditor = this.contentEditor;
            this.contentEditor = null;

            if (previousEditor) {
                try {
                    await previousEditor.destroy();
                } catch (error) {
                    console.error(error);
                }
            }

            if (!note || version !== this.editorVersion || !this.$refs.content) return;

            this.$refs.content.innerHTML = note.content || "";
            try {
                const editor = await BalloonEditor.create(this.$refs.content, this.editorOptions);
                if (version !== this.editorVersion || !this.note || this.note.id !== note.id) {
                    await editor.destroy();
                    return;
                }

                this.contentEditor = editor;
                editor.model.document.on("change:data", this.scheduleSave);
            } catch (error) {
                console.error(error);
                if (version === this.editorVersion) {
                    this.editorError = "The writing area couldn't be opened. Please refresh and try again.";
                }
            }
        },
        deleteNote() {
            if (!window.confirm("Delete this diary entry? This cannot be undone.")) return;

            axios
                .delete(`/note/${this.note.id}`)
                .then(() => {
                    this.$emit("deleted");
                })
                .catch(error => {
                    console.error(error);
                    this.editorError = "This entry couldn't be deleted. Please try again.";
                });
        }
    },
    mounted() {
        this.initializeEditor(this.note);
    },
    beforeDestroy() {
        this.editorVersion += 1;
        this.flushPending(this.note);
        clearTimeout(this.saveTimer);
        if (this.contentEditor) this.contentEditor.destroy();
    }
};
</script>
