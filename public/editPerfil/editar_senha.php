<?php
require_once __DIR__ . '/../../includes/auth.php';

require_post_csrf('/perfil');

function falhar(string $msg): void
{
    $_SESSION['_abrir_dialogo'] = 'dlg-senha';
    $_SESSION['_erro_dialogo'] = $msg;
    redirect('/perfil');
}

$atual = (string)($_POST['senha_atual'] ?? '');
$nova = (string)($_POST['senha_nova'] ?? '');
$confirmacao = (string)($_POST['senha_confirmada'] ?? '');

if (!password_verify($atual, $usuario['senha'])) {
    falhar('A senha atual não confere.');
}
if ($e = erro_senha($nova)) {
    falhar($e);
}
if ($nova !== $confirmacao) {
    falhar('A nova senha e a confirmação não são iguais.');
}
if (password_verify($nova, $usuario['senha'])) {
    falhar('Escolha uma senha diferente da atual.');
}

$hash = password_hash($nova, PASSWORD_DEFAULT);
updateUserPassword($pdo, $idUsuario, $hash);

// Mantém esta sessão e invalida as demais (que guardam a versão antiga).
session_regenerate_id(true);
$_SESSION['senha_versao'] = substr($hash, -12);

flash('sucesso', 'Senha alterada. Outros dispositivos vão precisar entrar de novo.');
redirect('/perfil');
