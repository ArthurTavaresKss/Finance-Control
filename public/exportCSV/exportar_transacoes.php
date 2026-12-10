<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

$out = csv_iniciar_download('transacoes_' . date('Y-m-d') . '.csv', CAB_TRANSACOES);
foreach (getTransacoesParaExportar($pdo, $idUsuario) as $t) {
    fputcsv($out, [
        $t['tipo'], csv_seguro($t['descricao']), money_input($t['valor']),
        csv_seguro($t['categoria']), data_br($t['data_transacao']),
    ], ';', '"', '');
}
fclose($out);
