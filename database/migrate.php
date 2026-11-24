<?php
// CLI only: creates a clean schema or upgrades an existing main/OOP database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../configs/configs.php';

$name = getenv('DB_NAME') ?: 'lost_and_found';
if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) { throw new RuntimeException('Invalid database name.'); }
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
$pdo->exec("USE `$name`");
$lockName = 'lost_found_migration_' . $name;
$lock = $pdo->prepare('SELECT GET_LOCK(?, 10)');
$lock->execute([$lockName]);
if ((int) $lock->fetchColumn() !== 1) { throw new RuntimeException('Another migration is running.'); }
try {
    $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $hasColumn = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
        $stmt->execute([$table, $column]);
        return (bool) $stmt->fetchColumn();
    };
    foreach ([['users', 'profile_image', 'VARCHAR(255) NULL'],
        ['users', 'isAdmin', 'TINYINT(1) NOT NULL DEFAULT 0'],
        ['users', 'isActive', 'TINYINT(1) NOT NULL DEFAULT 1'],
        ['images', 'image_count', 'INT UNSIGNED NOT NULL DEFAULT 0'],
        ['reports', 'image_id', 'INT NULL']] as [$table, $column, $definition]) {
        if (!$hasColumn($table, $column)) { $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition"); }
    }
    $hashIndex = $pdo->query("SELECT COUNT(*) FROM (SELECT index_name FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'images' AND non_unique = 0 GROUP BY index_name HAVING COUNT(*) = 1 AND MAX(column_name) = 'sha256') AS unique_hash")->fetchColumn();
    if (!$hashIndex) { $pdo->exec('ALTER TABLE images ADD UNIQUE KEY images_sha256_unique (sha256)'); }
    $pdo->exec("ALTER TABLE reports MODIFY status ENUM('pending','approved','rejected','claimed') NOT NULL DEFAULT 'pending'");

    // Copy legacy images under MIME-derived extensions; preserve the originals.
    $copyImage = static function (string $source, string $directory): ?array {
        if (!is_file($source)) { return null; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($source);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime]) || !@getimagesize($source)) { return null; }
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) { throw new RuntimeException('Could not create upload directory.'); }
        $hash = hash_file('sha256', $source);
        $filename = $hash . '.' . $extensions[$mime];
        if (!is_file($directory . $filename) && !copy($source, $directory . $filename)) { throw new RuntimeException('Could not copy legacy image.'); }
        return [$hash, $filename];
    };
    if ($hasColumn('reports', 'image')) {
        $rows = $pdo->query("SELECT id, image FROM reports WHERE image_id IS NULL AND image IS NOT NULL AND image <> ''")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $copied = $copyImage(__DIR__ . '/../uploads/' . basename($row['image']), IMAGE_UPLOAD_DIR);
            if (!$copied) { fwrite(STDERR, "Legacy report image unavailable for report {$row['id']}; original reference preserved.\n"); continue; }
            [$hash, $filename] = $copied;
            $stmt = $pdo->prepare('INSERT INTO images (sha256, filename, image_count) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
            $stmt->execute([$hash, $filename]);
            $imageId = (int) $pdo->lastInsertId();
            $pdo->prepare('UPDATE reports SET image_id = ? WHERE id = ?')->execute([$imageId, $row['id']]);
        }
    }
    foreach ($pdo->query("SELECT id, profile_image FROM users WHERE profile_image IS NOT NULL AND profile_image <> ''")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (is_file(__DIR__ . '/../public/uploads/profiles/' . basename($row['profile_image']))) { continue; }
        $copied = $copyImage(__DIR__ . '/../uploads/profiles/' . basename($row['profile_image']), __DIR__ . '/../public/uploads/profiles/');
        if ($copied) { $pdo->prepare('UPDATE users SET profile_image = ? WHERE id = ?')->execute([$copied[1], $row['id']]); }
    }
    $pdo->exec('UPDATE images i LEFT JOIN (SELECT image_id, COUNT(*) AS total FROM reports WHERE image_id IS NOT NULL GROUP BY image_id) r ON r.image_id = i.id SET i.image_count = COALESCE(r.total, 0)');
    if (!(int) $pdo->query('SELECT COUNT(*) FROM category')->fetchColumn()) {
        $stmt = $pdo->prepare('INSERT INTO category (categoryName) VALUES (?)');
        foreach (['Electronics', 'Wallets', 'Keys', 'Documents', 'Bags', 'Clothes', 'Other'] as $category) { $stmt->execute([$category]); }
    }
    echo "Database $name migrated successfully.\n";
} finally {
    $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
}
