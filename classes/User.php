<?php
require_once __DIR__ . '/../config/database.php';

class User
{
    private PDO $conn;
    private array $usersColumns = [];

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function login(string $email, string $password): ?array
    {
        $sql = 'SELECT id, name, email, password, role FROM users WHERE email = :email LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function countAll(): int
    {
        $stmt = $this->conn->query('SELECT COUNT(*) AS total FROM users');
        $result = $stmt->fetch();
        return (int) $result['total'];
    }

    public function countFiltered(string $search): int
    {
        if ($search === '') {
            return $this->countAll();
        }

        $sql = 'SELECT COUNT(*) AS total FROM users 
                WHERE name LIKE :search OR email LIKE :search OR role LIKE :search';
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
            $where = ' WHERE name LIKE :search OR email LIKE :search OR role LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $sql = "SELECT id, name, email, role, created_at 
                FROM users{$where} 
                ORDER BY id DESC 
                LIMIT :offset, :limit";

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
        $selectColumns = ['id', 'name', 'email', 'role'];

        if ($this->usersHasColumn('avatar')) {
            $selectColumns[] = 'avatar';
        }

        if ($this->usersHasColumn('updated_at')) {
            $selectColumns[] = 'updated_at';
        }

        $sql = 'SELECT ' . implode(', ', $selectColumns) . ' FROM users WHERE id = :id LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function getPasswordHashById(int $id): ?string
    {
        $stmt = $this->conn->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row || empty($row['password'])) {
            return null;
        }

        return (string) $row['password'];
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        $stmt = $this->conn->prepare('UPDATE users SET password = :password WHERE id = :id');
        return $stmt->execute([
            'password' => $passwordHash,
            'id' => $id,
        ]);
    }

    public function setPasswordResetToken(string $email, string $tokenHash, string $expiresAt): bool
    {
        $stmt = $this->conn->prepare(
            'UPDATE users SET password_reset_token_hash = :token_hash, password_reset_expires_at = :expires_at WHERE email = :email'
        );

        $stmt->execute([
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'email' => $email,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getByResetTokenHash(string $tokenHash): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT id, email, password_reset_expires_at FROM users WHERE password_reset_token_hash = :token_hash LIMIT 1'
        );
        $stmt->execute(['token_hash' => $tokenHash]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function clearPasswordResetToken(int $id): bool
    {
        $stmt = $this->conn->prepare(
            'UPDATE users SET password_reset_token_hash = NULL, password_reset_expires_at = NULL WHERE id = :id'
        );

        return $stmt->execute(['id' => $id]);
    }

    public function updateProfile(int $id, string $name, string $email, string $newPassword = '', ?string $avatarPath = null): bool
    {
        $current = $this->getById($id);

        if (!$current) {
            return false;
        }

        $fields = [];
        $params = ['id' => $id];

        if ($current['name'] !== $name) {
            $fields[] = 'name = :name';
            $params['name'] = $name;
        }

        if ($current['email'] !== $email) {
            $fields[] = 'email = :email';
            $params['email'] = $email;
        }

        if ($newPassword !== '') {
            $fields[] = 'password = :password';
            $params['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        if ($avatarPath !== null && $this->usersHasColumn('avatar')) {
            $currentAvatar = $current['avatar'] ?? null;

            if ($currentAvatar !== $avatarPath) {
                $fields[] = 'avatar = :avatar';
                $params['avatar'] = $avatarPath;
            }
        }

        if ($fields === []) {
            return true;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($params);
    }

    public function supportsAvatar(): bool
    {
        return $this->usersHasColumn('avatar');
    }

    public function supportsUpdatedAt(): bool
    {
        return $this->usersHasColumn('updated_at');
    }

    private function usersHasColumn(string $column): bool
    {
        if (isset($this->usersColumns[$column])) {
            return $this->usersColumns[$column];
        }

        $sql = "SELECT COUNT(*) AS total
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'users'
                  AND COLUMN_NAME = :column";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['column' => $column]);
        $result = $stmt->fetch();

        $exists = ((int) $result['total']) > 0;
        $this->usersColumns[$column] = $exists;

        return $exists;
    }

    public function create(array $data): bool
    {
        $sql = 'INSERT INTO users (name, email, password, role) 
                VALUES (:name, :email, :password, :role)';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'],
        ]);
    }

    public function update(int $id, array $data): bool
    {
        if (!empty($data['password'])) {
            $sql = 'UPDATE users 
                    SET name = :name, email = :email, role = :role, password = :password 
                    WHERE id = :id';

            $stmt = $this->conn->prepare($sql);

            return $stmt->execute([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'id' => $id,
            ]);
        }

        $sql = 'UPDATE users SET name = :name, email = :email, role = :role WHERE id = :id';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}