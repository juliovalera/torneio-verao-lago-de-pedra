<?php
declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');
umask(0077);
const APP_VERSION = '1.0.18';
const REPOSITORIO_PUBLICO = 'https://github.com/juliovalera/torneio-verao-lago-de-pedra';
define('LOCAL', in_array(getenv('LAGO_ENV'), ['local','test'], true));
$basePath = getenv('LAGO_BASE') === false ? '/projetos/lagodepedra' : getenv('LAGO_BASE');
if (!preg_match('~^(?:/[a-zA-Z0-9_-]+)*$~D', $basePath)) {
    throw new RuntimeException('Caminho base inválido');
}
define('BASE_PATH', $basePath);
require_once dirname(__DIR__) . '/app/Services/Inscricoes.php';
require_once dirname(__DIR__) . '/app/Services/Contagem.php';
require_once dirname(__DIR__) . '/app/Services/Correio.php';
require_once dirname(__DIR__) . '/app/Services/Avisos.php';
require_once dirname(__DIR__) . '/app/Services/Sorteio.php';
require_once dirname(__DIR__) . '/app/Services/Urna.php';
require_once dirname(__DIR__) . '/app/Services/Jogos.php';
require_once dirname(__DIR__).'/app/Services/MataMata.php';
require_once dirname(__DIR__).'/app/Services/Enquete.php';
require_once dirname(__DIR__).'/app/Services/Relatorios.php';
require_once dirname(__DIR__).'/app/Services/Interpretador.php';
require_once dirname(__DIR__).'/app/Services/Assistente.php';
require_once dirname(__DIR__).'/app/Core/Pedidos.php';
define('TITLE', 'Torneio de Verão do Lago de Pedra');
require_once dirname(__DIR__) . '/app/Core/Instalador.php';
define('CPANEL_DATA',Instalador::cpanel());
require_once dirname(__DIR__) . '/app/Core/Database.php';
require_once dirname(__DIR__) . '/app/Core/Restauracao.php';
require_once dirname(__DIR__) . '/app/Core/Auth.php';
