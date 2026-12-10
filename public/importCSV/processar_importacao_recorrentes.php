<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

$pagina = '/importCSV/importar_recorrentes';
require_post_csrf($pagina);

[$linhas, $erro] = csv_ler_upload($_FILES['arquivo_csv'] ?? null, CAB_RECORRENTES);
if (!$erro) {
    [$qtd, $erro] = csv_importar($pdo, $linhas, 6,
        function (array $c) {
            [$d, $erro] = validar_lancamento(['tipo' => $c[0], 'descricao' => $c[1], 'valor' => $c[2], 'categoria' => $c[3]]);
            if ($erro) {
                return [null, $erro];
            }
            [$p, $erro] = validar_periodo_recorrente($c[4], $c[5], $c[6] ?? '');
            return $erro ? [null, $erro] : [$d + $p, null];
        },
        fn(array $d) => insertRecorrente($pdo, $idUsuario, $d)
    );
}
if ($erro) {
    flash('erro', $erro);
    redirect($pagina);
}
flash('sucesso', $qtd === 1 ? '1 recorrência importada.' : "$qtd recorrências importadas.");
redirect('/recorrentes');
