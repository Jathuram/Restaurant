import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.Chart = Chart;

window.refreshIcons = () => {
    try {
        createIcons({ icons });
    } catch (e) {
        // ignore missing icons
    }
};

window.formatLkr = (val) => {
    const num = Number(val || 0);
    return 'LKR ' + num.toLocaleString('en-LK', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

window.toast = (message, type = 'success') => {
    window.dispatchEvent(new CustomEvent('r365-toast', { detail: { message, type } }));
};

document.addEventListener('DOMContentLoaded', () => {
    window.refreshIcons();
});

document.addEventListener('alpine:initialized', () => {
    setTimeout(window.refreshIcons, 50);
});

Alpine.start();
