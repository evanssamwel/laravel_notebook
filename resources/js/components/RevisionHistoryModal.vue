<template>
    <div class="diary-modal-backdrop" role="dialog" aria-modal="true" aria-label="Entry version history" @click.self="$emit('close')">
        <div class="diary-modal history-modal">
            <header class="diary-modal-header">
                <div>
                    <p class="diary-eyebrow">VERSION HISTORY</p>
                    <h3>{{ entryTitle }}</h3>
                </div>
                <button type="button" class="diary-modal-close" aria-label="Close version history" @click="$emit('close')">×</button>
            </header>

            <div v-if="loading" class="diary-modal-body">
                <p class="modal-muted">Loading previous snapshots…</p>
            </div>

            <div v-else-if="!revisions.length" class="diary-modal-body">
                <p class="modal-muted">
                    No previous snapshots yet. As you edit this entry over time, automatic snapshots will appear here so you can safely restore an earlier draft.
                </p>
            </div>

            <div v-else class="history-layout">
                <aside class="history-list">
                    <button
                        v-for="rev in revisions"
                        :key="rev.id"
                        type="button"
                        class="history-list-item"
                        :class="{ 'is-selected': selected && selected.id === rev.id }"
                        @click="selected = rev"
                    >
                        <span class="history-time">{{ rev.created_label }}</span>
                        <strong>{{ rev.title }}</strong>
                        <span class="history-words">{{ rev.word_count }} words</span>
                    </button>
                </aside>

                <div v-if="selected" class="history-preview">
                    <div class="history-preview-header">
                        <div>
                            <p class="history-time">Snapshot from {{ selected.created_label }}</p>
                            <h4>{{ selected.title }}</h4>
                        </div>
                        <button
                            type="button"
                            class="diary-primary-button history-restore-btn"
                            :disabled="restoring"
                            @click="restoreSelected"
                        >
                            {{ restoring ? 'Restoring…' : 'Restore this version' }}
                        </button>
                    </div>
                    <div class="history-preview-body ck-content" v-html="selected.content || '<p><em>(Empty entry)</em></p>'"></div>
                </div>
            </div>

            <p v-if="errorMessage" class="diary-error history-error" role="alert">{{ errorMessage }}</p>
        </div>
    </div>
</template>

<script>
export default {
    name: 'RevisionHistoryModal',
    props: {
        noteId: {
            type: Number,
            required: true,
        },
        entryTitle: {
            type: String,
            default: 'Entry',
        },
    },
    emits: ['close', 'restored'],
    data() {
        return {
            revisions: [],
            selected: null,
            loading: true,
            restoring: false,
            errorMessage: null,
        };
    },
    mounted() {
        this.loadRevisions();
    },
    methods: {
        loadRevisions() {
            this.loading = true;
            this.errorMessage = null;
            window.axios
                .get(`/note/${this.noteId}/revisions`)
                .then((response) => {
                    this.revisions = response.data || [];
                    this.selected = this.revisions[0] || null;
                })
                .catch((error) => {
                    this.errorMessage = "Couldn't load version history.";
                    console.error(error);
                })
                .finally(() => {
                    this.loading = false;
                });
        },
        restoreSelected() {
            if (!this.selected || this.restoring) return;
            if (!window.confirm('Restore this earlier snapshot? Your current version will be saved in history first.')) return;

            this.restoring = true;
            this.errorMessage = null;

            window.axios
                .post(`/note/${this.noteId}/revisions/${this.selected.id}/restore`)
                .then((response) => {
                    this.$emit('restored', response.data);
                    this.$emit('close');
                })
                .catch((error) => {
                    this.errorMessage = "That snapshot couldn't be restored. Please try again.";
                    console.error(error);
                })
                .finally(() => {
                    this.restoring = false;
                });
        },
    },
};
</script>
