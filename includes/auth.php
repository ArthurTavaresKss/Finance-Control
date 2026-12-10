<?php
/**
 * Inclua no topo de toda página que exige login.
 * Define $usuario (linha do banco) e $idUsuario.
 */

require_once __DIR__ . '/bootstrap.php';

const TEMPO_LIMITE_INATIVIDADE = 60 * 60; // 1 hora

header('Cache-Control: no-store');

function encerrar_sessao(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
            'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

if (!isset($_SESSION['idUsuario'])) {
    redirect('/login');
}

if (isset($_SESSION['ultimo_acesso']) && time() - $_SESSION['ultimo_acesso'] > TEMPO_LIMITE_INATIVIDADE) {
    encerrar_sessao();
    redirect('/login?status=sessao_expirada');
}

$idUsuario = (int)$_SESSION['idUsuario'];
$usuario = getUserById($pdo, $idUsuario);

// Conta excluída (ou senha trocada em outro dispositivo): a sessão deixa de valer.
if (!$usuario || ($_SESSION['senha_versao'] ?? '') !== substr($usuario['senha'], -12)) {
    encerrar_sessao();
    redirect('/login');
}

$_SESSION['ultimo_acesso'] = time();
