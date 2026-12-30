<div class="letters" hidden>
<button type="button" class="access-toggle" aria-label="Acessibilidade" aria-expanded="false" aria-controls="access-panel" title="Acessibilidade">
<svg viewBox="0 0 32 32" aria-hidden="true" stroke-linecap="round" stroke-linejoin="round">
<circle cx="16" cy="6" r="3" fill="currentColor" stroke="none"/>
<path d="M5 10 Q16 14 27 10 M16 12 V19 M10 28 L16 19 L22 28" stroke-width="3.2"/>
</svg>
</button>
<section id="access-panel" aria-label="Acessibilidade" hidden>
<strong>Acessibilidade</strong>
<div class="font-steps" role="group" aria-label="Tamanho da letra">
<button type="button" data-font="down" aria-label="Diminuir letra" title="Diminuir letra">A−</button>
<button type="button" data-font="reset" aria-label="Restaurar tamanho padrão" title="Restaurar tamanho padrão">100%</button>
<button type="button" data-font="up" aria-label="Aumentar letra" title="Aumentar letra">A+</button>
</div>
<button type="button" class="contrast-switch" aria-pressed="false"><span aria-hidden="true">◐</span> Alto contraste</button>
<div class="voice">
<button type="button" id="listen" aria-pressed="false" aria-describedby="voice-privacy">
<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v4M8 22h8"/></svg>
<span>Comando por voz</span></button>
<small id="voice-privacy">O navegador pode enviar áudio a um serviço de voz. Não dite senhas, códigos ou contatos.</small>
<button type="button" id="read-aloud">Ler em voz alta</button>
<div id="voice-feedback" aria-live="polite" aria-atomic="true"></div>
<details><summary>Comandos disponíveis</summary>
<ul><li>Aumentar a letra</li><li>Diminuir a letra</li><li>Restaurar tamanho</li><li>Ativar alto contraste</li><li>Desativar alto contraste</li><li>Voltar ao início</li><li>Ler a página</li>
<?php if ($route==='/'): ?>
<li>Mostrar inscritos</li><li>Ler o regulamento</li><li>Mostrar classificação</li><li>Mostrar próximos jogos</li>
<?php elseif ($route==='/admin' && !isset($titulo)): ?>
<li>Mostrar inscrições pendentes</li><li>Mostrar jogadores classificados</li><li>Mostrar próximos jogos</li><li>Cadastrar jogador</li><li>Iniciar cronômetro do campo dois</li><li>Pausar cronômetro do campo dois</li><li>Resultado do jogo cinco, três a dois</li><li>Organizar três campos</li><li>Próxima rodada</li><li>Resultados de hoje</li><li>Classificação grupo dois</li>
<?php endif ?>
</ul>
<small>Fale um comando por vez. A leitura ignora os dados privados dos formulários.</small>
</details>
</div>
<script defer src="<?= BASE_PATH ?>/index.php?recurso=voz"></script>
</section>
<span class="font-message" aria-live="polite" aria-atomic="true"></span>
</div>