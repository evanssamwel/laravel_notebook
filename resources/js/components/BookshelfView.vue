<template>
    <section class="bookshelf-stage">
        <header class="bookshelf-header">
            <div>
                <p class="diary-eyebrow">YOUR LIBRARY</p>
                <h2>Bookshelf</h2>
                <p class="diary-intro">Pick a volume off the shelf to open it on your writing desk, or bind a new journal.</p>
            </div>
            <div class="bookshelf-header-actions">
                <a href="/account/export-zip" class="diary-secondary-button">
                    <i class="ti-zip"></i> Full ZIP backup
                </a>
                <button
                    v-if="notebooks.length"
                    type="button"
                    class="diary-primary-button"
                    @click="$emit('close-shelf')"
                >
                    <i class="ti-pencil-alt"></i> Back to desk
                </button>
            </div>
        </header>

        <div class="bookshelf-plank-wrap">
            <div class="bookshelf-grid">
                <button
                    v-for="notebook in notebooks"
                    :key="notebook.id"
                    type="button"
                    class="book-volume"
                    :class="[
                        'cover-' + (notebook.cover_color || 'walnut'),
                        'texture-' + (notebook.cover_texture || 'linen'),
                        { 'is-current': activeNotebookId === notebook.id }
                    ]"
                    @click="$emit('open-journal', notebook)"
                >
                    <span class="book-spine" aria-hidden="true"></span>
                    <span class="book-ribbon" aria-hidden="true"></span>

                    <div class="book-cover-face">
                        <span v-if="notebook.is_locked" class="book-clasp" :title="notebook.is_unlocked ? 'Unlocked' : 'Locked'">
                            <i :class="notebook.is_unlocked ? 'ti-unlock' : 'ti-lock'"></i>
                        </span>

                        <div class="book-title-plate">
                            <span class="book-plate-eyebrow">JOURNAL</span>
                            <strong class="book-plate-title">{{ notebook.title }}</strong>
                        </div>

                        <div class="book-cover-footer">
                            <span>{{ notebook.notes_count || 0 }} {{ (notebook.notes_count || 0) === 1 ? 'page' : 'pages' }}</span>
                            <span class="book-paper-tag">{{ notebook.paper_color || 'linen' }} paper</span>
                        </div>
                    </div>
                </button>

                <!-- Bind a new journal card -->
                <div class="book-volume book-volume-create">
                    <template v-if="!creating">
                        <button type="button" class="book-create-trigger" @click="openCreate">
                            <span class="book-create-plus">+</span>
                            <strong>Bind a new journal</strong>
                            <span>Choose cloth or leather cover</span>
                        </button>
                    </template>

                    <form v-else class="book-create-form" @submit.prevent="submitCreate">
                        <p class="diary-eyebrow">NEW VOLUME</p>
                        <input
                            ref="titleInput"
                            v-model="title"
                            type="text"
                            maxlength="255"
                            class="journal-rename"
                            placeholder="Journal title..."
                            required
                            @keydown.escape="creating = false"
                        />

                        <div class="book-create-swatches" role="group" aria-label="Cover color">
                            <button
                                v-for="color in coverColors"
                                :key="color.value"
                                type="button"
                                class="cover-dot"
                                :class="['cover-dot-' + color.value, { 'is-selected': coverColor === color.value }]"
                                :title="color.label"
                                :aria-label="color.label"
                                @click="coverColor = color.value"
                            ></button>
                        </div>

                        <div class="book-create-textures" role="group" aria-label="Binding texture">
                            <button
                                v-for="tex in coverTextures"
                                :key="tex.value"
                                type="button"
                                class="texture-chip"
                                :class="{ 'is-selected': coverTexture === tex.value }"
                                @click="coverTexture = tex.value"
                            >
                                {{ tex.label }}
                            </button>
                        </div>

                        <div class="book-create-actions">
                            <button type="submit" class="diary-mini-primary" :disabled="submitting || !title.trim()">
                                {{ submitting ? 'Binding…' : 'Create' }}
                            </button>
                            <button type="button" class="diary-mini-ghost" @click="creating = false">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="bookshelf-wood-ledge" aria-hidden="true"></div>
        </div>
    </section>
</template>

<script>
import { COVER_COLORS, COVER_TEXTURES } from '../covers';

export default {
    name: 'BookshelfView',
    props: {
        notebooks: {
            type: Array,
            default: () => [],
        },
        activeNotebookId: {
            type: Number,
            default: null,
        },
        submitting: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['open-journal', 'close-shelf', 'create-journal'],
    data() {
        return {
            creating: false,
            title: '',
            coverColor: 'walnut',
            coverTexture: 'linen',
            coverColors: COVER_COLORS,
            coverTextures: COVER_TEXTURES,
        };
    },
    methods: {
        openCreate() {
            this.creating = true;
            this.$nextTick(() => {
                this.$refs.titleInput?.focus();
            });
        },
        submitCreate() {
            const trimmed = this.title.trim();
            if (!trimmed || this.submitting) return;

            this.$emit('create-journal', {
                title: trimmed,
                cover_color: this.coverColor,
                cover_texture: this.coverTexture,
            });
            this.title = '';
            this.creating = false;
        },
    },
};
</script>
