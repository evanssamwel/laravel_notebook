import './bootstrap';
import { createApp } from 'vue';
import Notebooks from './components/Notebooks.vue';

const mountEl = document.getElementById('notebook-app');
if (mountEl) {
    createApp(Notebooks, {
        todayLabel: mountEl.dataset.todayLabel || '',
        todayIso: mountEl.dataset.todayIso || '',
    }).mount(mountEl);
}
