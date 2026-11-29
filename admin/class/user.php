<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/utils.php';
class AdminUser extends AdminDatabase
{
    public function getUsers(int $limit = 10, int $page = 1)
    {
        $userId = Session::currentUser();
        

        $utils = new Utils($this->conn);
        $pagination = $utils->paginate('users', $page, $limit, 'id != ' . (int) $userId);

        $offset = $pagination['offset'];
        $limit = $pagination['limit'];

        $sql = "
        SELECT 
            users.id,
            users.username,
            users.email,
            users.isAdmin,
            users.isActive,
            COUNT(reports.id) AS reports

        FROM users

        LEFT JOIN reports
            ON users.id = reports.user_id

        WHERE users.id != ?

        GROUP BY users.id

        ORDER BY users.id DESC

        LIMIT ? OFFSET ?
    ";


        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);

        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'pagination' => $pagination
        ];
    }
    public function updateUserStatus(int $id, string $column, bool $value)
    {
        $allowed = ['isAdmin', 'isActive'];

        if (!in_array($column, $allowed, true) || $id === Session::currentUser() || $id < 1) {
            return false;
        }

        $lockName = 'lost_found_admin_role';
        $locked = false;
        try {
            if ($column === 'isAdmin') {
                $lock = $this->conn->prepare('SELECT GET_LOCK(?, 10)');
                $lock->execute([$lockName]);
                $locked = (int) $lock->fetchColumn() === 1;
                if (!$locked) {
                    return false;
                }
            }

            $stmt = $this->conn->prepare("UPDATE users SET $column = ? WHERE id = ?");
            $stmt->bindValue(1, (int) $value, PDO::PARAM_INT);
            $stmt->bindValue(2, $id, PDO::PARAM_INT);
            return $stmt->execute();
        } finally {
            if ($locked) {
                $release = $this->conn->prepare('SELECT RELEASE_LOCK(?)');
                $release->execute([$lockName]);
            }
        }
    }




}
