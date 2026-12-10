<?php
require_once __DIR__ . '/../includes/auth.php';

$d = $_SESSION['_desfazer'] ?? null;
$voltar = $d['voltar'] ?? '/transacoes';
require_post_csrf($voltar);
unset($_SESSION['_desfazer']);

if (!$d || !hash_equals($d['token'], (string)($_POST['token'] ?? '')) || $d['expira'] < time()) {
    flash('erro', 'Não dá mais para desfazer. O prazo de 2 minutos acabou.');
    redirect($voltar);
}

$r = $d['registro'];
$base = ['tipo' => $r['tipo'], 'descricao' => $r['descricao'], 'valor' => $r['valor'], 'categoria' => $r['categoria']];
switch ($d['tipo']) {
    case 'transacao':
        insertTransacao($pdo, $idUsuario, $base + ['data_transacao' => $r['data_transacao']]);
        $msg = 'Transação restaurada.';
        break;
    case 'recorrente':
        insertRecorrente($pdo, $idUsuario, $base + [
            'dia_transacao' => $r['dia_transacao'],
            'data_inicio'   => $r['data_transacao_inicio'],
            'data_termino'  => $r['data_transacao_termino'],
        ]);
        $msg = 'Recorrência restaurada.';
        break;
    case 'predefinicao':
        insertPredefinicao($pdo, $idUsuario, $base);
        $msg = 'Modelo restaurado.';
        break;
    default:
        $msg = 'Nada para desfazer.';
}
flash('sucesso', $msg);
redirect($voltar);
