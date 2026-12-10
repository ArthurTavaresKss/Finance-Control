<?php
require_once __DIR__ . '/../includes/auth.php';

$f = filtros_da_query();
$f['data_inicial'] = validar_data($_GET['data_inicial'] ?? '') ?? date('Y-m-01');
$f['data_final']   = validar_data($_GET['data_final'] ?? '') ?? date('Y-m-t');
if ($f['data_final'] < $f['data_inicial']) {
    [$f['data_inicial'], $f['data_final']] = [$f['data_final'], $f['data_inicial']];
}
$dia = validar_dia($_GET['dia_transacao'] ?? '');
$f['dia_transacao'] = $dia ? (string)$dia : '';

[$pagina, $porPagina, $offset] = paginacao_da_query();
[$total, $recorrentes] = listarRecorrentes($pdo, $idUsuario, $f, $porPagina, $offset);
corrigir_pagina($pagina, $total, $porPagina);

$categorias = getCategorias($pdo, $idUsuario);
$predefinicoes = getPredefinicoes($pdo, $idUsuario);
$old = old_take('recorrente');
$filtrosAtivos = $f['tipo'] !== '' || $f['descricao'] !== '' || $f['categoria'] !== '' || $f['valor'] !== '' || $f['dia_transacao'] !== '';

$filtroExtra = '<div class="field"><label for="f-dia">Dia da cobrança</label>'
    . '<input type="number" id="f-dia" name="dia_transacao" min="1" max="28" inputmode="numeric" value="' . e($f['dia_transacao']) . '"></div>';

$acoes = '<button type="button" class="btn btn-primary" data-open-dialog="dlg-recorrente">' . icon('mais') . 'Nova recorrência</button>'
    . '<details class="menu"><summary class="btn btn-icon" aria-label="Mais ações">' . icon('reticencias') . '</summary>'
    . '<div class="menu-list" role="menu">'
    . '<a role="menuitem" href="' . url('importCSV/importar_recorrentes') . '">' . icon('importar') . 'Importar CSV</a>'
    . '<a role="menuitem" href="' . url('exportCSV/exportar_recorrentes') . '">' . icon('exportar') . 'Exportar CSV</a>'
    . '</div></details>';

render_app_start('Recorrentes', 'recorrentes');
render_page_header('Recorrentes', 'Assinaturas, salários e contas fixas que se repetem todo mês.', $acoes);
?>

<form method="GET" action="<?= url('recorrentes') ?>" class="card filters">
    <div class="filters-period">
        <div class="field">
            <label for="f-data-inicial">Ativas de</label>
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
    <h2 id="tabela-titulo" class="visually-hidden">Lista de recorrências</h2>
    <?php if (!$recorrentes): ?>
        <?php render_vazio(
            $filtrosAtivos ? 'Nada encontrado com esses filtros' : 'Nenhuma recorrência ativa no período',
            $filtrosAtivos ? 'Tente remover algum filtro ou ampliar o período.' : 'Cadastre o salário, o aluguel ou uma assinatura para eles entrarem em todo mês.',
            $filtrosAtivos
                ? '<a class="btn btn-secondary" href="' . url('recorrentes') . '">Limpar filtros</a>'
                : '<button type="button" class="btn btn-primary" data-open-dialog="dlg-recorrente">' . icon('mais') . 'Nova recorrência</button>'
        ); ?>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th scope="col">Dia</th>
                <th scope="col">Descrição</th>
                <th scope="col">Categoria</th>
                <th scope="col">Período</th>
                <th scope="col" class="num">Valor</th>
                <th scope="col" class="actions"><span class="visually-hidden">Ações</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($recorrentes as $r): ?>
            <tr>
                <td data-label="Dia">Todo dia <?= (int)$r['dia_transacao'] ?></td>
                <td data-label="Descrição" class="cell-main"><?= e($r['descricao']) ?></td>
                <td data-label="Categoria"><?= e($r['categoria']) ?></td>
                <td data-label="Período"><?= e(mes_ano_br($r['data_transacao_inicio'])) ?> – <?= $r['data_transacao_termino'] ? e(mes_ano_br($r['data_transacao_termino'])) : 'sem término' ?></td>
                <td data-label="Valor" class="num"><?= valor_com_sinal($r['tipo'], $r['valor']) ?></td>
                <td class="actions">
                    <button type="button" class="btn btn-icon" aria-label="Editar <?= e($r['descricao']) ?>"
                        data-edit="dlg-recorrente" data-action="<?= url('editRecorrente/editar_recorrente') ?>"
                        data-titulo="Editar recorrência"
                        data-valores="<?= e(json_encode([
                            'id' => $r['id'], 'tipo' => $r['tipo'], 'descricao' => $r['descricao'],
                            'valor' => money_input($r['valor']), 'categoria' => $r['categoria'],
                            'dia_transacao' => $r['dia_transacao'],
                            'data_transacao_inicio' => mes_input($r['data_transacao_inicio']),
                            'data_transacao_termino' => mes_input($r['data_transacao_termino']),
                        ])) ?>"><?= icon('lapis') ?></button>
                    <form method="POST" action="<?= url('editRecorrente/excluir_recorrente') ?>">
                        <?= csrf_field() ?><?= campo_voltar() ?>
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="btn btn-icon btn-icon-danger" aria-label="Excluir <?= e($r['descricao']) ?>"><?= icon('lixeira') ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php render_pagination($pagina, (int)ceil($total / $porPagina), $porPagina, $total); ?>
</section>

<?php dialog_start('dlg-recorrente', 'Nova recorrência', url('editRecorrente/salvar_recorrente')); ?>
    <?= campo_voltar() ?>
    <input type="hidden" name="id" value="">
    <?php campo_modelo($predefinicoes); ?>
    <?php campo_tipo(); ?>
    <div class="field">
        <label for="descricao">Descrição</label>
        <input type="text" id="descricao" name="descricao" maxlength="90" required autocomplete="off" placeholder="Ex.: Aluguel">
    </div>
    <?php campo_valor(); ?>
    <?php campo_categoria($categorias); ?>
    <div class="field">
        <label for="dia_transacao">Dia da cobrança</label>
        <input type="number" id="dia_transacao" name="dia_transacao" min="1" max="28" step="1" required inputmode="numeric" aria-describedby="dica-dia">
        <p class="field-hint" id="dica-dia">De 1 a 28, para existir em todos os meses.</p>
    </div>
    <div class="field-row field-row-equal">
        <div class="field">
            <label for="data_transacao_inicio">Primeiro mês</label>
            <input type="month" id="data_transacao_inicio" name="data_transacao_inicio" required value="<?= date('Y-m') ?>">
        </div>
        <div class="field">
            <label for="data_transacao_termino">Último mês <span class="optional">(opcional)</span></label>
            <input type="month" id="data_transacao_termino" name="data_transacao_termino" aria-describedby="dica-termino">
        </div>
    </div>
    <p class="field-hint" id="dica-termino">Deixe o último mês vazio se a recorrência não tiver data para acabar.</p>
<?php dialog_end(); ?>

<?php if ($old): ?>
<script type="application/json" id="reabrir-dialogo"><?= json_encode(['dialogo' => 'dlg-recorrente', 'valores' => $old], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>

<?php render_app_end(); ?>
