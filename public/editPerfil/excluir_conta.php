<?php
require_once __DIR__ . '/../../includes/auth.php';

require_post_csrf('/perfil');

if (!password_verify((string)($_POST['senha'] ?? ''), $usuario['senha'])) {
    $_SESSION['_abrir_dialogo'] = 'dlg-excluir';
    $_SESSION['_erro_dialogo'] = 'Senha incorreta. A conta não foi excluída.';
    redirect('/perfil');
}

deleteUser($pdo, $idUsuario);
encerrar_sessao();
start_secure_session();
flash('sucesso', 'Sua conta e todos os dados foram excluídos.');
redirect('/login');
