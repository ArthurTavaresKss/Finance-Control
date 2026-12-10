<?php
require_once __DIR__ . '/../../includes/auth.php';

$voltar = voltar_para('/predefinicoes');
require_post_csrf($voltar);

[$dados, $erro] = validar_lancamento($_POST);
if ($erro) {
    old_set('predefinicao', array_diff_key($_POST, ['_csrf' => 1]));
    flash('erro', $erro);
    redirect($voltar);
}

insertPredefinicao($pdo, $idUsuario, $dados);
flash('sucesso', 'Modelo criado.');
redirect($voltar);
