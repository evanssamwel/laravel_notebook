<template>
    <section v-if="photos.length || !readMode" class="polaroid-section" :class="{ 'is-read-mode': readMode }">
        <div class="polaroid-header">
            <p class="diary-eyebrow">
                <i class="ti-pin-alt" aria-hidden="true"></i>
                PINNED MEMORIES
                <span v-if="photos.length">({{ photos.length }})</span>
            </p>
            <div v-if="!readMode" class="polaroid-upload-wrap">
                <button
                    type="button"
                    class="polaroid-add-btn"
                    :disabled="uploading"
                    @click="triggerUpload"
                >
                    <i class="ti-camera"></i>
                    {{ uploading ? 'Pinning photo…' : 'Pin a photo' }}
                </button>
                <input
                    ref="fileInput"
                    type="file"
                    accept="image/jpeg,image/png,image/gif,image/webp"
                    class="sr-only"
                    @change="onFileSelected"
                />
            </div>
        </div>

        <p v-if="errorMessage" class="diary-error polaroid-error" role="alert">{{ errorMessage }}</p>

        <div v-if="photos.length" class="polaroid-board">
            <figure
                v-for="photo in photos"
                :key="photo.id"
                class="polaroid-card"
                :style="{ '--polaroid-tilt': (photo.rotation || 0) + 'deg' }"
            >
                <span class="polaroid-tape" aria-hidden="true"></span>
                <button
                    v-if="!readMode"
                    type="button"
                    class="polaroid-unpin"
                    title="Unpin photo"
                    aria-label="Unpin photo"
                    @click="removePhoto(photo)"
                >
                    ×
                </button>

                <button
                    type="button"
                    class="polaroid-frame-button"
                    :aria-label="photo.caption ? 'View photo: ' + photo.caption : 'View pinned photo'"
                    @click="lightboxPhoto = photo"
                >
                    <img :src="photo.url" :alt="photo.caption || 'Pinned diary photo'" loading="lazy" />
                </button>

                <figcaption class="polaroid-caption-wrap">
                    <input
                        v-if="!readMode"
                        type="text"
                        class="polaroid-caption-input"
                        maxlength="140"
                        :value="photo.caption || ''"
                        placeholder="Write a little caption..."
                        aria-label="Photo caption"
                        @change="updateCaption(photo, $event.target.value)"
                    />
                    <span v-else-if="photo.caption" class="polaroid-caption-text">{{ photo.caption }}</span>
                    <span v-else class="polaroid-caption-text is-empty">Pinned moment</span>
                </figcaption>
            </figure>
        </div>

        <p v-else-if="!readMode" class="polaroid-empty-hint">
            Pin real photos from your day here—like taping polaroids onto your diary page.
        </p>

        <div
            v-if="lightboxPhoto"
            class="diary-modal-backdrop polaroid-lightbox-backdrop"
            role="dialog"
            aria-modal="true"
            aria-label="Photo preview"
            @click.self="lightboxPhoto = null"
        >
            <div class="polaroid-lightbox">
                <button
                    type="button"
                    class="polaroid-lightbox-close"
                    aria-label="Close photo preview"
                    @click="lightboxPhoto = null"
                >
                    ×
                </button>
                <img :src="lightboxPhoto.url" :alt="lightboxPhoto.caption || 'Pinned diary photo'" />
                <p v-if="lightboxPhoto.caption" class="polaroid-lightbox-caption">{{ lightboxPhoto.caption }}</p>
            </div>
        </div>
    </section>
</template>

<script>
export default {
    name: 'PolaroidBoard',
    props: {
        noteId: {
            type: Number,
            required: true,
        },
        photos: {
            type: Array,
            default: () => [],
        },
        readMode: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['updated'],
    data() {
        return {
            uploading: false,
            errorMessage: null,
            lightboxPhoto: null,
        };
    },
    mounted() {
        window.addEventListener('keydown', this.handleEsc);
    },
    beforeUnmount() {
        window.removeEventListener('keydown', this.handleEsc);
    },
    methods: {
        handleEsc(event) {
            if (event.key === 'Escape' && this.lightboxPhoto) {
                this.lightboxPhoto = null;
            }
        },
        triggerUpload() {
            this.$refs.fileInput?.click();
        },
        onFileSelected(event) {
            const file = event.target?.files?.[0];
            event.target.value = '';
            if (!file || this.uploading) return;

            this.uploading = true;
            this.errorMessage = null;

            const formData = new FormData();
            formData.append('photo', file);

            window.axios
                .post(`/note/${this.noteId}/photos`, formData, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                })
                .then((response) => {
                    this.$emit('updated', response.data.photos || []);
                })
                .catch((error) => {
                    const msg = error?.response?.data?.errors?.photo?.[0] || error?.response?.data?.message;
                    this.errorMessage = msg || "That photo couldn't be pinned. Please use a JPEG, PNG, GIF, or WebP under 5MB.";
                    console.error(error);
                })
                .finally(() => {
                    this.uploading = false;
                });
        },
        updateCaption(photo, caption) {
            this.errorMessage = null;
            window.axios
                .patch(`/note/${this.noteId}/photos/${photo.id}`, { caption })
                .then((response) => {
                    this.$emit('updated', response.data.photos || []);
                })
                .catch((error) => {
                    this.errorMessage = "That caption couldn't be saved.";
                    console.error(error);
                });
        },
        removePhoto(photo) {
            if (!window.confirm('Unpin this photo from this entry?')) return;

            this.errorMessage = null;
            window.axios
                .delete(`/note/${this.noteId}/photos/${photo.id}`)
                .then((response) => {
                    this.$emit('updated', response.data.photos || []);
                })
                .catch((error) => {
                    this.errorMessage = "That photo couldn't be unpinned.";
                    console.error(error);
                });
        },
    },
};
</script>
