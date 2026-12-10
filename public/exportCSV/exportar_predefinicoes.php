<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

$out = csv_iniciar_download('modelos_' . date('Y-m-d') . '.csv', CAB_PREDEFINICOES);
foreach (getPredefinicoes($pdo, $idUsuario) as $p) {
    fputcsv($out, [$p['tipo'], csv_seguro($p['descricao']), money_input($p['valor']), csv_seguro($p['categoria'])], ';', '"', '');
}
fclose($out);
