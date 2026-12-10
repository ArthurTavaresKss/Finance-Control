<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

$pagina = '/importCSV/importar_predefinicoes';
require_post_csrf($pagina);

[$linhas, $erro] = csv_ler_upload($_FILES['arquivo_csv'] ?? null, CAB_PREDEFINICOES);
if (!$erro) {
    [$qtd, $erro] = csv_importar($pdo, $linhas, 4,
        fn(array $c) => validar_lancamento(['tipo' => $c[0], 'descricao' => $c[1], 'valor' => $c[2], 'categoria' => $c[3]]),
        fn(array $d) => insertPredefinicao($pdo, $idUsuario, $d)
    );
}
if ($erro) {
    flash('erro', $erro);
    redirect($pagina);
}
flash('sucesso', $qtd === 1 ? '1 modelo importado.' : "$qtd modelos importados.");
redirect('/predefinicoes');
