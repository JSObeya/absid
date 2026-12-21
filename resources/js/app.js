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

function attachContentEditors() {
    for (const field of document.querySelectorAll('textarea[data-rich-editor]')) {
        if (field.dataset.ready) continue;
        field.dataset.ready = 'true';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'underline text-sm py-2';
        button.textContent = 'Open formatting tools';
        field.before(button);
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                const { mount } = await import('./editor');
                mount(field);
                button.remove();
            } catch {
                button.textContent = 'Retry formatting tools';
                button.disabled = false;
            }
        });
    }
}
document.addEventListener('DOMContentLoaded', attachContentEditors);
document.addEventListener('livewire:navigated', attachContentEditors);
