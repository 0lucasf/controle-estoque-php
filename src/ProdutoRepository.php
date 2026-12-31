<?php

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Acesso aos dados da tabela "produtos".
 *
 * Todas as consultas usam prepared statements com parâmetros
 * nomeados, nunca concatenação de strings.
 */
class ProdutoRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /** Lista produtos, com busca opcional por nome ou SKU. */
    public function all(string $search = ''): array
    {
        if ($search !== '') {
            // Parâmetros com nomes diferentes: com prepared statements
            // nativos, o PDO não aceita reusar o mesmo nome duas vezes.
            $stmt = $this->db->prepare(
                'SELECT * FROM produtos
                  WHERE nome LIKE :term_nome OR sku LIKE :term_sku
                  ORDER BY nome'
            );
            $termo = '%' . escaparLike($search) . '%';
            $stmt->execute([
                'term_nome' => $termo,
                'term_sku'  => $termo,
            ]);
            return $stmt->fetchAll();
        }

        return $this->db
            ->query('SELECT * FROM produtos ORDER BY nome')
            ->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM produtos WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $produto = $stmt->fetch();
        return $produto === false ? null : $produto;
    }

    /**
     * Cadastra o produto. Quantidade inicial maior que zero entra como
     * movimentação de entrada do usuário, na mesma transação: saldo
     * sem origem no histórico não dá para auditar depois.
     */
    public function create(array $data, ?int $usuarioId = null): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO produtos (nome, sku, categoria, preco, quantidade, estoque_minimo)
                 VALUES (:nome, :sku, :categoria, :preco, :quantidade, :estoque_minimo)'
            );
            $stmt->execute($data);
            $id = (int) $this->db->lastInsertId();

            if ((int) $data['quantidade'] > 0 && $usuarioId !== null) {
                $stmt = $this->db->prepare(
                    "INSERT INTO movimentacoes
                        (produto_id, usuario_id, tipo, quantidade, observacao)
                     VALUES (:produto_id, :usuario_id, 'entrada', :quantidade,
                             'Saldo inicial no cadastro')"
                );
                $stmt->execute([
                    'produto_id' => $id,
                    'usuario_id' => $usuarioId,
                    'quantidade' => (int) $data['quantidade'],
                ]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE produtos
                SET nome = :nome, sku = :sku, categoria = :categoria,
                    preco = :preco, estoque_minimo = :estoque_minimo
              WHERE id = :id'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    /**
     * Exclui só produto sem movimentação. Com histórico, excluir
     * apagaria junto a trilha de quem mexeu no estoque (a FK é
     * CASCADE), então recusa e explica. Devolve erro ou null.
     */
    public function delete(int $id): ?string
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM movimentacoes WHERE produto_id = :id'
            );
            $stmt->execute(['id' => $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return 'Produto com movimentações não pode ser excluído, '
                     . 'para o histórico do estoque não sumir junto.';
            }
            $stmt = $this->db->prepare('DELETE FROM produtos WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $this->db->commit();
            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Produtos com quantidade igual ou abaixo do estoque mínimo. */
    public function lowStock(): array
    {
        return $this->db
            ->query(
                'SELECT * FROM produtos
                  WHERE quantidade <= estoque_minimo
                  ORDER BY quantidade ASC'
            )
            ->fetchAll();
    }

    /** Números resumidos para o dashboard. */
    public function summary(): array
    {
        $row = $this->db->query(
            'SELECT COUNT(*)                              AS total_produtos,
                    COALESCE(SUM(quantidade), 0)          AS total_itens,
                    COALESCE(SUM(quantidade * preco), 0)  AS valor_estoque,
                    SUM(quantidade <= estoque_minimo)     AS estoque_baixo
               FROM produtos'
        )->fetch();

        return [
            'total_produtos' => (int) $row['total_produtos'],
            'total_itens'    => (int) $row['total_itens'],
            'valor_estoque'  => (float) $row['valor_estoque'],
            'estoque_baixo'  => (int) $row['estoque_baixo'],
        ];
    }
}
