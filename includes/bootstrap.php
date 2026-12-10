<?php
/**
 * Ponto de entrada comum a todas as páginas: configuração, sessão segura,
 * tratamento de erros e conexão com o banco.
 */

require_once __DIR__ . '/../config/version.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/layout.php';

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

$appDebug = getenv('APP_DEBUG') === '1';
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Avisos e notices viram exceções: um índice inexistente não passa despercebido.
set_error_handler(function (int $sev, string $msg, string $file, int $line): bool {
    if (!(error_reporting() & $sev)) {
        return false;
    }
    throw new ErrorException($msg, 0, $sev, $file, $line);
});

set_exception_handler(function (Throwable $e): void {
    error_log('[financecontrol] ' . $e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    render_error_page(500);
});

// Modo manutenção, ativado pelo auto-deploy enquanto aplica migrations.
if (PHP_SAPI !== 'cli' && is_file(__DIR__ . '/../.maintenance')) {
    http_response_code(503);
    header('Retry-After: 30');
    render_error_page(503);
    exit;
}

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    start_secure_session();
}

require __DIR__ . '/../config/db.php';
