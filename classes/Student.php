<?php
require_once __DIR__ . '/../config/database.php';

class Student
{
    private PDO $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function countAll(): int
    {
        $stmt = $this->conn->query('SELECT COUNT(*) AS total FROM students');
        $result = $stmt->fetch();
        return (int) $result['total'];
    }

    public function countFiltered(string $search): int
    {
        if ($search === '') {
            return $this->countAll();
        }

        $sql = 'SELECT COUNT(*) AS total FROM students WHERE student_code LIKE :search OR name LIKE :search OR email LIKE :search';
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
            $where = ' WHERE student_code LIKE :search OR name LIKE :search OR email LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $sql = "SELECT id, student_code, name, email, phone, created_at FROM students{$where} ORDER BY id DESC LIMIT :offset, :limit";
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
        $stmt = $this->conn->prepare('SELECT id, student_code, name, email, phone FROM students WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $sql = 'INSERT INTO students (student_code, name, email, phone) VALUES (:student_code, :name, :email, :phone)';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'student_code' => $data['student_code'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE students SET student_code = :student_code, name = :name, email = :email, phone = :phone WHERE id = :id';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'student_code' => $data['student_code'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM students WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
