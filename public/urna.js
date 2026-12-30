(() => {
    'use strict';
    const el = id => document.getElementById(id);
    const body = document.body;
    const bus = 'BroadcastChannel' in window ? new BroadcastChannel('lago-urna-' + body.dataset.evento) : null;
    if (body.classList.contains('operador')) {
        bus?.postMessage('atualizar');
        const form = el('comando-urna');
        if (!form) return;
        const selects = [...form.querySelectorAll('select')];
        function totals() {
            const counts = [1,2,3,4,5].map(p => 'Pote '+p+' · '+selects.filter(s=>Number(s.value)===p).length+'/4');
            el('totais').textContent = counts.join('   |   ');
        }
        if (selects.length) {
            totals();
            form.addEventListener('change', totals);
            let changed = false;
            form.addEventListener('change', e => { if (e.target.matches('select')) changed = true; });
            form.addEventListener('submit', e => {
                if (changed && !['preparar','classico'].includes(e.submitter?.value)) {
                    e.preventDefault();
                    alert('Salve as alterações dos potes antes de prosseguir.');
                }
            });
        }
        form.querySelector('[name="confirmacao"]')?.addEventListener('keydown',e=>{
            if (e.key==='Enter') e.preventDefault();
        });
        const next = form.querySelector('[value="retirar"]');
        if (next && form.querySelector('.comando strong')) {
            next.disabled = true;
            setTimeout(()=>{next.disabled=false;},3300);
        }
        el('imagem-grupos')?.addEventListener('click', () => {
            const canvas=document.createElement('canvas');
            canvas.width=1600; canvas.height=1120;
            const ctx=canvas.getContext('2d');
            function text(value,x,y,size,color,width) {
                ctx.font='bold '+size+'px Arial';
                ctx.fillStyle=color;
                ctx.fillText(value,x,y,width);
            }
            ctx.fillStyle='#061a36';ctx.fillRect(0,0,1600,1120);
            text(document.querySelector('h1').textContent,60,92,58,'white',1100);
            text(el('modo-urna').textContent.toUpperCase(),1220,90,42,'#ffcf43',320);
            document.querySelectorAll('.quadros section').forEach((group,i)=>{
                const x=60+i%2*760,y=148+Math.floor(i/2)*475;
                ctx.fillStyle='#103451';ctx.fillRect(x,y,720,440);
                text(group.querySelector('h2').textContent,x+34,y+68,46,'#ffcf43',650);
                group.querySelectorAll('p').forEach((p,k)=>text(p.textContent,x+34,y+140+k*64,42,'white',645));
            });
            const link=document.createElement('a');
            link.href=canvas.toDataURL();link.download='grupos-'+el('modo-urna').textContent+'.png';link.click();
        });
        return;
    }

    let audio, sound=false, voice=false;
    function toggle(id,enabled,label) {
        el(id).setAttribute('aria-pressed',String(enabled));
        el(id).textContent=label+(enabled?' ligado':' desligado');
    }
    el('som').onclick=()=>{
        if (!window.AudioContext) return;
        audio ||= new AudioContext();
        audio.resume();
        sound=!sound;
        toggle('som',sound,'Som');
    };
    el('voz').disabled=!('speechSynthesis' in window);
    el('voz').onclick=()=>{
        voice=!voice;
        el('voz').setAttribute('aria-pressed',String(voice));
        el('voz').textContent=voice?'Voz ligada':'Voz desligada';
        speechSynthesis.cancel();
        if (voice) speak('Locução ativada');
    };
    function speak(text) {
        if (!voice) return;
        const msg=new SpeechSynthesisUtterance(text);
        msg.lang='pt-BR';
        speechSynthesis.speak(msg);
    }
    function ping() {
        if (!sound) return;
        const osc=audio.createOscillator(), gain=audio.createGain();
        osc.frequency.value=780;
        gain.gain.setValueAtTime(.12,audio.currentTime);
        gain.gain.exponentialRampToValueAtTime(.001,audio.currentTime+.42);
        osc.connect(gain).connect(audio.destination);
        osc.start();osc.stop(audio.currentTime+.43);
    }
    el('ampliar').onclick=async()=>{
        try { await document.documentElement.requestFullscreen(); }
        catch { el('ampliar').textContent='Use F11'; }
    };
    const modes={preparo:'Preparação',ensaio:'ENSAIO',oficial:'Oficial',publicado:'Publicado'};
    const board=el('placar');
    function node(tag,text) {
        const n=document.createElement(tag);
        n.textContent=text;
        return n;
    }
    function show(s) {
        const n=s.ordem.length;
        const prep=s.modo==='preparo';
        const last=(n-1)%4+1;
        const current=Math.floor(Math.max(0,n-1)/4)+1;
        body.classList.remove('girando');
        el('modo-urna').textContent=modes[s.modo];
        el('rodada').textContent=prep?'Distribuição por potes':n+' de 20  •  Pote '+current;
        el('revelacao').textContent=s.pausa?'Sorteio pausado':prep?(s.potes.length?'Conheça os potes':'Aguardando a organização'):
            s.modo==='publicado'?'Grupos publicados':n?s.ordem[n-1]:'Vamos começar!';
        el('destino').textContent=prep?'':n?'Grupo 0'+last+(n===20?'  •  Sorteio concluído':''):'Pote 1  •  Cabeças de chave';
        board.replaceChildren();
        board.classList.toggle('potes',prep);
        const labels=['Cabeças de chave','Vice-cabeças','Pote 3','Pote 4','Pote 5'];
        for(let i=0;i<(prep?s.potes.length:4);i++) {
            const col=node('section','');
            col.append(node('h2',prep?labels[i]:'Grupo 0'+(i+1)));
            for(let k=0;k<(prep?4:5);k++) {
                const index=k*4+i;
                const name=prep?s.potes[i][k]:s.ordem[index];
                const row=node('p',name||'— Pote '+(k+1));
                if (!name) row.className='vazio';
                if (!prep && index===n-1) row.className='sorteado';
                col.append(row);
            }
            board.append(col);
        }
        el('restantes').textContent=prep?'':n===20?'Cinco participantes em cada grupo':
            'Próximo  •  Pote '+(Math.floor(n/4)+1)+'  →  Grupo 0'+(n%4+1);
    }
    let previous=null, busy=false, again=false;
    async function refresh() {
        if (busy) { again=true; return; }
        busy=true;
        try {
            const res=await fetch(body.dataset.fonte,{redirect:'error',cache:'no-store',signal:window.AbortSignal?.timeout?.(9000)});
            if (!res.ok) throw Error();
            const s=await res.json();
            el('sinal').textContent='';
            if (previous?.revisao===s.revisao) return;
            const n=s.ordem.length;
            if (previous && previous.modo===s.modo && n===previous.ordem.length+1 && !s.pausa) {
                el('rodada').textContent='Pote '+Math.ceil(n/4)+'  •  Retirada '+n+'/20';
                el('revelacao').textContent='Sorteando…';
                el('destino').textContent='Grupo 0'+((n-1)%4+1);
                body.classList.add('girando');
                await new Promise(done=>setTimeout(done,matchMedia('(prefers-reduced-motion: reduce)').matches?200:2100));
                ping();
                speak(s.ordem[n-1]+', grupo '+((n-1)%4+1));
            }
            show(s);
            previous=s;
        } catch {
            el('sinal').textContent='Sincronização interrompida. Confira a conexão e a sessão no painel.';
        } finally {
            busy=false;
            if (again) { again=false; refresh(); }
        }
    }
    if (bus) bus.onmessage=refresh;
    document.addEventListener('visibilitychange',refresh);
    setInterval(refresh,4000);
    refresh();
})();