<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/PME_privado/bootstrap.php';
require_once PME_PRIVADO_DIR . '/entra/web70.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(409);
    exit('Ruta consolidada. Vuelva a iniciar sesión en producción.');
}
header('Location: /auth/index.php?ambiente=produccion', true, 303);
exit;
