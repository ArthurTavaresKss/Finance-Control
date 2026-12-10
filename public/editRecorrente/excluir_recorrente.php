<?php
require_once __DIR__ . '/../../includes/auth.php';

$voltar = voltar_para('/recorrentes');
require_post_csrf($voltar);

$registro = getRecorrente($pdo, $idUsuario, (int)($_POST['id'] ?? 0));
if ($registro && deleteRecorrente($pdo, $idUsuario, (int)$registro['id'])) {
    flash('sucesso', 'Recorrência excluída.', desfazer_registrar('recorrente', $registro, $voltar));
} else {
    flash('erro', 'Esta recorrência já tinha sido excluída.');
}
redirect($voltar);
