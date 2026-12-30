// Dispositivos simulados só nas cópias do HTML do teste local.
window.webkitSpeechRecognition = undefined;
window.SpeechRecognition = location.pathname === '/login.html' ? undefined : class {
    start() { window.sessionTest=this; this.onstart(); }
    abort() { this.stopped=true; }
};
window.spoken=[];
Object.defineProperty(window,'speechSynthesis',{value:{
    speak(part) { window.spoken.push(part.text); window.lastPart=part; },
    cancel() { window.lastPart=null; }
}});
window.SpeechSynthesisUtterance = class { constructor(text) {this.text=text;} };
window.confirm=()=>false;
const schedule=window.setInterval;
window.setInterval=(fn,ms,...args)=>{
    if(document.currentScript?.dataset.hora) window.tickTorneio=fn;
    return schedule(fn,ms,...args);
};