<template>
    <div class="diary-modal-backdrop" role="dialog" aria-modal="true" aria-label="Quick search" @click.self="$emit('close')">
        <div class="diary-modal command-palette">
            <div class="command-input-wrap">
                <i class="ti-search" aria-hidden="true"></i>
                <input
                    ref="searchInput"
                    v-model="query"
                    type="search"
                    class="command-input"
                    placeholder="Search across all journals, entries, or #tags..."
                    @keydown.escape="$emit('close')"
                    @keydown.down.prevent="moveSelection(1)"
                    @keydown.up.prevent="moveSelection(-1)"
                    @keydown.enter.prevent="activateSelected"
                />
                <kbd class="command-kbd">ESC</kbd>
            </div>

            <div class="command-body">
                <div v-if="!query.trim()" class="command-group">
                    <p class="command-group-label">Quick actions</p>
                    <button
                        v-for="(action, idx) in quickActions"
                        :key="action.id"
                        type="button"
                        class="command-item"
                        :class="{ 'is-selected': selectedIndex === idx }"
                        @mouseenter="selectedIndex = idx"
                        @click="runAction(action.id)"
                    >
                        <i :class="action.icon"></i>
                        <span>{{ action.label }}</span>
                        <kbd v-if="action.shortcut" class="command-kbd">{{ action.shortcut }}</kbd>
                    </button>
                </div>

                <div class="command-group">
                    <p class="command-group-label">
                        {{ query.trim() ? 'Matching entries across all journals' : 'Recent entries across your journals' }}
                    </p>
                    <p v-if="loading" class="modal-muted command-empty">Searching…</p>
                    <div v-else-if="results.length">
                        <button
                            v-for="(item, idx) in results"
                            :key="item.note_id"
                            type="button"
                            class="command-item command-result"
                            :class="{ 'is-selected': selectedIndex === offsetIndex(idx) }"
                            @mouseenter="selectedIndex = offsetIndex(idx)"
                            @click="selectEntry(item)"
                        >
                            <div class="command-result-main">
                                <strong>
                                    <span v-if="item.is_pinned" class="star-mark">★</span>
                                    {{ item.title }}
                                </strong>
                                <span v-if="item.excerpt" class="command-result-excerpt">{{ item.excerpt }}</span>
                            </div>
                            <div class="command-result-meta">
                                <span class="command-journal-pill">{{ item.notebook_title }}</span>
                                <span class="command-date">{{ item.date }}</span>
                            </div>
                        </button>
                    </div>
                    <p v-else class="modal-muted command-empty">No matching entries found in your unlocked journals.</p>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'CommandPalette',
    props: {
        hasActiveJournal: {
            type: Boolean,
            default: false,
        },
        readMode: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['close', 'select-entry', 'action'],
    data() {
        return {
            query: '',
            results: [],
            loading: false,
            debounceTimer: null,
            selectedIndex: 0,
        };
    },
    computed: {
        quickActions() {
            const list = [];
            if (this.hasActiveJournal) {
                list.push({ id: 'new-entry', label: 'Write a new entry', icon: 'ti-pencil-alt', shortcut: '' });
                list.push({
                    id: 'toggle-mode',
                    label: this.readMode ? 'Switch to Write mode' : 'Switch to Read mode',
                    icon: this.readMode ? 'ti-pencil' : 'ti-book',
                    shortcut: 'Ctrl+E',
                });
                list.push({ id: 'toggle-focus', label: 'Toggle Focus mode', icon: 'ti-layout-width-full', shortcut: 'Ctrl+Shift+F' });
                list.push({ id: 'open-insights', label: 'View Writing Insights & Streaks', icon: 'ti-stats-up', shortcut: '' });
                list.push({ id: 'print-book', label: 'Print journal as Book / PDF', icon: 'ti-printer', shortcut: '' });
            }
            list.push({ id: 'new-journal', label: 'Create a new journal', icon: 'ti-plus', shortcut: '' });
            return list;
        },
        totalSelectable() {
            const actionsCount = this.query.trim() ? 0 : this.quickActions.length;
            return actionsCount + this.results.length;
        },
    },
    watch: {
        query() {
            this.selectedIndex = 0;
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => {
                this.fetchResults();
            }, 180);
        },
    },
    mounted() {
        this.$nextTick(() => {
            this.$refs.searchInput?.focus();
        });
        this.fetchResults();
    },
    beforeUnmount() {
        clearTimeout(this.debounceTimer);
    },
    methods: {
        offsetIndex(resultIdx) {
            return (this.query.trim() ? 0 : this.quickActions.length) + resultIdx;
        },
        fetchResults() {
            this.loading = true;
            window.axios
                .get('/search', { params: { q: this.query.trim() } })
                .then((response) => {
                    this.results = response.data || [];
                })
                .catch((error) => {
                    console.error(error);
                })
                .finally(() => {
                    this.loading = false;
                });
        },
        moveSelection(delta) {
            if (this.totalSelectable === 0) return;
            this.selectedIndex = (this.selectedIndex + delta + this.totalSelectable) % this.totalSelectable;
        },
        activateSelected() {
            const actionsCount = this.query.trim() ? 0 : this.quickActions.length;
            if (this.selectedIndex < actionsCount) {
                this.runAction(this.quickActions[this.selectedIndex].id);
            } else {
                const entry = this.results[this.selectedIndex - actionsCount];
                if (entry) this.selectEntry(entry);
            }
        },
        runAction(actionId) {
            this.$emit('action', actionId);
            this.$emit('close');
        },
        selectEntry(item) {
            this.$emit('select-entry', item);
            this.$emit('close');
        },
    },
};
</script>
