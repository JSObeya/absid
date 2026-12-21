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
        formats: ['header','bold','italic','underline','list','blockquote','link','code','code-block'],
        modules: {
            toolbar: [[{header: [2,3,4,false]}],['bold','italic','underline'],
                [{list:'ordered'},{list:'bullet'}],['blockquote','link','code-block','clean']],
            history: { userOnly: true },
        },
    });
    editor.root.setAttribute('aria-label', field.name === 'answer' ? 'FAQ answer' : 'Content');
    editor.root.style.minHeight = '10rem';
    editor.setContents(editor.clipboard.convert({html: field.value}), 'silent');
    field.hidden = true;
    field.required = false;
    editor.on('text-change', () => {
        field.value = editor.getText().trim() ? editor.getSemanticHTML() : '';
    });
    for (const action of ['undo','redo']) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = action === 'undo' ? 'Undo' : 'Redo';
        button.className = 'px-3 py-2 underline';
        button.onclick = () => editor.history[action]();
        wrapper.append(button);
    }
    editor.focus();
}
