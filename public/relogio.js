'use strict';
let audio;
function sinal() {
  if (!audio) return;
  const oscillator = audio.createOscillator();
  oscillator.connect(audio.destination);
  oscillator.start();
  oscillator.stop(audio.currentTime + 0.6);
}
document.querySelectorAll('[data-timer]').forEach(box => {
  const key = 'lago:' + location.pathname + ':' + box.dataset.timer;
  const toggle = box.querySelector('.toggle');
  const output = box.querySelector('output');
  let duration = 600000, remaining = 600000, end = 0;
  try {
    const saved = JSON.parse(sessionStorage.getItem(key));
    if (saved) ({remaining, end, duration = 600000} = saved);
  } catch {}
  function save() {
    try { sessionStorage.setItem(key, JSON.stringify({remaining, end, duration})); } catch {}
  }
  function render() {
    if (end) {
      remaining = Math.max(0, end - Date.now());
      if (!remaining) {
        end = 0;
        save();
        sinal();
      }
    }
    const seconds = Math.ceil(remaining / 1000);
    output.value = [Math.floor(seconds / 60), seconds % 60].map(v => String(v).padStart(2,'0')).join(':');
    toggle.textContent = end ? 'Pausar' : remaining === duration ? 'Iniciar' : 'Retomar';
    toggle.disabled = !remaining;
  }
  toggle.onclick = () => {
    try {
      audio ??= new AudioContext();
      audio.resume();
    } catch {}
    render();
    if (!remaining) return;
    end = end ? 0 : Date.now() + remaining;
    if (end && remaining === duration) sinal();
    save();
    render();
  };
  box.querySelector('.extra').onclick = () => reset(5);
  box.querySelector('.reset:not(.extra)').onclick = () => reset(10);
  function reset(minutes) {
    if (!confirm('Reiniciar este tempo em ' + minutes + ' minutos?')) return;
    end = 0;
    duration = minutes * 60000;
    remaining = duration;
    save();
    render();
  };
  render();
  setInterval(render, 250);
});