<?php
require_once __DIR__ . '/../../includes/auth.php';

$voltar = voltar_para('/recorrentes');
require_post_csrf($voltar);

$id = (int)($_POST['id'] ?? 0);
if (!getRecorrente($pdo, $idUsuario, $id)) {
    flash('erro', 'Esta recorrência não existe mais.');
    redirect($voltar);
}

[$dados, $erro] = validar_lancamento($_POST);
if (!$erro) {
    [$periodo, $erro] = validar_periodo_recorrente(
        $_POST['dia_transacao'] ?? '', $_POST['data_transacao_inicio'] ?? '', $_POST['data_transacao_termino'] ?? ''
    );
}
if ($erro) {
    old_set('recorrente', array_diff_key($_POST, ['_csrf' => 1]));
    flash('erro', $erro);
    redirect($voltar);
}

updateRecorrente($pdo, $idUsuario, $id, $dados + $periodo);
flash('sucesso', 'Alterações salvas.');
redirect($voltar);
