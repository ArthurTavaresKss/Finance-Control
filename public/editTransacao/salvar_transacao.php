<?php
require_once __DIR__ . '/../../includes/auth.php';

$voltar = voltar_para('/transacoes');
require_post_csrf($voltar);

[$dados, $erro] = validar_lancamento($_POST);
$data = validar_data($_POST['data_transacao'] ?? '');
if (!$erro && !$data) {
    $erro = 'Informe uma data válida.';
}
if ($erro) {
    old_set('transacao', array_diff_key($_POST, ['_csrf' => 1]));
    flash('erro', $erro);
    redirect($voltar);
}

$dados['data_transacao'] = $data;
insertTransacao($pdo, $idUsuario, $dados);
flash('sucesso', 'Transação adicionada.');
redirect($voltar);
