<?php
require_once __DIR__ . '/../includes/auth.php';

const MESES = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho',
    'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
const MESES_CURTOS = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

$mes = get_int('mes', (int)date('n'), 1, 12);
$ano = get_int('ano', (int)date('Y'), 2000, 2100);

$anterior = (new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes)))->modify('-1 month');
$proximo  = (new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes)))->modify('+1 month');

$ind = getIndicadoresMensais($pdo, $idUsuario, $ano, $mes);
$indAnt = getIndicadoresMensais($pdo, $idUsuario, (int)$anterior->format('Y'), (int)$anterior->format('n'));
$saldo = $ind['valor_entradas'] - $ind['valor_saidas'];
$saldoAnt = $indAnt['valor_entradas'] - $indAnt['valor_saidas'];

$varEntradas = calcularVariacaoPercentual($ind['valor_entradas'], $indAnt['valor_entradas']);
$varSaidas   = calcularVariacaoPercentual($ind['valor_saidas'], $indAnt['valor_saidas']);

$gastosCat   = agrupar_categorias(getMovimentoPorCategoria($pdo, $idUsuario, $ano, $mes, 'Saída'));
$entradasCat = agrupar_categorias(getMovimentoPorCategoria($pdo, $idUsuario, $ano, $mes, 'Entrada'));

$maiorEntrada = getMaiorTransacaoDoMes($pdo, $idUsuario, $ano, $mes, 'Entrada');
$maiorSaida   = getMaiorTransacaoDoMes($pdo, $idUsuario, $ano, $mes, 'Saída');

$historico = getHistoricoAnual($pdo, $idUsuario, $ano);
$acumulado = 0;
$serieSaldo = [];
$serieAcumulado = [];
foreach ($historico as $h) {
    $s = $h['entradas'] - $h['saidas'];
    $serieSaldo[] = round($s, 2);
    $acumulado += $s;
    $serieAcumulado[] = round($acumulado, 2);
}
$anos = getAnosDisponiveis($pdo, $idUsuario);
if (!in_array($ano, $anos, true)) {
    $anos[] = $ano;
    rsort($anos);
}

function variacao_html(?float $v, bool $subirEhBom): string
{
    if ($v === null) {
        return '<span class="delta delta-neutro">Sem base no mês anterior</span>';
    }
    if (abs($v) < 0.05) {
        return '<span class="delta delta-neutro">Igual ao mês anterior</span>';
    }
    $sobe = $v > 0;
    $bom = $sobe === $subirEhBom;
    return '<span class="delta ' . ($bom ? 'delta-bom' : 'delta-ruim') . '">'
        . ($sobe ? '▲ ' : '▼ ') . number_format(abs($v), 1, ',', '.') . '% '
        . ($sobe ? 'acima' : 'abaixo') . ' do mês anterior</span>';
}

function lista_categorias(array $itens, string $tipo): void
{
    $total = array_sum(array_column($itens, 'total'));
    if (!$itens) {
        echo '<p class="muted">Nenhuma ' . ($tipo === 'Saída' ? 'saída' : 'entrada') . ' neste mês.</p>';
        return;
    }
    echo '<ul class="category-bars">';
    foreach ($itens as $i) {
        $pct = $total > 0 ? $i['total'] / $total * 100 : 0;
        echo '<li><div class="category-bars-label"><span>' . e($i['categoria']) . '</span>'
            . '<span class="num">' . e(money($i['total'])) . ' <span class="muted">· ' . number_format($pct, 0, ',', '.') . '%</span></span></div>'
            . '<div class="bar ' . ($tipo === 'Saída' ? 'bar-saida' : 'bar-entrada') . '" role="presentation">'
            . '<span data-largura="' . number_format($pct, 1, '.', '') . '"></span></div></li>';
    }
    echo '</ul>';
}

render_app_start('Painel', 'dashboards', ['vendor/chart.umd.min.js']);
render_page_header('Painel');
?>

<form method="GET" action="<?= url('dashboards') ?>" class="period-picker" aria-label="Período">
    <a class="btn btn-icon" href="<?= url('dashboards', ['mes' => $anterior->format('n'), 'ano' => $anterior->format('Y')]) ?>" aria-label="Mês anterior"><?= icon('anterior') ?></a>
    <label class="visually-hidden" for="mes">Mês</label>
    <select id="mes" name="mes" data-autosubmit>
        <?php foreach (MESES as $n => $nome): ?>
            <option value="<?= $n ?>"<?= $n === $mes ? ' selected' : '' ?>><?= $nome ?></option>
        <?php endforeach; ?>
    </select>
    <label class="visually-hidden" for="ano">Ano</label>
    <select id="ano" name="ano" data-autosubmit>
        <?php foreach ($anos as $a): ?>
            <option value="<?= $a ?>"<?= $a === $ano ? ' selected' : '' ?>><?= $a ?></option>
        <?php endforeach; ?>
    </select>
    <a class="btn btn-icon" href="<?= url('dashboards', ['mes' => $proximo->format('n'), 'ano' => $proximo->format('Y')]) ?>" aria-label="Próximo mês"><?= icon('proximo') ?></a>
    <noscript><button type="submit" class="btn btn-secondary">Ver</button></noscript>
</form>

<section class="hero card card-padded" aria-labelledby="saldo-titulo">
    <h2 id="saldo-titulo" class="eyebrow">Saldo de <?= e(MESES[$mes]) ?></h2>
    <p class="hero-value <?= $saldo >= 0 ? 'valor-entrada' : 'valor-saida' ?>"><?= e(money($saldo)) ?></p>
    <p class="hero-sub">
        <?= $saldo >= 0 ? 'Sobrou' : 'Faltou' ?> <?= e(money(abs($saldo))) ?> no mês.
        Em <?= e(MESES[(int)$anterior->format('n')]) ?> o saldo foi <?= e(money($saldoAnt)) ?>.
    </p>
</section>

<div class="grid-2">
    <section class="card card-padded metric">
        <h2 class="eyebrow">Entradas</h2>
        <p class="metric-value valor-entrada"><?= e(money($ind['valor_entradas'])) ?></p>
        <p class="metric-sub"><?= $ind['qtd_entradas'] ?> <?= $ind['qtd_entradas'] === 1 ? 'lançamento' : 'lançamentos' ?></p>
        <?= variacao_html($varEntradas, true) ?>
    </section>
    <section class="card card-padded metric">
        <h2 class="eyebrow">Saídas</h2>
        <p class="metric-value valor-saida"><?= e(money($ind['valor_saidas'])) ?></p>
        <p class="metric-sub"><?= $ind['qtd_saidas'] ?> <?= $ind['qtd_saidas'] === 1 ? 'lançamento' : 'lançamentos' ?></p>
        <?= variacao_html($varSaidas, false) ?>
    </section>
</div>

<div class="grid-2">
    <section class="card card-padded">
        <h2 class="section-title">Para onde foi o dinheiro</h2>
        <?php lista_categorias($gastosCat, 'Saída'); ?>
        <?php if ($maiorSaida): ?>
            <p class="section-foot">Maior saída avulsa: <strong><?= e($maiorSaida['descricao']) ?></strong>, <?= e(money($maiorSaida['valor'])) ?> em <?= e(data_br($maiorSaida['data_transacao'])) ?>.</p>
        <?php endif; ?>
    </section>
    <section class="card card-padded">
        <h2 class="section-title">De onde veio</h2>
        <?php lista_categorias($entradasCat, 'Entrada'); ?>
        <?php if ($maiorEntrada): ?>
            <p class="section-foot">Maior entrada avulsa: <strong><?= e($maiorEntrada['descricao']) ?></strong>, <?= e(money($maiorEntrada['valor'])) ?> em <?= e(data_br($maiorEntrada['data_transacao'])) ?>.</p>
        <?php endif; ?>
    </section>
</div>

<section class="card card-padded">
    <h2 class="section-title">Entradas e saídas em <?= $ano ?></h2>
    <div class="chart-wrap"><canvas id="grafico-anual" role="img" aria-label="Gráfico de barras com entradas e saídas de cada mês de <?= $ano ?>. Os valores estão na tabela abaixo."></canvas></div>
    <details class="chart-table">
        <summary>Ver os valores em tabela</summary>
        <table class="table table-compact">
            <thead><tr><th scope="col">Mês</th><th scope="col" class="num">Entradas</th><th scope="col" class="num">Saídas</th><th scope="col" class="num">Saldo</th><th scope="col" class="num">Acumulado</th></tr></thead>
            <tbody>
            <?php foreach ($historico as $i => $h): ?>
                <tr>
                    <th scope="row"><?= MESES[$i + 1] ?></th>
                    <td class="num"><?= e(money($h['entradas'])) ?></td>
                    <td class="num"><?= e(money($h['saidas'])) ?></td>
                    <td class="num"><?= e(money($serieSaldo[$i])) ?></td>
                    <td class="num"><?= e(money($serieAcumulado[$i])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </details>
</section>

<section class="card card-padded">
    <h2 class="section-title">Saldo acumulado em <?= $ano ?></h2>
    <div class="chart-wrap chart-wrap-short"><canvas id="grafico-acumulado" role="img" aria-label="Gráfico de linha com o saldo acumulado mês a mês em <?= $ano ?>. Termina o ano em <?= e(money(end($serieAcumulado))) ?>."></canvas></div>
</section>

<script type="application/json" id="dados-painel"><?= json_encode([
    'meses'     => MESES_CURTOS,
    'entradas'  => array_map(fn($h) => round($h['entradas'], 2), $historico),
    'saidas'    => array_map(fn($h) => round($h['saidas'], 2), $historico),
    'saldo'     => $serieSaldo,
    'acumulado' => $serieAcumulado,
], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<?php render_app_end(); ?>
