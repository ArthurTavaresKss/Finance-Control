<?php
require_once __DIR__ . '/../../includes/auth.php';

$voltar = voltar_para('/predefinicoes');
require_post_csrf($voltar);

$id = (int)($_POST['id'] ?? 0);
if (!getPredefinicao($pdo, $idUsuario, $id)) {
    flash('erro', 'Este modelo não existe mais.');
    redirect($voltar);
}

[$dados, $erro] = validar_lancamento($_POST);
if ($erro) {
    old_set('predefinicao', array_diff_key($_POST, ['_csrf' => 1]));
    flash('erro', $erro);
    redirect($voltar);
}

updatePredefinicao($pdo, $idUsuario, $id, $dados);
flash('sucesso', 'Alterações salvas.');
redirect($voltar);
