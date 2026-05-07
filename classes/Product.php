<?php
require_once __DIR__ . '/../config/database.php';

class Product
{
    private PDO $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function countAll(): int
    {
        $stmt = $this->conn->query('SELECT COUNT(*) AS total FROM products');
        $result = $stmt->fetch();
        return (int) $result['total'];
    }

    public function countFiltered(string $search): int
    {
        if ($search === '') {
            return $this->countAll();
        }

        $sql = 'SELECT COUNT(*) AS total FROM products WHERE name LIKE :search OR sku LIKE :search';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['search' => '%' . $search . '%']);
        $result = $stmt->fetch();

        return (int) $result['total'];
    }

    public function getAll(string $search, int $page, int $limit): array
    {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = '';

        if ($search !== '') {
            $where = ' WHERE name LIKE :search OR sku LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $sql = "SELECT id, name, sku, price, stock, created_at FROM products{$where} ORDER BY id DESC LIMIT :offset, :limit";
        $stmt = $this->conn->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->conn->prepare('SELECT id, name, sku, price, stock FROM products WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $sql = 'INSERT INTO products (name, sku, price, stock) VALUES (:name, :sku, :price, :stock)';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'name' => $data['name'],
            'sku' => $data['sku'],
            'price' => $data['price'],
            'stock' => $data['stock'],
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE products SET name = :name, sku = :sku, price = :price, stock = :stock WHERE id = :id';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'name' => $data['name'],
            'sku' => $data['sku'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM products WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
