<?php

declare(strict_types=1);

// Inclui as classes do projeto. No Capítulo 15 o autoload do Composer substitui esta lista.

require_once __DIR__ . '/web.php';
require_once __DIR__ . '/erros.php';
require_once __DIR__ . '/Blog/PostStatus.php';

require_once __DIR__ . '/Validacao/Regra.php';
require_once __DIR__ . '/Validacao/Rotulo.php';
foreach (glob(__DIR__ . '/Validacao/Regras/*.php') as $arquivo) {
    require_once $arquivo;
}
require_once __DIR__ . '/Validacao/DadosInvalidos.php';
require_once __DIR__ . '/Validacao/Validador.php';

require_once __DIR__ . '/Formularios/NovoComentario.php';
require_once __DIR__ . '/Formularios/NovoPost.php';
