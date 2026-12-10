<?php
require_once __DIR__ . '/../includes/auth.php';

$f = filtros_da_query();
$f['data_inicial'] = validar_data($_GET['data_inicial'] ?? '') ?? date('Y-m-01');
$f['data_final']   = validar_data($_GET['data_final'] ?? '') ?? date('Y-m-t');
if ($f['data_final'] < $f['data_inicial']) {
    [$f['data_inicial'], $f['data_final']] = [$f['data_final'], $f['data_inicial']];
}

[$pagina, $porPagina, $offset] = paginacao_da_query();
[$total, $transacoes] = listarTransacoes($pdo, $idUsuario, $f, $porPagina, $offset);
corrigir_pagina($pagina, $total, $porPagina);

$categorias = getCategorias($pdo, $idUsuario);
$predefinicoes = getPredefinicoes($pdo, $idUsuario);
$old = old_take('transacao');
$filtrosAtivos = $f['tipo'] !== '' || $f['descricao'] !== '' || $f['categoria'] !== '' || $f['valor'] !== '';

$acoes = '<button type="button" class="btn btn-primary" data-open-dialog="dlg-transacao">' . icon('mais') . 'Nova transação</button>'
    . '<details class="menu"><summary class="btn btn-icon" aria-label="Mais ações">' . icon('reticencias') . '</summary>'
    . '<div class="menu-list" role="menu">'
    . '<a role="menuitem" href="' . url('importCSV/importar_transacoes') . '">' . icon('importar') . 'Importar CSV</a>'
    . '<a role="menuitem" href="' . url('exportCSV/exportar_transacoes') . '">' . icon('exportar') . 'Exportar CSV</a>'
    . '</div></details>';

render_app_start('Transações', 'transacoes');
render_page_header('Transações', 'Olá, ' . $usuario['username'] . '. Estes são os lançamentos do período.', $acoes);
?>

<form method="GET" action="<?= url('transacoes') ?>" class="card filters">
    <div class="filters-period">
        <div class="field">
            <label for="f-data-inicial">De</label>
            <input type="date" id="f-data-inicial" name="data_inicial" value="<?= e($f['data_inicial']) ?>" required>
        </div>
        <div class="field">
            <label for="f-data-final">Até</label>
            <input type="date" id="f-data-final" name="data_final" value="<?= e($f['data_final']) ?>" required>
        </div>
        <button type="submit" class="btn btn-secondary">Aplicar</button>
    </div>
    <details class="filters-more"<?= $filtrosAtivos ? ' open' : '' ?>>
        <summary><?= icon('filtro') ?>Mais filtros<?= $filtrosAtivos ? ' <span class="dot" aria-label="ativos"></span>' : '' ?></summary>
        <?php include __DIR__ . '/../includes/partials/filtros_comuns.php'; ?>
    </details>
</form>

<section class="card list-card" aria-labelledby="tabela-titulo">
    <h2 id="tabela-titulo" class="visually-hidden">Lista de transações</h2>
    <?php if (!$transacoes): ?>
        <?php render_vazio(
            $filtrosAtivos ? 'Nada encontrado com esses filtros' : 'Nenhuma transação neste período',
            $filtrosAtivos ? 'Tente remover algum filtro ou ampliar o período.' : 'Registre uma entrada ou saída para começar a acompanhar o mês.',
            $filtrosAtivos
                ? '<a class="btn btn-secondary" href="' . url('transacoes', ['data_inicial' => $f['data_inicial'], 'data_final' => $f['data_final']]) . '">Limpar filtros</a>'
                : '<button type="button" class="btn btn-primary" data-open-dialog="dlg-transacao">' . icon('mais') . 'Nova transação</button>'
        ); ?>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th scope="col">Data</th>
                <th scope="col">Descrição</th>
                <th scope="col">Categoria</th>
                <th scope="col" class="num">Valor</th>
                <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($transacoes as $t): ?>
            <tr>
                <td data-label="Data"><?= e(data_br($t['data_transacao'])) ?></td>
                <td data-label="Descrição" class="cell-main"><?= e($t['descricao']) ?></td>
                <td data-label="Categoria"><?= e($t['categoria']) ?></td>
                <td data-label="Valor" class="num"><?= valor_com_sinal($t['tipo'], $t['valor']) ?></td>
                <td class="actions">
                    <button type="button" class="btn btn-icon" aria-label="Editar <?= e($t['descricao']) ?>"
                        data-edit="dlg-transacao" data-action="<?= url('editTransacao/editar_transacao') ?>"
                        data-titulo="Editar transação"
                        data-valores="<?= e(json_encode([
                            'id' => $t['id'], 'tipo' => $t['tipo'], 'descricao' => $t['descricao'],
                            'valor' => money_input($t['valor']), 'categoria' => $t['categoria'],
                            'data_transacao' => $t['data_transacao'],
                        ])) ?>"><?= icon('lapis') ?></button>
                    <form method="POST" action="<?= url('editTransacao/excluir_transacao') ?>">
                        <?= csrf_field() ?><?= campo_voltar() ?>
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button type="submit" class="btn btn-icon btn-icon-danger" aria-label="Excluir <?= e($t['descricao']) ?>"><?= icon('lixeira') ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php render_pagination($pagina, (int)ceil($total / $porPagina), $porPagina, $total); ?>
</section>

<?php dialog_start('dlg-transacao', 'Nova transação', url('editTransacao/salvar_transacao')); ?>
    <?= campo_voltar() ?>
    <input type="hidden" name="id" value="">
    <?php campo_modelo($predefinicoes); ?>
    <?php campo_tipo(); ?>
    <div class="field">
        <label for="descricao">Descrição</label>
        <input type="text" id="descricao" name="descricao" maxlength="90" required autocomplete="off" placeholder="Ex.: Mercado da semana">
    </div>
    <?php campo_valor(); ?>
    <?php campo_categoria($categorias); ?>
    <div class="field">
        <label for="data_transacao">Data</label>
        <input type="date" id="data_transacao" name="data_transacao" required value="<?= date('Y-m-d') ?>">
    </div>
<?php dialog_end(); ?>

<?php if ($old): ?>
<script type="application/json" id="reabrir-dialogo"><?= json_encode(['dialogo' => 'dlg-transacao', 'valores' => $old], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>

<?php render_app_end(); ?>
