<?php
require_once __DIR__ . '/../../includes/auth.php';

$voltar = voltar_para('/transacoes');
require_post_csrf($voltar);

$registro = getTransacao($pdo, $idUsuario, (int)($_POST['id'] ?? 0));
if ($registro && deleteTransacao($pdo, $idUsuario, (int)$registro['id'])) {
    flash('sucesso', 'Transação excluída.', desfazer_registrar('transacao', $registro, $voltar));
} else {
    flash('erro', 'Esta transação já tinha sido excluída.');
}
redirect($voltar);
