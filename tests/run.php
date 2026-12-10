<?php
/**
 * Testes automatizados sem dependências. Rodam no auto-deploy antes de
 * qualquer migration:  php tests/run.php
 */

require __DIR__ . '/../config/version.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/validation.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/csv.php';

$falhas = 0;
$total = 0;

function igual($esperado, $obtido, string $nome): void
{
    global $falhas, $total;
    $total++;
    if ($esperado !== $obtido) {
        $falhas++;
        echo "FALHOU: $nome\n  esperado: " . var_export($esperado, true) . "\n  obtido:   " . var_export($obtido, true) . "\n";
    }
}

// --- parse_valor: formatos brasileiro e internacional
foreach ([
    '1.234,56' => '1234.56', '1234,56' => '1234.56', '1234.56' => '1234.56', '1250.50' => '1250.50',
    '1.250' => '1250.00', '1.250.000' => '1250000.00', '89,9' => '89.90', '45' => '45.00',
    'R$ 1.500,00' => '1500.00', ' 10,00 ' => '10.00', '0,01' => '0.01',
] as $in => $out) {
    igual($out, parse_valor($in), "parse_valor('$in')");
}
foreach (['', '0', '0,00', '-5', 'abc', '1,2,3', '1.25.0', '12,345', '100000000', '1e5'] as $in) {
    igual(null, parse_valor($in), "parse_valor rejeita '$in'");
}

// --- tipo
igual('Entrada', validar_tipo(' entrada '), 'tipo minúsculo');
igual('Saída', validar_tipo('SAÍDA'), 'tipo maiúsculo com acento');
igual('Saída', validar_tipo('saida'), 'tipo sem acento');
igual(null, validar_tipo('Transferência'), 'tipo inválido');

// --- datas
igual('2026-03-05', validar_data('05/03/2026'), 'data BR');
igual('2026-03-05', validar_data('2026-03-05'), 'data ISO');
igual(null, validar_data('31/02/2026'), 'data inexistente');
igual(null, validar_data('2026-3-5'), 'data mal formatada');
igual([2026, 3], validar_mes('03/2026'), 'mês BR');
igual([2026, 3], validar_mes('3/2026'), 'mês BR sem zero');
igual([2026, 3], validar_mes('2026-03'), 'mês ISO');
igual(null, validar_mes('13/2026'), 'mês 13');
igual(null, validar_dia('0'), 'dia 0');
igual(null, validar_dia(''), 'dia vazio');
igual(null, validar_dia('29'), 'dia 29');
igual(28, validar_dia('28'), 'dia 28');

// --- período de recorrência
[$p, $erro] = validar_periodo_recorrente('10', '2026-01', '');
igual(['dia_transacao' => 10, 'data_inicio' => '2026-01-10', 'data_termino' => null], $p, 'recorrência sem término');
[$p, $erro] = validar_periodo_recorrente('10', '03/2026', '02/2026');
igual(null, $p, 'término antes do início é rejeitado');
[$p, $erro] = validar_periodo_recorrente('', '03/2026', '');
igual(null, $p, 'dia vazio é rejeitado');

// --- lançamento completo e nova categoria
[$d, $erro] = validar_lancamento(['tipo' => 'Saída', 'descricao' => '  Pão  &  Cia ', 'valor' => '12,50', 'categoria' => '__nova__', 'nova_categoria' => 'Padaria & Café']);
igual(['tipo' => 'Saída', 'descricao' => 'Pão & Cia', 'valor' => '12.50', 'categoria' => 'Padaria & Café'], $d, 'lançamento com & preservado (sem escape duplo)');
[$d, $erro] = validar_lancamento(['tipo' => 'Saída', 'descricao' => 'x', 'valor' => '10', 'categoria' => '__nova__', 'nova_categoria' => '']);
igual(null, $d, 'nova categoria vazia é rejeitada');
[$d, $erro] = validar_lancamento(['tipo' => 'Saída', 'descricao' => str_repeat('a', 91), 'valor' => '10', 'categoria' => 'X']);
igual(null, $d, 'descrição longa é rejeitada');

// --- usuário e senha
igual('arthur.t', validar_username('arthur.t'), 'username válido');
igual(null, validar_username('ab'), 'username curto');
igual(null, validar_username('a b c'), 'username com espaço');
igual('nome@exemplo.com', validar_email(' Nome@Exemplo.com '), 'email normalizado');
igual(null, validar_email('nome@'), 'email inválido');
igual(null, erro_senha('12345678'), 'senha de 8 caracteres');
igual(true, erro_senha('1234567') !== null, 'senha de 7 caracteres é rejeitada');

// --- saída e CSV
igual('Lazer &amp; Cia', e('Lazer & Cia'), 'escape HTML');
igual("'=HYPERLINK(1)", csv_seguro('=HYPERLINK(1)'), 'CSV contra fórmulas');
igual('R$ 1.500,00', money(1500), 'formato de moeda');
igual('−R$ 10,50', money(-10.5), 'moeda negativa');
igual(null, calcularVariacaoPercentual(100, 0), 'variação sem base');
igual(50.0, calcularVariacaoPercentual(150, 100), 'variação de 50%');

$cab = ['Tipo', 'Descrição', 'Valor', 'Categoria'];
[$linhas, $erro] = csv_parse_conteudo("\xEF\xBB\xBFTipo;Descrição;Valor;Categoria\r\nSaída;Mercado;1.245,90;Alimentação\r\n\r\n", $cab);
igual(null, $erro, 'CSV UTF-8 com BOM e CRLF');
igual(['Saída', 'Mercado', '1.245,90', 'Alimentação'], $linhas[0]['campos'] ?? null, 'campos do CSV');
igual(2, $linhas[0]['numero'] ?? null, 'número da linha do CSV');
[$linhas, $erro] = csv_parse_conteudo(mb_convert_encoding("Tipo;Descrição;Valor;Categoria\nSaída;Pão;5,00;Padaria\n", 'Windows-1252', 'UTF-8'), $cab);
igual('Saída', $linhas[0]['campos'][0] ?? null, 'CSV em Windows-1252 (Excel)');
[$linhas, $erro] = csv_parse_conteudo("Tipo;Valor\nSaída;5\n", $cab);
igual(true, str_contains((string)$erro, 'cabeçalho'), 'cabeçalho errado é rejeitado');
[$linhas, $erro] = csv_parse_conteudo("tipo;descricao;valor;categoria;\nEntrada;Salário;5.000,00;Trabalho;\n", $cab);
igual(null, $erro, 'cabeçalho sem acento e ; final é aceito');

echo ($falhas ? "\n" : '') . ($total - $falhas) . "/$total testes passaram.\n";
exit($falhas ? 1 : 0);
