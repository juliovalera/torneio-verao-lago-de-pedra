(() => {
    'use strict';
    document.addEventListener('submit', event => {
        const form = event.target;
        if (form.querySelector('input[name="acao"][value="inscrever"]')) {
            const button = form.querySelector('button');
            if (button.disabled) event.preventDefault();
            button.disabled = true;
            button.dataset.enviando = '1';
        }
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button[data-enviando]').forEach(button => { button.disabled = false; });
    });
    document.addEventListener('DOMContentLoaded', () => {
        const method = document.querySelector('[name="aviso_transporte"]');
        const smtp = document.getElementById('opcoes-smtp');
        if (!method || !smtp) return;
        function updateMail() {
            smtp.hidden = smtp.disabled = method.value !== 'smtp';
        }
        method.addEventListener('change', updateMail);
        window.addEventListener('pageshow', updateMail);
        updateMail();
    });
    const root = document.documentElement;
    const key = 'lagodepedra.letra';
    const contrastKey = 'lagodepedra.contraste';
    const sizes = [100, 125, 150, 175, 200];
    let index = 0;
    try {
        root.classList.toggle('high-contrast', localStorage.getItem(contrastKey) === '1');
        index = Math.max(0, sizes.indexOf(Number(localStorage.getItem(key))));
    } catch { /* A preferência continua disponível nesta página. */ }
    root.dataset.fontSize = sizes[index];

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.inbox a[href^="#"]').forEach(link => link.addEventListener('click', () => {
            const target = document.getElementById(link.hash.slice(1));
            const section = target?.closest('details');
            if (section) section.open = true;
        }));
        const wait = document.getElementById('espera');
        if (wait) {
            const login = document.querySelector('input[name=login]');
            const submit = document.getElementById('entrar');
            const until = Date.now()+Number(wait.dataset.segundos)*1000;
            function tick() {
                const seconds = Math.max(0, Math.ceil((until-Date.now())/1000));
                submit.disabled = seconds>0 && login.value.trim().toLowerCase()===login.defaultValue.trim().toLowerCase();
                wait.textContent = seconds ? ' Tente novamente em '+String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0')+'.' : ' Você já pode tentar novamente.';
                if (!seconds) {
                    clearInterval(timer);
                    wait.parentElement.textContent = 'Você já pode tentar novamente.';
                }
            }
            const timer=setInterval(tick,1000);
            login.addEventListener('input',tick);
            tick();
        }
        document.querySelectorAll('input[type=password]').forEach(input => {
            const button=document.createElement('button');
            button.type='button';
            button.className='reveal';
            button.textContent='Mostrar senha';
            button.setAttribute('aria-pressed','false');
            button.onclick=()=>{
                const show=input.type==='password';
                input.type=show?'text':'password';
                button.textContent=show?'Ocultar senha':'Mostrar senha';
                button.setAttribute('aria-pressed',String(show));
            };
            input.closest('label').after(button);
        });
        const next=document.querySelector('input[name=nova]');
        if (next) {
            const box=next.form.querySelector('.strength');
            const repeat=next.form.elements.confirmacao;
            function measure() {
                const value=next.value;
                const bytes=new TextEncoder().encode(value).length;
                const score=value.length<12 || bytes>72 ? 0 : new Set(value).size<6 ? 1 : 1+Number(value.length>=16)+Number(value.length>=20)+Number(new Set(value).size>=10);
                box.hidden=!value;
                box.querySelector('meter').value=score;
                box.querySelector('span').textContent=bytes>72?'Excede 72 bytes':['Muito curta','Fraca','Razoável','Boa','Forte'][score];
                next.setCustomValidity(bytes>72?'Use até 72 bytes.':'');
                repeat.setCustomValidity(repeat.value!==value?'As senhas não coincidem.':'');
            }
            next.addEventListener('input',measure);
            repeat.addEventListener('input',measure);
        }
        const form = document.getElementById('confirmar-restauro');
        if (form) {
            const button = form.querySelector('#restaurar');
            const phrase = form.elements.frase;
            const update = () => {
                button.disabled = phrase.value !== phrase.pattern || !form.elements.senha_backup.value;
            };
            form.addEventListener('input', update);
            form.addEventListener('change', update);
            window.addEventListener('pageshow', update);
            update();
        }
        const group = document.querySelector('.letters');
        if (!group) return;
        const toggle = group.querySelector('.access-toggle');
        const panel = group.querySelector('#access-panel');
        const contrast = group.querySelector('.contrast-switch');
        const syncContrast = () => contrast.setAttribute('aria-pressed', String(root.classList.contains('high-contrast')));
        syncContrast();
        contrast.addEventListener('click', () => {
            const active = root.classList.toggle('high-contrast');
            syncContrast();
            try { localStorage.setItem(contrastKey, active ? '1' : '0'); } catch {}
        });
        function show(open) {
            if (!open && !panel.hidden) panel.dispatchEvent(new Event('fechar'));
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
        }
        toggle.addEventListener('click', () => show(panel.hidden));
        document.addEventListener('click', event => {
            if (!group.contains(event.target)) show(false);
        });
        document.addEventListener('focusin', event => {
            if (!group.contains(event.target)) show(false);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.hidden) {
                show(false);
                toggle.focus();
            }
        });
        const down = group.querySelector('[data-font="down"]');
        const up = group.querySelector('[data-font="up"]');
        const reset = group.querySelector('[data-font="reset"]');
        const status = group.querySelector('.font-message');
        function render() {
            const percent = sizes[index] + '%';
            root.dataset.fontSize = sizes[index];
            down.setAttribute('aria-disabled', String(index === 0));
            up.setAttribute('aria-disabled', String(index === sizes.length - 1));
            reset.textContent = percent;
            reset.setAttribute('aria-label', percent + ' · Restaurar tamanho padrão');
            status.textContent = 'Tamanho da letra em ' + percent;
        }
        group.querySelector('.font-steps').addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button || button.getAttribute('aria-disabled') === 'true') return;
            index = button === reset ? 0 : index + (button === up ? 1 : -1);
            render();
            try { localStorage.setItem(key, String(sizes[index])); } catch {}
        });
        render();
        group.hidden = false;
    });
})();