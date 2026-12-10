<?php
require_once __DIR__ . '/../includes/auth.php';

$abrir = $_SESSION['_abrir_dialogo'] ?? '';
unset($_SESSION['_abrir_dialogo']);
$erroDialogo = $_SESSION['_erro_dialogo'] ?? '';
unset($_SESSION['_erro_dialogo']);
$old = old_take('perfil');

render_app_start('Perfil', 'perfil');
render_page_header('Perfil');
?>

<section class="card card-padded profile">
    <div class="avatar" aria-hidden="true"><?= e(iniciais($usuario['username'])) ?></div>
    <div class="profile-info">
        <h2><?= e($usuario['username']) ?></h2>
        <p><?= e($usuario['email']) ?></p>
    </div>
</section>

<section class="card settings-list" aria-label="Conta">
    <button type="button" class="settings-row" data-open-dialog="dlg-info">
        <span>Nome de usuário e e-mail</span><?= icon('proximo', 'icon chevron') ?>
    </button>
    <button type="button" class="settings-row" data-open-dialog="dlg-senha">
        <span>Alterar senha</span><?= icon('proximo', 'icon chevron') ?>
    </button>
    <form method="POST" action="<?= url('logout') ?>">
        <?= csrf_field() ?>
        <button type="submit" class="settings-row"><span>Sair</span><?= icon('sair', 'icon chevron') ?></button>
    </form>
</section>

<section class="card settings-list" aria-label="Zona de exclusão">
    <button type="button" class="settings-row settings-row-danger" data-open-dialog="dlg-excluir">
        <span>Excluir conta</span>
    </button>
</section>
<p class="section-note">Excluir a conta apaga definitivamente seus dados: transações, recorrências e modelos. Exporte os CSVs antes, se quiser guardar uma cópia.</p>

<?php dialog_start('dlg-info', 'Nome e e-mail', url('editPerfil/editar_perfil')); ?>
    <?php if ($abrir === 'dlg-info' && $erroDialogo): ?>
        <div class="inline-alert" role="alert"><?= icon('alerta') ?><p><?= e($erroDialogo) ?></p></div>
    <?php endif; ?>
    <div class="field">
        <label for="username">Nome de usuário</label>
        <input type="text" id="username" name="username" required minlength="3" maxlength="45" autocomplete="nickname"
               autocapitalize="off" spellcheck="false" value="<?= e($old['username'] ?? $usuario['username']) ?>">
    </div>
    <div class="field">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required maxlength="254" autocomplete="email" inputmode="email"
               autocapitalize="off" spellcheck="false" value="<?= e($old['email'] ?? $usuario['email']) ?>">
    </div>
<?php dialog_end(); ?>

<?php dialog_start('dlg-senha', 'Alterar senha', url('editPerfil/editar_senha')); ?>
    <?php if ($abrir === 'dlg-senha' && $erroDialogo): ?>
        <div class="inline-alert" role="alert"><?= icon('alerta') ?><p><?= e($erroDialogo) ?></p></div>
    <?php endif; ?>
    <input type="text" name="username" value="<?= e($usuario['email']) ?>" autocomplete="username" hidden>
    <div class="field">
        <label for="senha_atual">Senha atual</label>
        <input type="password" id="senha_atual" name="senha_atual" required autocomplete="current-password">
    </div>
    <div class="field">
        <label for="senha_nova">Nova senha</label>
        <input type="password" id="senha_nova" name="senha_nova" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="dica-nova">
        <p class="field-hint" id="dica-nova">Pelo menos 8 caracteres. Outros dispositivos conectados vão precisar entrar de novo.</p>
    </div>
    <div class="field">
        <label for="senha_confirmada">Confirme a nova senha</label>
        <input type="password" id="senha_confirmada" name="senha_confirmada" required minlength="8" maxlength="72" autocomplete="new-password">
    </div>
<?php dialog_end(); ?>

<dialog id="dlg-excluir" class="alert-dialog" aria-labelledby="dlg-excluir-titulo" aria-describedby="dlg-excluir-texto">
    <form method="POST" action="<?= url('editPerfil/excluir_conta') ?>">
        <?= csrf_field() ?>
        <h2 id="dlg-excluir-titulo">Excluir sua conta?</h2>
        <p id="dlg-excluir-texto">Todas as transações, recorrências e modelos serão apagados para sempre. Esta ação não pode ser desfeita.</p>
        <?php if ($abrir === 'dlg-excluir' && $erroDialogo): ?>
            <div class="inline-alert" role="alert"><?= icon('alerta') ?><p><?= e($erroDialogo) ?></p></div>
        <?php endif; ?>
        <input type="text" name="username" value="<?= e($usuario['email']) ?>" autocomplete="username" hidden>
        <div class="field">
            <label for="senha_exclusao">Digite sua senha para confirmar</label>
            <input type="password" id="senha_exclusao" name="senha" required autocomplete="current-password">
        </div>
        <div class="alert-actions">
            <button type="button" class="btn btn-secondary" data-close-dialog autofocus>Cancelar</button>
            <button type="submit" class="btn btn-danger">Excluir conta</button>
        </div>
    </form>
</dialog>

<?php if ($abrir): ?>
<script type="application/json" id="reabrir-dialogo"><?= json_encode(['dialogo' => $abrir, 'valores' => null], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>

<?php render_app_end(); ?>
