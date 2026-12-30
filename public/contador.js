(() => {
    'use strict';
    const source = document.currentScript.dataset;
    const boxes = [...document.querySelectorAll('[data-contador]')];
    const form = document.getElementById('pedido-aberto');
    const deadline = Number(document.getElementById('inscricoes').dataset.prazo);
    const calendar = document.querySelector('.calendario');
    let origin = Number(source.agora) - performance.now();
    function render() {
        const now = Math.floor((origin + performance.now()) / 1000);
        if (form && now >= deadline) {
            form.hidden = true;
            document.getElementById('pedido-fechado').hidden = false;
        }
        if (calendar && now >= Number(calendar.dataset.inicio)) calendar.hidden = true;
        for (const box of boxes) {
            const d = box.dataset;
            const remaining = Math.max(0, Number(d.alvo) - now);
            if (!remaining) {
                if (!box.querySelector('.digitos').hidden) {
                    box.querySelector('.digitos').hidden = true;
                    box.querySelector('.chamada').textContent = d.fim;
                }
                continue;
            }
            if (d.contador === 'prazo') {
                d.nivel = remaining <= 86400 ? 'vermelho' : remaining <= 604800 ? 'amarelo' : 'verde';
            } else if (now >= Number(d.dia)) {
                const label = box.querySelector('.chamada');
                if (label.textContent !== d.hoje) label.textContent = d.hoje;
            }
            const parts = [remaining / 86400, remaining / 3600 % 24, remaining / 60 % 60, remaining % 60];
            box.querySelectorAll('.digitos b').forEach((node, i) => {
                const next = String(Math.floor(parts[i])).padStart(2, '0');
                if (node.textContent !== next) node.textContent = next;
            });
        }
    }
    async function sync() {
        if (document.hidden) return;
        const start = performance.now();
        try {
            const response = await fetch(source.hora, {cache:'no-store'});
            const stamp = await response.text();
            if (response.ok && /^\d{13}$/.test(stamp)) {
                origin = Number(stamp) - (start + performance.now()) / 2;
                render();
            }
        } catch { /* A hora inicial veio no HTML. */ }
    }
    render();
    setInterval(render, 1000);
    window.addEventListener('pageshow', sync);
    document.addEventListener('visibilitychange', sync);
})();