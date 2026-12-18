import './bootstrap';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Chart = Chart;
window.renderLucideIcons = () => {
    createIcons({ icons });
};

window.toggleAbsidTheme = () => {
    const html = document.documentElement;
    const next = html.classList.contains('dark') ? 'light' : 'dark';
    html.classList.toggle('dark', next === 'dark');
    localStorage.setItem('absid-theme', next);
};

document.addEventListener('DOMContentLoaded', () => {
    window.renderLucideIcons();
});

document.addEventListener('livewire:navigated', () => {
    window.renderLucideIcons();
});
