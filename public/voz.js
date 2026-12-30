(() => {
    'use strict';
    const $ = selector => document.querySelector(selector);
    const panel = $('#access-panel');
    const mic = $('#listen');
    const reader = $('#read-aloud');
    const feedback = $('#voice-feedback');
    const admin = $('#assistente');
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const synth = window.speechSynthesis;
    let active = null, timeout, speech = null;
    const tell = message => { feedback.textContent = message; };
    function stopMic(message = '') {
        const previous = active;
        active = null;
        clearTimeout(timeout);
        if (previous) {
            try { previous.abort(); } catch {}
        }
        mic.setAttribute('aria-pressed', 'false');
        mic.querySelector('span').textContent = 'Comando por voz';
        tell(message);
    }
    function silence() {
        if (!speech) return;
        speech = null;
        synth.cancel();
        reader.textContent = 'Ler em voz alta';
        tell('');
    }
    function stop() { stopMic(); silence(); }
    panel.addEventListener('fechar', stop);
    window.addEventListener('pagehide', stop);
    document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });

    // Somente textos públicos e títulos. Nunca ler formulários, contatos ou prévias do assistente.
    function read(rulesOnly = false) {
        if (reader.disabled) return tell('Leitura indisponível neste navegador.');
        stop();
        const selector = rulesOnly ? '#regulamento details :is(summary,p,li)' :
            'main h1,main h2,.intro p,.stats div,#regulamento details :is(summary,p,li),#participantes h3,#participantes li,.standings caption,#classificacao,.podio li';
        const queue = Array.from(document.querySelectorAll(selector), el =>
            el.textContent.trim().replace(/\s+/g, ' ')).filter(Boolean)
            .flatMap(line => line.match(/.{1,145}(?:\s|$)|.{1,145}/gu) || []);
        if (!queue.length) return tell('Nenhum texto público disponível nesta tela.');
        reader.textContent = 'Parar leitura';
        tell('Lendo em voz alta…');
        function next() {
            if (!queue.length) { silence(); return; }
            const part = new SpeechSynthesisUtterance(queue.shift());
            speech = part;
            part.lang = 'pt-BR';
            part.onend = () => { if (speech === part) next(); };
            part.onerror = () => {
                if (speech !== part) return;
                silence();
                tell('Não foi possível ler. Confira as vozes do dispositivo.');
            };
            try { synth.speak(part); } catch { part.onerror(); }
        }
        next();
    }
    reader.disabled = !synth || !window.SpeechSynthesisUtterance;
    if (reader.disabled) reader.textContent = 'Leitura indisponível';
    reader.onclick = () => speech ? silence() : read();

    function go(el) {
        if (!el) return tell('Esta seção ainda não está disponível nesta tela.');
        for (let parent = el; parent; parent = parent.parentElement) {
            if (parent.tagName === 'DETAILS') parent.open = true;
        }
        $('.access-toggle').click();
        if (el.tabIndex < 0) el.tabIndex = -1;
        el.focus({preventScroll:true});
        el.scrollIntoView({block:'center'});
    }
    function prepare(command) {
        const input = $('#assistente input[name=pedido]');
        if (!input) return tell('Conclua ou descarte a prévia atual no assistente.');
        if (input.value.trim() && !confirm('Substituir o comando que está digitado?')) return;
        input.form.elements.modo.value = 'local';
        input.value = command;
        go(input);
        const note = $('#voice-review');
        if (note) note.hidden = false;
    }
    const words = {zero:0,um:1,uma:1,dois:2,duas:2,tres:3,quatro:4,cinco:5,seis:6,sete:7,oito:8,nove:9,
        dez:10,onze:11,doze:12,treze:13,catorze:14,quatorze:14,quinze:15,dezesseis:16,dezessete:17,
        dezoito:18,dezenove:19,vinte:20,trinta:30,quarenta:40,cinquenta:50,sessenta:60,setenta:70,oitenta:80,noventa:90};
    function command(raw) {
        const text = raw.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[\u0300-\u036f]/g,'')
            .replace(/[,.!?;:]/g,' ').replace(/\s+/g,' ').trim()
            .replace(/\b[a-z]+\b/g, w => Object.prototype.hasOwnProperty.call(words,w) ? words[w] : w)
            .replace(/\b([2-9])0 e ([1-9])\b/g,'$1$2');
        if (/^aumentar (a )?(letra|fonte)$/.test(text)) return $('[data-font=up]').click();
        if (/^diminuir (a )?(letra|fonte)$/.test(text)) return $('[data-font=down]').click();
        if (/^restaurar (tamanho|letra|fonte)$/.test(text)) return $('[data-font=reset]').click();
        if (/^(ativar|desativar) (o )?alto contraste$/.test(text)) {
            if (text.startsWith('ativar') !== document.documentElement.classList.contains('high-contrast')) $('.contrast-switch').click();
            return tell('Alto contraste ' + (text.startsWith('ativar') ? 'ativado.' : 'desativado.'));
        }
        if (/^ler (o )?regulamento$/.test(text)) return read(true);
        if (/^ler (a )?(pagina|tela)$/.test(text)) return read();
        if (/^voltar (ao|para o) (inicio|topo)$/.test(text)) return go($('header') || $('main'));
        if (/^mostrar (os )?inscritos$/.test(text)) return go($('#participantes') || $('#lista-inscritos'));
        if (/^mostrar (a )?classificacao$/.test(text)) return go($('.podio') || $('#classificacao'));
        if (/^(mostrar (os )?proximos jogos|proximos jogos)$/.test(text)) {
            const pending = [...document.querySelectorAll('[data-proximo]')].sort((a,b) => a.dataset.proximo-b.dataset.proximo);
            if (!pending.length) return tell('Nenhum jogo pendente publicado nesta tela.');
            return go(pending[0].closest('article'));
        }
        if (!admin) return tell('Comando indisponível. Confira a lista nesta tela.');
        if (/^mostrar (as )?inscricoes pendentes$/.test(text)) return go($('#lista-pendente'));
        const clock = text.match(/^(iniciar|retomar|pausar) (?:o )?cronometro (?:do )?campo (\d{1,2})$/);
        if (clock) {
            const field = Number(clock[2]);
            const box = $('[data-timer$="-'+field+'"]');
            const button = box?.querySelector('.toggle');
            if (!button || button.disabled || button.textContent.toLowerCase() !== clock[1])
                return tell('Confira o campo e o estado do cronômetro.');
            if (confirm(button.textContent+' o cronômetro do campo '+field+' em '+box.querySelector('output').value+'?')) {
                button.click();
                go(box);
            }
            return;
        }
        if (/^(mostrar (os )?)?(jogadores )?classificados$/.test(text)) return prepare('classificados');
        if (/^(cadastrar|cadastre) (o )?jogador$/.test(text)) return prepare('cadastrar jogador');
        if (/^cadastrar (?:jogador )?[a-z ]{1,80}$/.test(text)) return prepare('cadastrar '+raw.trim().replace(/^cadastrar (?:jogador )?/i,'').replace(/[.!?]$/,''));
        const score = text.match(/^(?:registrar (?:o )?)?resultado (?:do )?jogo (\d+) (\d{1,3}) *(?:a|x|×|por|contra|-) *(\d{1,3})$/);
        if (score) return prepare('resultado jogo '+score[1]+' '+score[2]+' x '+score[3]);
        if (/^(organizar \d{1,2} campos?|jogos pendentes|proxima rodada|resultados de hoje|classificacao grupo 0?[1-4])$/.test(text)) return prepare(text);
        tell('Não reconheci o comando. Consulte os exemplos.');
    }

    if (!Recognition) {
        mic.disabled = true;
        mic.querySelector('span').textContent = 'Voz indisponível';
        $('#voice-privacy').textContent = 'Este navegador não oferece reconhecimento de voz. Use os controles manuais.';
        return;
    }
    mic.addEventListener('click', () => {
        if (active) return stopMic('Microfone desligado.');
        silence();
        try {
            const session = new Recognition();
            active = session;
            session.lang = 'pt-BR';
            session.continuous = false;
            session.interimResults = false;
            session.onstart = () => { if (active === session) tell('Ouvindo… diga um comando.'); };
            session.onresult = event => {
                if (active !== session) return;
                const value = event.results[0]?.[0]?.transcript?.trim();
                stopMic();
                if (value) command(value);
                else tell('Não ouvi o comando. Tente novamente.');
            };
            session.onerror = event => {
                if (active !== session) return;
                const errors = {'not-allowed':'Permita o uso do microfone no navegador.', 'no-speech':'Nenhuma fala detectada.',
                    'audio-capture':'Microfone indisponível.',network:'Confira a conexão com o serviço de voz.'};
                stopMic(errors[event.error] || 'O serviço de voz não está disponível.');
            };
            session.onend = () => { if (active === session) stopMic('Microfone desligado.'); };
            mic.setAttribute('aria-pressed','true');
            mic.querySelector('span').textContent = 'Parar microfone';
            tell('Aguardando o microfone…');
            timeout = setTimeout(() => stopMic('Tempo de escuta encerrado.'), 20000);
            session.start();
        } catch { stopMic('Não foi possível iniciar o microfone.'); }
    });
})();