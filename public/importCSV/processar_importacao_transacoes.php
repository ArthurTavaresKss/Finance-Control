<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csv.php';

$pagina = '/importCSV/importar_transacoes';
require_post_csrf($pagina);

[$linhas, $erro] = csv_ler_upload($_FILES['arquivo_csv'] ?? null, CAB_TRANSACOES);
if (!$erro) {
    [$qtd, $erro] = csv_importar($pdo, $linhas, 5,
        function (array $c) {
            [$d, $erro] = validar_lancamento(['tipo' => $c[0], 'descricao' => $c[1], 'valor' => $c[2], 'categoria' => $c[3]]);
            if ($erro) {
                return [null, $erro];
            }
            $d['data_transacao'] = validar_data($c[4]);
            return $d['data_transacao'] ? [$d, null] : [null, "a data “{$c[4]}” não existe ou não está no formato DD/MM/AAAA."];
        },
        fn(array $d) => insertTransacao($pdo, $idUsuario, $d)
    );
}
if ($erro) {
    flash('erro', $erro);
    redirect($pagina);
}
flash('sucesso', $qtd === 1 ? '1 transação importada.' : "$qtd transações importadas.");
redirect('/transacoes');
