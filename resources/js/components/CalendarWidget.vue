<template>
    <div class="mini-calendar">
        <div class="mini-calendar-header">
            <button type="button" class="mini-cal-nav" aria-label="Previous month" @click="prevMonth">‹</button>
            <strong class="mini-cal-title">{{ monthLabel }}</strong>
            <button type="button" class="mini-cal-nav" aria-label="Next month" @click="nextMonth">›</button>
        </div>

        <div class="mini-cal-weekdays" aria-hidden="true">
            <span v-for="day in weekdays" :key="day">{{ day }}</span>
        </div>

        <div class="mini-cal-grid">
            <span v-for="blank in leadingBlanks" :key="'b-' + blank" class="mini-cal-blank"></span>
            <button
                v-for="cell in daysInMonth"
                :key="cell.iso"
                type="button"
                class="mini-cal-day"
                :class="{
                    'has-entry': cell.count > 0,
                    'is-today': cell.iso === todayIso,
                    'is-selected': cell.iso === selectedDate,
                }"
                :title="cell.count > 0 ? `${cell.iso} · ${cell.count} ${cell.count === 1 ? 'entry' : 'entries'}` : `Write an entry for ${cell.iso}`"
                @click="selectDay(cell)"
            >
                <span>{{ cell.day }}</span>
                <span v-if="cell.count > 0" class="mini-cal-dot"></span>
            </button>
        </div>

        <p class="mini-cal-hint">
            Click a highlighted day to read it, or any day to write for that date.
        </p>
    </div>
</template>

<script>
export default {
    name: 'CalendarWidget',
    props: {
        entryDates: {
            type: Object,
            default: () => ({}),
        },
        selectedDate: {
            type: String,
            default: '',
        },
    },
    emits: ['select-date'],
    data() {
        const now = new Date();
        return {
            viewYear: now.getFullYear(),
            viewMonth: now.getMonth(),
            weekdays: ['S', 'M', 'T', 'W', 'T', 'F', 'S'],
        };
    },
    computed: {
        todayIso() {
            const now = new Date();
            const m = String(now.getMonth() + 1).padStart(2, '0');
            const d = String(now.getDate()).padStart(2, '0');
            return `${now.getFullYear()}-${m}-${d}`;
        },
        monthLabel() {
            return new Date(this.viewYear, this.viewMonth, 1).toLocaleDateString('en-US', {
                month: 'long',
                year: 'numeric',
            });
        },
        leadingBlanks() {
            return new Date(this.viewYear, this.viewMonth, 1).getDay();
        },
        daysInMonth() {
            const total = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
            const monthStr = String(this.viewMonth + 1).padStart(2, '0');
            const cells = [];

            for (let day = 1; day <= total; day += 1) {
                const dayStr = String(day).padStart(2, '0');
                const iso = `${this.viewYear}-${monthStr}-${dayStr}`;
                cells.push({
                    day,
                    iso,
                    count: this.entryDates[iso] || 0,
                });
            }

            return cells;
        },
    },
    methods: {
        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear -= 1;
            } else {
                this.viewMonth -= 1;
            }
        },
        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear += 1;
            } else {
                this.viewMonth += 1;
            }
        },
        selectDay(cell) {
            this.$emit('select-date', {
                date: cell.iso,
                hasEntry: cell.count > 0,
            });
        },
    },
};
</script>
