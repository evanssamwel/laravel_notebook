<template>
    <section v-if="memos.length || !readMode" class="voice-memo-section" :class="{ 'is-read-mode': readMode }">
        <div class="polaroid-header">
            <p class="diary-eyebrow">
                <i class="ti-microphone" aria-hidden="true"></i>
                VOICE MEMOS
                <span v-if="memos.length">({{ memos.length }})</span>
            </p>

            <div v-if="!readMode" class="voice-controls">
                <template v-if="!recording">
                    <button
                        v-if="canRecord"
                        type="button"
                        class="polaroid-add-btn voice-record-btn"
                        :disabled="uploading"
                        @click="startRecording"
                    >
                        <i class="ti-microphone"></i>
                        {{ uploading ? 'Saving memo…' : 'Record voice memo' }}
                    </button>
                    <button
                        type="button"
                        class="polaroid-add-btn"
                        :disabled="uploading"
                        title="Upload an existing audio file"
                        @click="triggerFileUpload"
                    >
                        <i class="ti-clip"></i> Audio file
                    </button>
                    <input
                        ref="audioInput"
                        type="file"
                        accept="audio/webm,audio/ogg,audio/mpeg,audio/wav,audio/mp4,audio/aac,.webm,.ogg,.mp3,.wav,.m4a"
                        class="sr-only"
                        @change="onFileSelected"
                    />
                </template>
                <div v-else class="voice-recording-pill" role="status" aria-live="polite">
                    <span class="voice-pulse-dot" aria-hidden="true"></span>
                    <span class="voice-timer">{{ formattedElapsed }}</span>
                    <button type="button" class="voice-stop-btn" @click="stopAndSave">Stop &amp; save</button>
                    <button type="button" class="voice-cancel-btn" @click="cancelRecording">Cancel</button>
                </div>
            </div>
        </div>

        <p v-if="errorMessage" class="diary-error" role="alert">{{ errorMessage }}</p>

        <div v-if="memos.length" class="voice-memo-list">
            <div v-for="memo in memos" :key="memo.id" class="voice-memo-card">
                <div class="voice-memo-top">
                    <span class="voice-memo-icon" aria-hidden="true"><i class="ti-volume"></i></span>
                    <input
                        v-if="!readMode"
                        type="text"
                        class="voice-memo-title-input"
                        maxlength="120"
                        :value="memo.title"
                        aria-label="Voice memo title"
                        @change="renameMemo(memo, $event.target.value)"
                    />
                    <strong v-else class="voice-memo-title-text">{{ memo.title }}</strong>

                    <span v-if="memo.duration !== null && memo.duration !== undefined" class="voice-memo-meta">
                        {{ formatSeconds(memo.duration) }}
                    </span>
                    <span v-if="memo.created_at" class="voice-memo-meta">{{ memo.created_at }}</span>

                    <button
                        v-if="!readMode"
                        type="button"
                        class="voice-memo-delete"
                        aria-label="Delete voice memo"
                        title="Delete voice memo"
                        @click="deleteMemo(memo)"
                    >
                        <i class="ti-trash"></i>
                    </button>
                </div>
                <audio controls preload="metadata" class="voice-audio-player" :src="memo.url"></audio>
            </div>
        </div>

        <p v-else-if="!readMode && !recording" class="polaroid-empty-hint">
            Record a quick spoken reflection when your thoughts move faster than your fingers.
        </p>
    </section>
</template>

<script>
export default {
    name: 'VoiceMemoRecorder',
    props: {
        noteId: {
            type: Number,
            required: true,
        },
        memos: {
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
            recording: false,
            uploading: false,
            elapsedSeconds: 0,
            timerInterval: null,
            mediaRecorder: null,
            mediaStream: null,
            chunks: [],
            discardOnStop: false,
            errorMessage: null,
        };
    },
    computed: {
        canRecord() {
            return typeof navigator !== 'undefined' && Boolean(navigator.mediaDevices?.getUserMedia) && typeof MediaRecorder !== 'undefined';
        },
        formattedElapsed() {
            return this.formatSeconds(this.elapsedSeconds);
        },
    },
    beforeUnmount() {
        this.cleanupRecorder();
    },
    methods: {
        formatSeconds(total) {
            const secs = Math.max(0, Math.round(Number(total) || 0));
            const m = String(Math.floor(secs / 60)).padStart(2, '0');
            const s = String(secs % 60).padStart(2, '0');
            return `${m}:${s}`;
        },
        async startRecording() {
            if (this.recording || this.uploading) return;
            this.errorMessage = null;

            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.mediaStream = stream;

                const preferredTypes = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
                const mimeType = preferredTypes.find((type) => MediaRecorder.isTypeSupported(type)) || '';

                this.chunks = [];
                this.discardOnStop = false;
                this.elapsedSeconds = 0;

                const recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
                this.mediaRecorder = recorder;

                recorder.ondataavailable = (event) => {
                    if (event.data && event.data.size > 0) {
                        this.chunks.push(event.data);
                    }
                };

                recorder.onstop = () => {
                    const duration = this.elapsedSeconds;
                    const shouldDiscard = this.discardOnStop;
                    const finalMime = recorder.mimeType || 'audio/webm';
                    const blob = new Blob(this.chunks, { type: finalMime });
                    this.cleanupRecorder();

                    if (!shouldDiscard && blob.size > 0) {
                        const ext = finalMime.includes('mp4') ? 'm4a' : (finalMime.includes('ogg') ? 'ogg' : 'webm');
                        const file = new File([blob], `voice-memo.${ext}`, { type: finalMime });
                        this.uploadAudioFile(file, duration);
                    }
                };

                recorder.start();
                this.recording = true;
                this.timerInterval = setInterval(() => {
                    this.elapsedSeconds += 1;
                }, 1000);
            } catch (error) {
                console.error(error);
                this.errorMessage = 'Microphone access was denied or unavailable. You can also attach an audio file instead.';
                this.cleanupRecorder();
            }
        },
        stopAndSave() {
            if (!this.mediaRecorder || this.mediaRecorder.state === 'inactive') return;
            this.discardOnStop = false;
            this.mediaRecorder.stop();
        },
        cancelRecording() {
            if (!this.mediaRecorder || this.mediaRecorder.state === 'inactive') {
                this.cleanupRecorder();
                return;
            }
            this.discardOnStop = true;
            this.mediaRecorder.stop();
        },
        cleanupRecorder() {
            clearInterval(this.timerInterval);
            this.timerInterval = null;
            this.recording = false;
            if (this.mediaStream) {
                this.mediaStream.getTracks().forEach((track) => track.stop());
                this.mediaStream = null;
            }
            this.mediaRecorder = null;
            this.chunks = [];
        },
        triggerFileUpload() {
            this.$refs.audioInput?.click();
        },
        onFileSelected(event) {
            const file = event.target?.files?.[0];
            event.target.value = '';
            if (file) {
                this.uploadAudioFile(file, null);
            }
        },
        uploadAudioFile(file, duration) {
            this.uploading = true;
            this.errorMessage = null;

            const formData = new FormData();
            formData.append('audio', file);
            if (duration !== null) {
                formData.append('duration', String(duration));
            }

            window.axios
                .post(`/note/${this.noteId}/voice-memos`, formData, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                })
                .then((response) => {
                    this.$emit('updated', response.data.voice_memos || []);
                })
                .catch((error) => {
                    const msg = error?.response?.data?.errors?.audio?.[0] || error?.response?.data?.message;
                    this.errorMessage = msg || "That voice memo couldn't be saved. Please use WebM, OGG, MP3, WAV, or M4A under 15MB.";
                    console.error(error);
                })
                .finally(() => {
                    this.uploading = false;
                });
        },
        renameMemo(memo, title) {
            const trimmed = title.trim();
            if (!trimmed || trimmed === memo.title) return;
            window.axios
                .patch(`/note/${this.noteId}/voice-memos/${memo.id}`, { title: trimmed })
                .then((response) => {
                    this.$emit('updated', response.data.voice_memos || []);
                })
                .catch((error) => {
                    this.errorMessage = "Couldn't rename voice memo.";
                    console.error(error);
                });
        },
        deleteMemo(memo) {
            if (!window.confirm(`Delete voice memo "${memo.title}"?`)) return;
            window.axios
                .delete(`/note/${this.noteId}/voice-memos/${memo.id}`)
                .then((response) => {
                    this.$emit('updated', response.data.voice_memos || []);
                })
                .catch((error) => {
                    this.errorMessage = "Couldn't delete voice memo.";
                    console.error(error);
                });
        },
    },
};
</script>
