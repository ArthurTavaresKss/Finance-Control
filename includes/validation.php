<?php
/**
 * Validação e normalização de entradas. Todas as funções devolvem o valor
 * normalizado ou null quando a entrada é inválida, para que web e importação
 * CSV apliquem exatamente as mesmas regras.
 */

const VALOR_MAXIMO = 99999999.99;
const TAM_DESCRICAO = 90;
const TAM_CATEGORIA = 90;

/** "Entrada" | "Saída" (aceita variações de caixa e "saida" sem acento). */
function validar_tipo($raw): ?string
{
    $s = mb_strtolower(trim((string)$raw));
    if ($s === 'entrada') {
        return 'Entrada';
    }
    if ($s === 'saída' || $s === 'saida') {
        return 'Saída';
    }
    return null;
}

/**
 * Converte um valor monetário digitado para decimal "1234.56".
 * Aceita "1.234,56", "1234,56", "1234.56", "1234", "R$ 1.234,56".
 * Um ponto seguido de exatamente três dígitos ("1.250") é separador de milhar.
 * Valores zero, negativos ou acima do limite são rejeitados.
 */
function parse_valor($raw): ?string
{
    $s = trim((string)$raw);
    $s = preg_replace('/^R\$\s*/u', '', $s);
    $s = str_replace([' ', "\u{00A0}"], '', $s);
    if ($s === '') {
        return null;
    }

    if (str_contains($s, ',')) {
        if (!preg_match('/^(\d{1,3}(\.\d{3})+|\d+),\d{1,2}$|^(\d{1,3}(\.\d{3})+|\d+)$/', $s)) {
            return null;
        }
        $s = str_replace(',', '.', str_replace('.', '', $s));
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
        $s = str_replace('.', '', $s);
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $s)) {
        return null;
    }

    $n = (float)$s;
    if ($n <= 0 || $n > VALOR_MAXIMO) {
        return null;
    }
    return number_format($n, 2, '.', '');
}

/** Texto obrigatório de 1 a $max caracteres, sem caracteres de controle. */
function validar_texto($raw, int $max): ?string
{
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$raw);
    $s = trim(preg_replace('/\s+/u', ' ', $s ?? ''));
    if ($s === '' || mb_strlen($s) > $max) {
        return null;
    }
    return $s;
}

/** Data "AAAA-MM-DD" ou "DD/MM/AAAA" → "AAAA-MM-DD". */
function validar_data($raw): ?string
{
    $s = trim((string)$raw);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
        [$a, $mes, $d] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $s, $m)) {
        [$d, $mes, $a] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } else {
        return null;
    }
    if ($a < 1900 || $a > 2100 || !checkdate($mes, $d, $a)) {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $a, $mes, $d);
}

/** Mês "AAAA-MM" (input month) ou "MM/AAAA" → [ano, mes]. */
function validar_mes($raw): ?array
{
    $s = trim((string)$raw);
    if (preg_match('/^(\d{4})-(\d{2})$/', $s, $m)) {
        [$a, $mes] = [(int)$m[1], (int)$m[2]];
    } elseif (preg_match('/^(\d{1,2})\/(\d{4})$/', $s, $m)) {
        [$mes, $a] = [(int)$m[1], (int)$m[2]];
    } else {
        return null;
    }
    if ($mes < 1 || $mes > 12 || $a < 1900 || $a > 2100) {
        return null;
    }
    return [$a, $mes];
}

/** Dia de cobrança de uma recorrência: inteiro de 1 a 28. */
function validar_dia($raw): ?int
{
    $v = filter_var(trim((string)$raw), FILTER_VALIDATE_INT);
    if ($v === false || $v < 1 || $v > 28) {
        return null;
    }
    return $v;
}

function validar_username($raw): ?string
{
    $s = trim((string)$raw);
    return preg_match('/^[\p{L}\p{N}._-]{3,45}$/u', $s) ? $s : null;
}

function validar_email($raw): ?string
{
    $s = mb_strtolower(trim((string)$raw));
    if (strlen($s) > 254 || !filter_var($s, FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    return $s;
}

/** Devolve a mensagem de erro da senha, ou null se for aceitável. */
function erro_senha($senha): ?string
{
    $s = (string)$senha;
    if (mb_strlen($s) < 8) {
        return 'Use uma senha com pelo menos 8 caracteres.';
    }
    if (strlen($s) > 72) {
        return 'Use uma senha com no máximo 72 caracteres.';
    }
    return null;
}

/**
 * Valida os campos comuns (tipo, descrição, valor, categoria) de um
 * formulário. Devolve [dados, erro]. A categoria pode vir do select ou do
 * campo "nova categoria".
 */
function validar_lancamento(array $in): array
{
    $tipo = validar_tipo($in['tipo'] ?? '');
    if (!$tipo) {
        return [null, 'Escolha se é uma entrada ou uma saída.'];
    }
    $descricao = validar_texto($in['descricao'] ?? '', TAM_DESCRICAO);
    if (!$descricao) {
        return [null, 'Escreva uma descrição de até ' . TAM_DESCRICAO . ' caracteres.'];
    }
    $valor = parse_valor($in['valor'] ?? '');
    if (!$valor) {
        return [null, 'Informe um valor maior que zero, por exemplo 1.250,90.'];
    }
    $catRaw = ($in['categoria'] ?? '') === '__nova__' ? ($in['nova_categoria'] ?? '') : ($in['categoria'] ?? '');
    $categoria = validar_texto($catRaw, TAM_CATEGORIA);
    if (!$categoria) {
        return [null, 'Escolha uma categoria ou crie uma nova.'];
    }
    return [compact('tipo', 'descricao', 'valor', 'categoria'), null];
}

/**
 * Valida dia, início e término de uma recorrência.
 * Devolve [['dia_transacao','data_inicio','data_termino'], erro].
 */
function validar_periodo_recorrente($diaRaw, $inicioRaw, $terminoRaw): array
{
    $dia = validar_dia($diaRaw);
    if (!$dia) {
        return [null, 'Informe o dia da cobrança, de 1 a 28.'];
    }
    $ini = validar_mes($inicioRaw);
    if (!$ini) {
        return [null, 'Informe o mês de início, por exemplo 03/2026.'];
    }
    $inicio = sprintf('%04d-%02d-%02d', $ini[0], $ini[1], $dia);

    $termino = null;
    if (trim((string)$terminoRaw) !== '') {
        $fim = validar_mes($terminoRaw);
        if (!$fim) {
            return [null, 'O mês de término deve estar no formato 03/2026, ou fique vazio.'];
        }
        $termino = sprintf('%04d-%02d-%02d', $fim[0], $fim[1], $dia);
        if ($termino <= $inicio) {
            return [null, 'O mês de término precisa ser depois do mês de início.'];
        }
    }
    return [['dia_transacao' => $dia, 'data_inicio' => $inicio, 'data_termino' => $termino], null];
}
