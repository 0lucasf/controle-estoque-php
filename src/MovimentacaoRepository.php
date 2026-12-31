<?php

require_once __DIR__ . '/Database.php';

/**
 * Registro de entradas e saídas de estoque.
 *
 * A movimentação e o ajuste da quantidade do produto acontecem
 * dentro de uma transação: ou os dois são gravados, ou nenhum.
 */
class MovimentacaoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Registra uma entrada ou saída e atualiza o saldo do produto.
     *
     * @throws InvalidArgumentException se a saída for maior que o saldo.
     */
    public function register(int $produtoId, int $usuarioId, string $tipo, int $quantidade, ?string $observacao): void
    {
        if (!in_array($tipo, ['entrada', 'saida'], true)) {
            throw new InvalidArgumentException('Tipo de movimentação inválido.');
        }
        if ($quantidade <= 0) {
            throw new InvalidArgumentException('A quantidade deve ser maior que zero.');
        }

        $this->db->beginTransaction();
        try {
            // Trava a linha do produto até o fim da transação para
            // evitar saldo errado com acessos simultâneos.
            $stmt = $this->db->prepare(
                'SELECT quantidade FROM produtos WHERE id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $produtoId]);
            $produto = $stmt->fetch();

            if (!$produto) {
                throw new InvalidArgumentException('Produto não encontrado.');
            }

            $saldoAtual = (int) $produto['quantidade'];
            $novoSaldo = $tipo === 'entrada'
                ? $saldoAtual + $quantidade
                : $saldoAtual - $quantidade;

            if ($novoSaldo < 0) {
                throw new InvalidArgumentException(
                    'Saldo insuficiente: há apenas ' . $saldoAtual . ' unidade(s) em estoque.'
                );
            }

            $stmt = $this->db->prepare(
                'INSERT INTO movimentacoes (produto_id, usuario_id, tipo, quantidade, observacao)
                 VALUES (:produto_id, :usuario_id, :tipo, :quantidade, :observacao)'
            );
            $stmt->execute([
                'produto_id' => $produtoId,
                'usuario_id' => $usuarioId,
                'tipo'       => $tipo,
                'quantidade' => $quantidade,
                'observacao' => $observacao,
            ]);

            $stmt = $this->db->prepare(
                'UPDATE produtos SET quantidade = :quantidade WHERE id = :id'
            );
            $stmt->execute(['quantidade' => $novoSaldo, 'id' => $produtoId]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Últimas movimentações, com nome do produto e do usuário. */
    public function recent(int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, p.nome AS produto_nome, u.nome AS usuario_nome
               FROM movimentacoes m
               JOIN produtos p ON p.id = m.produto_id
               JOIN usuarios u ON u.id = m.usuario_id
              ORDER BY m.criado_em DESC, m.id DESC
              LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Totais de entradas e saídas dos últimos 30 dias (relatório). */
    public function last30DaysTotals(): array
    {
        $rows = $this->db->query(
            "SELECT tipo, COUNT(*) AS registros, COALESCE(SUM(quantidade), 0) AS itens
               FROM movimentacoes
              WHERE criado_em >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              GROUP BY tipo"
        )->fetchAll();

        $totals = [
            'entrada' => ['registros' => 0, 'itens' => 0],
            'saida'   => ['registros' => 0, 'itens' => 0],
        ];
        foreach ($rows as $row) {
            $totals[$row['tipo']] = [
                'registros' => (int) $row['registros'],
                'itens'     => (int) $row['itens'],
            ];
        }
        return $totals;
    }
}
