// Execução em cópia descartável sem credenciais. As chamadas HTTP reais são cobertas por tests/urna.php.
const names=Array.from({length:20},(_,i)=>'Jogador '+(i+1));
const state={modo:'preparo',ordem:[],potes:[0,4,8,12,16].map(i=>names.slice(i,i+4)),pausa:false,revisao:1};
window.fetch=async()=>({ok:true,json:async()=>structuredClone(state)});
window.addEventListener('load',async()=>{
    const wait=ms=>new Promise(resolve=>setTimeout(resolve,ms));
    async function update() {
        state.revisao++;
        document.dispatchEvent(new Event('visibilitychange'));
        await wait(50);
    }
    function assert(ok,why) { if(!ok) throw Error(why); }
    try {
        await wait(100);
        const count=()=>document.querySelectorAll('.quadros section').length;
        assert(count()===5,'preparo');
        state.modo='ensaio';
        await update();
        assert(count()===4,'grupos');
        state.ordem.push(names[0]);
        await update();
        assert(document.body.classList.contains('girando'),'animacao');
        await wait(2400);
        assert(document.querySelector('.sorteado').textContent===names[0],'revela');
        state.pausa=true;
        await update();
        assert(document.querySelector('#revelacao').textContent.includes('pausado'),'pausa');
        state.pausa=false;
        state.ordem=names;
        await update();
        assert(document.querySelectorAll('.quadros p')[19].textContent===names[19],'fim');
        assert(document.documentElement.scrollWidth<=innerWidth+1,'largura');
        document.body.textContent='URNA_OK';
        document.body.removeAttribute('class');
        delete document.body.dataset.evento;
        delete document.body.dataset.fonte;
    }catch(err) {document.body.textContent=err.message;}
});