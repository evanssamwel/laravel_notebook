<template>
    <section class="lock-screen">
        <div class="lock-screen-card">
            <div class="lock-screen-icon"><i class="ti-lock"></i></div>
            <p class="diary-eyebrow">PRIVATE JOURNAL LOCKED</p>
            <h2>{{ journalTitle }}</h2>
            <p class="lock-screen-copy">
                Enter this journal's passcode to read or write its pages.
            </p>

            <form class="lock-screen-form" @submit.prevent="submitUnlock">
                <input
                    ref="passcodeInput"
                    v-model="passcode"
                    type="password"
                    class="lock-passcode-input"
                    placeholder="Enter journal passcode"
                    aria-label="Journal passcode"
                    autocomplete="off"
                    :disabled="unlocking"
                    required
                />
                <button type="submit" class="diary-primary-button" :disabled="unlocking || !passcode">
                    {{ unlocking ? 'Unlocking…' : 'Unlock journal' }}
                </button>
            </form>

            <p v-if="errorMessage" class="diary-error lock-error" role="alert">{{ errorMessage }}</p>
        </div>
    </section>
</template>

<script>
export default {
    name: 'LockScreen',
    props: {
        notebookId: {
            type: Number,
            required: true,
        },
        journalTitle: {
            type: String,
            required: true,
        },
    },
    emits: ['unlocked'],
    data() {
        return {
            passcode: '',
            unlocking: false,
            errorMessage: null,
        };
    },
    mounted() {
        this.$nextTick(() => {
            this.$refs.passcodeInput?.focus();
        });
    },
    methods: {
        submitUnlock() {
            if (!this.passcode || this.unlocking) return;

            this.unlocking = true;
            this.errorMessage = null;

            window.axios
                .post(`/notebook/${this.notebookId}/unlock`, { passcode: this.passcode })
                .then(() => {
                    this.passcode = '';
                    this.$emit('unlocked');
                })
                .catch((error) => {
                    this.errorMessage = error?.response?.data?.message || 'Incorrect passcode. Please try again.';
                })
                .finally(() => {
                    this.unlocking = false;
                });
        },
    },
};
</script>
