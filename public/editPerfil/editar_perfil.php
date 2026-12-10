<?php
require_once __DIR__ . '/../../includes/auth.php';

require_post_csrf('/perfil');

function falhar(string $msg): void
{
    old_set('perfil', ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '']);
    $_SESSION['_abrir_dialogo'] = 'dlg-info';
    $_SESSION['_erro_dialogo'] = $msg;
    redirect('/perfil');
}

$username = validar_username($_POST['username'] ?? '');
$email = validar_email($_POST['email'] ?? '');

if (!$username) {
    falhar('O nome de usuário precisa ter de 3 a 45 caracteres: letras, números, ponto, hífen ou sublinhado.');
}
if (!$email) {
    falhar('Informe um e-mail válido, como nome@exemplo.com.');
}
if ($username === $usuario['username'] && $email === $usuario['email']) {
    flash('aviso', 'Nada foi alterado.');
    redirect('/perfil');
}

$outro = getUserByUsername($pdo, $username);
if ($outro && (int)$outro['id'] !== $idUsuario) {
    falhar('Este nome de usuário já está em uso. Escolha outro.');
}
$outro = getUserByEmail($pdo, $email);
if ($outro && (int)$outro['id'] !== $idUsuario) {
    falhar('Já existe outra conta com este e-mail.');
}

try {
    updateUserProfile($pdo, $idUsuario, $username, $email);
} catch (PDOException $ex) {
    if (!is_duplicate_key($ex)) {
        throw $ex;
    }
    falhar('Este nome de usuário ou e-mail acabou de ser usado. Escolha outro.');
}

flash('sucesso', 'Perfil atualizado.');
redirect('/perfil');
