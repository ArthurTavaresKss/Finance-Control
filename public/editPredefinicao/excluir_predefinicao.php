<?php
require_once __DIR__ . '/../../includes/auth.php';

$voltar = voltar_para('/predefinicoes');
require_post_csrf($voltar);

$registro = getPredefinicao($pdo, $idUsuario, (int)($_POST['id'] ?? 0));
if ($registro && deletePredefinicao($pdo, $idUsuario, (int)$registro['id'])) {
    flash('sucesso', 'Modelo excluído.', desfazer_registrar('predefinicao', $registro, $voltar));
} else {
    flash('erro', 'Este modelo já tinha sido excluído.');
}
redirect($voltar);
