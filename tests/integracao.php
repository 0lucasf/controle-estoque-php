<?php
/**
 * Testes funcionais, de concorrência e de precisão contra um
 * MariaDB/MySQL real e descartável, com database.sql importado.
 *
 * Uso:
 *   TEST_DSN='mysql:host=127.0.0.1;dbname=controle_estoque;charset=utf8mb4' \
 *   TEST_USER=root TEST_PASS=root php tests/integracao.php
 *
 * Dados fictícios com SKU TESTE-*; apaga tudo no fim (direto no banco,
 * porque produto com movimentação não se exclui pela aplicação).
 */
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/ProdutoRepository.php';
require __DIR__ . '/../src/MovimentacaoRepository.php';

function conectarTeste(): PDO
{
    $dsn = getenv('TEST_DSN') ?: '';
    if ($dsn === '') {
        fwrite(STDERR, "Defina TEST_DSN (banco descartável com database.sql importado).\n");
        exit(2);
    }
    return new PDO($dsn, getenv('TEST_USER') ?: 'root', getenv('TEST_PASS') ?: '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

// Trabalhador do teste de concorrência: saída disputada entre processos.
// worker <produto_id> <usuario_id> <quantidade>
if (($argv[1] ?? '') === 'worker') {
    try {
        (new MovimentacaoRepository(conectarTeste()))
            ->register((int) $argv[2], (int) $argv[3], 'saida', (int) $argv[4], 'TESTE simultânea');
        echo "OK\n";
    } catch (Throwable $e) {
        echo 'ERRO: ' . $e->getMessage() . "\n";
    }
    exit(0);
}

$falhas = 0;
$total = 0;
function caso(string $nome, bool $ok): void
{
    global $falhas, $total;
    $total++;
    if (!$ok) {
        $falhas++;
    }
    echo ($ok ? 'ok   ' : 'FALHA') . " - $nome\n";
}

// --- Precisão monetária na leitura do formulário ----------------------
caso('valor "1.234,56" lê 1234.56', parseValorMonetario('1.234,56') === 1234.56);
caso('valor "1.234.567,89" lê 1234567.89', parseValorMonetario('1.234.567,89') === 1234567.89);
caso('valor "49,90" e "49.90" leem 49.90',
    parseValorMonetario('49,90') === 49.9 && parseValorMonetario('49.90') === 49.9);
caso('valor malformado "1.2.3,45" é recusado (antes virava 123.45)',
    parseValorMonetario('1.2.3,45') === null);
caso('valor malformado "12.34,56" é recusado', parseValorMonetario('12.34,56') === null);
caso('três casas decimais são recusadas', parseValorMonetario('1,234') === null);
caso('negativo e vazio são recusados',
    parseValorMonetario('-5,00') === null && parseValorMonetario('') === null);

$db = conectarTeste();
$produtos = new ProdutoRepository($db);
$movs = new MovimentacaoRepository($db);
$usuarioId = (int) $db->query("SELECT id FROM usuarios WHERE email = 'admin@exemplo.com'")->fetchColumn();

try {
    caso('usuário de exemplo entra com a senha documentada', (function () use ($db) {
        $hash = $db->query("SELECT senha_hash FROM usuarios WHERE email = 'admin@exemplo.com'")->fetchColumn();
        return $hash && password_verify('admin123', $hash)
            && !password_verify('errada', $hash);
    })());

    $db->exec("DELETE FROM produtos WHERE sku LIKE 'TESTE-%'");
    $id = $produtos->create([
        'nome' => 'TESTE Produto', 'sku' => 'TESTE-001', 'categoria' => 'Teste',
        'preco' => 0.10, 'quantidade' => 10, 'estoque_minimo' => 2,
    ], $usuarioId);

    $historico = $db->query(
        "SELECT tipo, quantidade, usuario_id FROM movimentacoes WHERE produto_id = $id"
    )->fetchAll();
    caso('saldo inicial vira movimentação de entrada com o usuário',
        count($historico) === 1 && $historico[0]['tipo'] === 'entrada'
        && (int) $historico[0]['quantidade'] === 10
        && (int) $historico[0]['usuario_id'] === $usuarioId);

    $movs->register($id, $usuarioId, 'saida', 4, 'TESTE venda');
    caso('saída menor que o saldo baixa o saldo',
        (int) $produtos->find($id)['quantidade'] === 6);

    $recusou = false;
    try {
        $movs->register($id, $usuarioId, 'saida', 7, 'TESTE maior que saldo');
    } catch (InvalidArgumentException) {
        $recusou = true;
    }
    caso('saída maior que o saldo é recusada e nada é gravado (rollback)',
        $recusou && (int) $produtos->find($id)['quantidade'] === 6
        && (int) $db->query("SELECT COUNT(*) FROM movimentacoes WHERE produto_id = $id")->fetchColumn() === 2);

    caso('quantidade zero/negativa e tipo inválido são recusados', (function () use ($movs, $id, $usuarioId) {
        foreach ([['saida', 0], ['entrada', -1], ['ajuste', 1]] as [$tipo, $qtd]) {
            try {
                $movs->register($id, $usuarioId, $tipo, $qtd, null);
                return false;
            } catch (InvalidArgumentException) {
            }
        }
        return true;
    })());

    caso('SKU duplicado é recusado pelo banco', (function () use ($produtos) {
        try {
            $produtos->create([
                'nome' => 'TESTE Outro', 'sku' => 'TESTE-001', 'categoria' => 'Teste',
                'preco' => 1.00, 'quantidade' => 0, 'estoque_minimo' => 0,
            ]);
            return false;
        } catch (PDOException $e) {
            return $e->getCode() === '23000';
        }
    })());

    caso('CHECK do banco recusa saldo/preço negativo direto na tabela', (function () use ($db, $id) {
        foreach (["UPDATE produtos SET quantidade = -1 WHERE id = $id",
                  "UPDATE produtos SET preco = -0.01 WHERE id = $id"] as $sql) {
            try {
                $db->exec($sql);
                return false;
            } catch (PDOException) {
            }
        }
        return true;
    })());

    caso('produto com movimentação não pode ser excluído (histórico preservado)',
        $produtos->delete($id) !== null && $produtos->find($id) !== null);

    $idSemMov = $produtos->create([
        'nome' => 'TESTE Sem movimento', 'sku' => 'TESTE-002', 'categoria' => 'Teste',
        'preco' => 5.00, 'quantidade' => 0, 'estoque_minimo' => 0,
    ], $usuarioId);
    caso('produto sem movimentação pode ser excluído',
        $produtos->delete($idSemMov) === null && $produtos->find($idSemMov) === null);

    // Precisão: 6 unidades a R$ 0,10 valem R$ 0,60 exatos no DECIMAL.
    $valor = $db->query("SELECT quantidade * preco FROM produtos WHERE id = $id")->fetchColumn();
    caso('valor em estoque é exato no DECIMAL (6 x 0.10 = 0.60)',
        number_format((float) $valor, 2, '.', '') === '0.60');

    // --- Concorrência: duas saídas de 4 disputando saldo 6 ------------
    $processos = [];
    for ($i = 0; $i < 2; $i++) {
        $proc = proc_open(
            [PHP_BINARY, __FILE__, 'worker', (string) $id, (string) $usuarioId, '4'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $processos[] = [$proc, $pipes];
    }
    $saidas = [];
    foreach ($processos as [$proc, $pipes]) {
        $saidas[] = trim(stream_get_contents($pipes[1]));
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);
    }
    caso('duas saídas simultâneas de 4 com saldo 6: só uma passa, saldo fica 2',
        count(array_filter($saidas, fn ($s) => $s === 'OK')) === 1
        && (int) $produtos->find($id)['quantidade'] === 2);
} finally {
    $db->exec("DELETE FROM produtos WHERE sku LIKE 'TESTE-%'");
}

echo "\n$total casos, $falhas falha(s)\n";
exit($falhas === 0 ? 0 : 1);
