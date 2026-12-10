<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (isset($_SESSION['idUsuario'])) {
    redirect('/transacoes');
}

$erro = null;
$campo = null;
$username = '';
$email = '';

if (is_post()) {
    $username = trim((string)($_POST['username'] ?? ''));
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $senha = (string)($_POST['senha'] ?? '');
    $confirmacao = (string)($_POST['senha_confirmada'] ?? '');

    if (!csrf_valid($_POST['_csrf'] ?? null)) {
        $erro = 'A página ficou aberta por muito tempo. Envie o formulário de novo.';
    } elseif (!validar_username($username)) {
        [$erro, $campo] = ['O nome de usuário precisa ter de 3 a 45 caracteres: letras, números, ponto, hífen ou sublinhado.', 'username'];
    } elseif (!validar_email($email)) {
        [$erro, $campo] = ['Informe um e-mail válido, como nome@exemplo.com.', 'email'];
    } elseif ($e = erro_senha($senha)) {
        [$erro, $campo] = [$e, 'senha'];
    } elseif ($senha !== $confirmacao) {
        [$erro, $campo] = ['As duas senhas não são iguais. Digite de novo.', 'senha_confirmada'];
    } elseif (getUserByEmail($pdo, $email)) {
        [$erro, $campo] = ['Já existe uma conta com este e-mail. Entre com ela ou use outro e-mail.', 'email'];
    } elseif (getUserByUsername($pdo, $username)) {
        [$erro, $campo] = ['Este nome de usuário já está em uso. Escolha outro.', 'username'];
    } else {
        try {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $id = insertUser($pdo, $username, $email, $hash);
            session_regenerate_id(true);
            $_SESSION['idUsuario'] = $id;
            $_SESSION['senha_versao'] = substr($hash, -12);
            $_SESSION['ultimo_acesso'] = time();
            flash('sucesso', 'Conta criada. Boas-vindas ao Finance Control!');
            redirect('/transacoes');
        } catch (PDOException $ex) {
            if (!is_duplicate_key($ex)) {
                throw $ex;
            }
            $erro = 'Este e-mail ou nome de usuário acabou de ser usado. Escolha outro.';
        }
    }
}

function invalido(?string $campo, string $nome): string
{
    return $campo === $nome ? ' aria-invalid="true" aria-describedby="erro-cadastro" autofocus' : '';
}

render_head('Criar conta');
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
            <h1>Criar conta</h1>
            <p class="auth-lead">Leva menos de um minuto. Você já entra logo em seguida.</p>

            <?php if ($erro): ?>
                <div class="inline-alert" role="alert" id="erro-cadastro"><?= icon('alerta') ?><p><?= e($erro) ?></p></div>
            <?php endif; ?>

            <form method="POST" action="<?= url('cadastro') ?>" class="stack" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="username">Nome de usuário</label>
                    <input type="text" id="username" name="username" required minlength="3" maxlength="45"
                           autocomplete="nickname" autocapitalize="off" spellcheck="false"
                           value="<?= e($username) ?>"<?= invalido($campo, 'username') ?><?= $erro ? '' : ' autofocus' ?>>
                </div>
                <div class="field">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required maxlength="254" autocomplete="email"
                           inputmode="email" autocapitalize="off" spellcheck="false" value="<?= e($email) ?>"<?= invalido($campo, 'email') ?>>
                </div>
                <div class="field">
                    <label for="senha">Senha</label>
                    <div class="input-reveal">
                        <input type="password" id="senha" name="senha" required minlength="8" maxlength="72"
                               autocomplete="new-password" aria-describedby="dica-senha"<?= invalido($campo, 'senha') ?>>
                        <button type="button" class="reveal-btn" data-reveal="senha" aria-label="Mostrar senha" aria-pressed="false"><?= icon('olho') ?></button>
                    </div>
                    <p class="field-hint" id="dica-senha">Pelo menos 8 caracteres.</p>
                </div>
                <div class="field">
                    <label for="senha_confirmada">Confirme a senha</label>
                    <input type="password" id="senha_confirmada" name="senha_confirmada" required minlength="8" maxlength="72"
                           autocomplete="new-password"<?= invalido($campo, 'senha_confirmada') ?>>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Criar conta</button>
            </form>

            <p class="auth-switch">Já tem conta? <a href="<?= url('login') ?>">Entrar</a></p>
        </div>
    </section>
</main>
<?php render_toast(); ?>
</body>
</html>
