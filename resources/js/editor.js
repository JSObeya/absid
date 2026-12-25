import Quill from 'quill';
import 'quill/dist/quill.snow.css';

export function mount(field) {
    const wrapper = document.createElement('div');
    wrapper.className = 'bg-white text-slate-900 rounded-lg';
    const surface = document.createElement('div');
    wrapper.append(surface);
    field.before(wrapper);
    const editor = new Quill(surface, {
        theme: 'snow',
        formats: ['image','table','header','bold','italic','underline','list','blockquote','link','code','code-block'],
        modules: {
            table: true,
            toolbar: [[{header: [2,3,4,false]}],['bold','italic','underline'],
                [{list:'ordered'},{list:'bullet'}],['blockquote','link','code-block','clean']],
            history: { userOnly: true },
        },
    });
    editor.root.setAttribute('aria-label', field.name === 'answer' ? 'FAQ answer' : 'Content');
    editor.root.style.minHeight = '10rem';
    editor.clipboard.addMatcher('IMG', (node, delta) => {
        if (!/^\/media\/files\/[1-9]\d*$/.test(node.getAttribute('src') || '') || !node.alt.trim()) {
            return new (Quill.import('delta'))();
        }
        return delta;
    });
    editor.setContents(editor.clipboard.convert({html: field.value}), 'silent');
    field.hidden = true;
    field.required = false;
    editor.on('text-change', () => {
        field.value = editor.getText().trim() || editor.root.querySelector('img,table') ? editor.getSemanticHTML() : '';
    });
    for (const action of ['undo','redo']) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = action === 'undo' ? 'Undo' : 'Redo';
        button.className = 'px-3 py-2 underline';
        button.onclick = () => editor.history[action]();
        wrapper.append(button);
    }
    function control(label, callback) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'px-3 py-2 underline';
        button.textContent = label;
        button.onclick = () => {
            editor.focus();
            callback();
        };
        wrapper.append(button);
    }
    const table = editor.getModule('table');
    control('Insert 2 × 2 table', () => table.insertTable(2, 2));
    control('Add row', () => table.insertRowBelow());
    control('Add column', () => table.insertColumnRight());
    control('Remove row', () => table.deleteRow());
    control('Remove column', () => table.deleteColumn());
    control('Remove table', () => table.deleteTable());
    const library = document.querySelector('#available-images');
    if (library?.content.querySelector('option')) {
        const select = document.createElement('select');
        select.setAttribute('aria-label', 'Published library image');
        select.className = 'max-w-full';
        select.append(library.content.cloneNode(true));
        wrapper.append(select);
        control('Insert image', () => {
            const alt = window.prompt('Describe the image for screen readers')?.trim();
            if (!alt) return;
            const caption = window.prompt('Caption (optional)')?.trim();
            const index = editor.getSelection(true).index;
            editor.insertEmbed(index, 'image', select.value, 'user');
            editor.formatText(index, 1, {alt}, 'user');
            if (caption) editor.insertText(index+1, '\n'+caption+'\n', {italic:true}, 'user');
        });
    }
    editor.focus();
}
