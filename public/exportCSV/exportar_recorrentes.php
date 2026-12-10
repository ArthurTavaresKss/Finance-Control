<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

$out = csv_iniciar_download('recorrentes_' . date('Y-m-d') . '.csv', CAB_RECORRENTES);
foreach (getRecorrentesParaExportar($pdo, $idUsuario) as $r) {
    fputcsv($out, [
        $r['tipo'], csv_seguro($r['descricao']), money_input($r['valor']), csv_seguro($r['categoria']),
        $r['dia_transacao'], mes_ano_br($r['data_transacao_inicio']), mes_ano_br($r['data_transacao_termino']),
    ], ';', '"', '');
}
fclose($out);
