<?php

declare(strict_types=1);

// Inclui todas as classes do projeto. No Capítulo 15 o autoload do Composer substitui esta lista.

require_once __DIR__ . '/utilitarios.php';

require_once __DIR__ . '/Blog/PostStatus.php';
require_once __DIR__ . '/Blog/Post.php';
require_once __DIR__ . '/Blog/Usuario.php';
require_once __DIR__ . '/Blog/Comentario.php';

require_once __DIR__ . '/Notificacoes/Notificacao.php';
require_once __DIR__ . '/Notificacoes/Notificador.php';
require_once __DIR__ . '/Notificacoes/FalhaAoNotificar.php';
require_once __DIR__ . '/Notificacoes/Canal.php';
require_once __DIR__ . '/Notificacoes/Configuracao.php';
require_once __DIR__ . '/Notificacoes/NotificadorPorEmail.php';
require_once __DIR__ . '/Notificacoes/NotificadorPorWebhook.php';
require_once __DIR__ . '/Notificacoes/NotificadorNoPainel.php';
require_once __DIR__ . '/Notificacoes/NotificadorMultiplo.php';
require_once __DIR__ . '/Notificacoes/RegistraEmLog.php';
require_once __DIR__ . '/Notificacoes/NotificadorComLog.php';
require_once __DIR__ . '/Notificacoes/RegistroDeCanais.php';

require_once __DIR__ . '/Blog/AvisoDeComentario.php';
