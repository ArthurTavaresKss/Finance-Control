<?php
/**
 * Cria (ou recria) um usuário de demonstração com dados de exemplo.
 * Só roda pela linha de comando; nunca fica acessível pela web.
 *
 *   php tools/criar_usuario_teste.php [email] [senha]
 *
 * No Docker:
 *   sudo -u financecontrol docker exec finance-app php /var/www/html/tools/criar_usuario_teste.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';

$email = $argv[1] ?? 'teste@financecontrol.local';
$senha = $argv[2] ?? 'Teste@2026';
$username = 'teste';

$existente = getUserByEmail($pdo, $email);
if ($existente) {
    deleteUser($pdo, (int)$existente['id']);
}
$id = insertUser($pdo, $username, $email, password_hash($senha, PASSWORD_DEFAULT));

$hoje = new DateTimeImmutable('first day of this month');
$dados = [
    // [meses atrás, dia, tipo, descrição, valor, categoria]
    [0, 3, 'Saída', 'Mercado da semana', '412.37', 'Alimentação'],
    [0, 5, 'Saída', 'Farmácia', '86.90', 'Saúde'],
    [0, 7, 'Entrada', 'Freela de design', '1800.00', 'Trabalho extra'],
    [0, 9, 'Saída', 'Jantar com amigos', '164.50', 'Lazer'],
    [0, 12, 'Saída', 'Combustível', '250.00', 'Transporte'],
    [0, 15, 'Saída', 'Livraria', '79.90', 'Educação'],
    [1, 4, 'Saída', 'Mercado do mês', '980.15', 'Alimentação'],
    [1, 10, 'Saída', 'Conserto da bicicleta', '320.00', 'Transporte'],
    [1, 18, 'Entrada', 'Venda de monitor usado', '650.00', 'Vendas'],
    [1, 22, 'Saída', 'Cinema', '58.00', 'Lazer'],
    [2, 6, 'Saída', 'Mercado do mês', '1012.40', 'Alimentação'],
    [2, 14, 'Saída', 'Presente de aniversário', '210.00', 'Presentes'],
    [2, 20, 'Saída', 'Consulta médica', '350.00', 'Saúde'],
];
foreach ($dados as [$atras, $dia, $tipo, $desc, $valor, $cat]) {
    $data = $hoje->modify("-$atras month")->setDate(
        (int)$hoje->modify("-$atras month")->format('Y'),
        (int)$hoje->modify("-$atras month")->format('n'),
        $dia
    );
    insertTransacao($pdo, $id, [
        'tipo' => $tipo, 'descricao' => $desc, 'valor' => $valor, 'categoria' => $cat,
        'data_transacao' => $data->format('Y-m-d'),
    ]);
}

$inicio = $hoje->modify('-5 month')->format('Y-m');
foreach ([
    ['Entrada', 'Salário', '6500.00', 'Salário', 5],
    ['Saída', 'Aluguel', '1850.00', 'Moradia', 10],
    ['Saída', 'Internet', '119.90', 'Moradia', 15],
    ['Saída', 'Streaming', '44.90', 'Assinaturas', 20],
    ['Saída', 'Academia', '99.00', 'Saúde', 8],
] as [$tipo, $desc, $valor, $cat, $dia]) {
    [$ano, $mes] = array_map('intval', explode('-', $inicio));
    insertRecorrente($pdo, $id, [
        'tipo' => $tipo, 'descricao' => $desc, 'valor' => $valor, 'categoria' => $cat,
        'dia_transacao' => $dia, 'data_inicio' => sprintf('%04d-%02d-%02d', $ano, $mes, $dia), 'data_termino' => null,
    ]);
}

foreach ([
    ['Saída', 'Mercado', '400.00', 'Alimentação'],
    ['Saída', 'Combustível', '250.00', 'Transporte'],
    ['Saída', 'Padaria', '25.00', 'Alimentação'],
] as [$tipo, $desc, $valor, $cat]) {
    insertPredefinicao($pdo, $id, ['tipo' => $tipo, 'descricao' => $desc, 'valor' => $valor, 'categoria' => $cat]);
}

echo "Usuário de teste pronto.\n  E-mail: $email\n  Senha:  $senha\n";
