<?php require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/utils.php';
class AdminReport extends AdminDatabase
{
    public function findReport(int $id): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                reports.*, images.filename AS image,
                users.id AS user_id,
                users.username,
                users.email,
                users.profile_image,
                users.isAdmin,
                users.isActive,
                users.created_at AS user_created_at,
                category.categoryName
            FROM reports
            LEFT JOIN images ON reports.image_id = images.id
            LEFT JOIN users
                ON reports.user_id = users.id
            LEFT JOIN category
                ON reports.category_id = category.id
            WHERE reports.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        return $report ?: null;
    }

    public function RecentReports(int $limit = 5)
    {
        $limit = max(1, min(100, $limit));
        $sql = "
            SELECT reports.*, images.filename AS image, users.username,category.categoryName
            FROM reports
            LEFT JOIN images ON reports.image_id = images.id
            LEFT JOIN users
                ON reports.user_id = users.id
            LEFT JOIN category on reports.category_id=category.id
            WHERE reports.created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
            ORDER BY reports.created_at DESC
            LIMIT $limit
        ";
        $query = $this->conn->query($sql);
        return $query->fetchAll();
    }
        public function fetchReports(
    int $limit = 5,
    int $page = 1,
    string $status = "",
    string $type = ""
) {
    $limit = max(1, min(100, $limit));
    $conditions = [];
    $params = [];

    // Build WHERE conditions dynamically
    if (!empty($status)) {
        if ($status === 'claimed') {
            // Older databases may store this state as `claim`.
            $conditions[] = "reports.status IN ('claimed', 'claim')";
        } else {
            $conditions[] = "reports.status = :status";
            $params[':status'] = $status;
        }
    }

    if (!empty($type)) {
        $conditions[] = "reports.report_type = :type";
        $params[':type'] = $type;
    }

    $whereClause = "";

    if (!empty($conditions)) {
        $whereClause = "WHERE " . implode(" AND ", $conditions);
    }

    // Count total records
    $countSql = "
        SELECT COUNT(*) as total
        FROM reports
        $whereClause
    ";

    $countStmt = $this->conn->prepare($countSql);

    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }

    $countStmt->execute();

    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Pagination calculations
    $totalPages = max(1, (int) ceil($totalRecords / $limit));
    $page = max(1, min($page, $totalPages));

    $offset = ($page - 1) * $limit;

    // Main query
    $sql = "
        SELECT
            reports.*, images.filename AS image,
            users.username,
            category.categoryName
        FROM reports
        LEFT JOIN images ON reports.image_id = images.id
        LEFT JOIN users
            ON reports.user_id = users.id
        LEFT JOIN category
            ON reports.category_id = category.id
        $whereClause
        ORDER BY reports.created_at DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $this->conn->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    return [
        'reports' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'totalRecords' => $totalRecords,
            'totalPages' => $totalPages,
            'offset' => $offset
        ]
    ];
}

    public function updateStatus(int $id, string $status)
    {
        $allowedStatuses = ['pending', 'approved', 'rejected', 'claimed'];

        if (!in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $currentStmt = $this->conn->prepare(
            "SELECT status FROM reports WHERE id = ? LIMIT 1"
        );
        $currentStmt->execute([$id]);
        $current = $currentStmt->fetchColumn();

        if (!$current) {
            return false;
        }

        $currentState = $current === 'claim' ? 'claimed' : $current;
        $allowedTransitions = [
            'pending' => ['approved', 'rejected'],
            'approved' => ['claimed'],
            'rejected' => [],
            'claimed' => []
        ];

        if ($currentState === $status) {
            return true;
        }

        if (!in_array($status, $allowedTransitions[$currentState] ?? [], true)) {
            return false;
        }

        $storedTarget = $status;
        if ($status === 'claimed') {
            $enumQuery = $this->conn->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reports' AND COLUMN_NAME = 'status'");
            $enumQuery->execute();
            $columnType = (string) $enumQuery->fetchColumn();
            if (preg_match("/'claim'/i", $columnType) && !preg_match("/'claimed'/i", $columnType)) {
                $storedTarget = 'claim';
            }
        }

        $stmt = $this->conn->prepare(
            "UPDATE reports SET status = ? WHERE id = ? AND status = ?"
        );

        $stmt->execute([$storedTarget, $id, $current]);
        if ($stmt->rowCount() !== 1) {
            return false;
        }

        // Some MySQL configurations coerce an unsupported ENUM value instead
        // of throwing. Confirm the requested state was actually stored.
        $savedStatus = $this->conn->prepare('SELECT status FROM reports WHERE id = ? LIMIT 1');
        $savedStatus->execute([$id]);
        $savedState = $savedStatus->fetchColumn();
        return ($savedState === 'claim' ? 'claimed' : $savedState) === $status;
    }
}
