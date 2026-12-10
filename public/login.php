<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (isset($_SESSION['idUsuario'])) {
    redirect('/transacoes');
}

$erro = null;
$email = '';

if (($_GET['status'] ?? '') === 'sessao_expirada') {
    $erro = 'Sua sessão expirou por inatividade. Entre de novo para continuar.';
}

if (is_post()) {
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $senha = (string)($_POST['senha'] ?? '');
    $ip = client_ip();

    if (!csrf_valid($_POST['_csrf'] ?? null)) {
        $erro = 'A página ficou aberta por muito tempo. Tente entrar de novo.';
    } elseif (loginBloqueado($pdo, $email, $ip)) {
        $erro = 'Muitas tentativas seguidas. Aguarde ' . LOGIN_JANELA_MIN . ' minutos e tente de novo.';
    } else {
        $user = validar_email($email) ? getUserByEmail($pdo, $email) : false;
        if ($user && password_verify($senha, $user['senha'])) {
            limparFalhasLogin($pdo, $email);
            if (password_needs_rehash($user['senha'], PASSWORD_DEFAULT)) {
                updateUserPassword($pdo, (int)$user['id'], password_hash($senha, PASSWORD_DEFAULT));
                $user = getUserById($pdo, (int)$user['id']);
            }
            session_regenerate_id(true);
            $_SESSION['idUsuario'] = (int)$user['id'];
            $_SESSION['senha_versao'] = substr($user['senha'], -12);
            $_SESSION['ultimo_acesso'] = time();
            redirect('/transacoes');
        }
        registrarFalhaLogin($pdo, $email, $ip);
        $erro = 'E-mail ou senha incorretos.';
    }
}

render_head('Entrar');
?>
<body class="auth">
<main class="auth-layout">
    <section class="brand-panel" aria-hidden="true">
        <?= ticker_line('ticker-line ticker-line-tall') ?>
        <img src="<?= asset('img/logo.png') ?>" alt="" class="logo logo-large" width="200" height="52">
        <p class="brand-tagline">Gestão financeira com clareza e controle.</p>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <h1>Entrar</h1>
            <p class="auth-lead">Acesse suas transações, recorrências e o painel do mês.</p>

            <?php if ($erro): ?>
                <div class="inline-alert" role="alert"><?= icon('alerta') ?><p><?= e($erro) ?></p></div>
            <?php endif; ?>

            <form method="POST" action="<?= url('login') ?>" class="stack" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required autocomplete="username"
                           inputmode="email" autocapitalize="off" spellcheck="false" value="<?= e($email) ?>"<?= $email === '' ? ' autofocus' : '' ?>>
                </div>
                <div class="field">
                    <label for="senha">Senha</label>
                    <div class="input-reveal">
                        <input type="password" id="senha" name="senha" required autocomplete="current-password"<?= $email !== '' ? ' autofocus' : '' ?>>
                        <button type="button" class="reveal-btn" data-reveal="senha" aria-label="Mostrar senha" aria-pressed="false"><?= icon('olho') ?></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Entrar</button>
            </form>

            <p class="auth-switch">Ainda não tem conta? <a href="<?= url('cadastro') ?>">Criar conta</a></p>
        </div>
    </section>
</main>
<?php render_toast(); ?>
</body>
</html>
