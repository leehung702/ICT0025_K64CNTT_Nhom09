<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function splitSqlStatements(string $sql): array
{
    $statements = [];
    $start = 0;
    $quote = null;
    $lineComment = false;
    $blockComment = false;
    $length = strlen($sql);

    for ($index = 0; $index < $length; $index++) {
        $character = $sql[$index];
        $next = $index + 1 < $length ? $sql[$index + 1] : '';

        if ($lineComment) {
            if ($character === "\n") {
                $lineComment = false;
            }
            continue;
        }
        if ($blockComment) {
            if ($character === '*' && $next === '/') {
                $blockComment = false;
                $index++;
            }
            continue;
        }
        if ($quote !== null) {
            if ($character === '\\') {
                $index++;
                continue;
            }
            if ($character === $quote) {
                if ($next === $quote) {
                    $index++;
                } else {
                    $quote = null;
                }
            }
            continue;
        }
        if ($character === '#' || ($character === '-' && $next === '-' && (
            $index + 2 >= $length || ord($sql[$index + 2]) <= 32
        ))) {
            $lineComment = true;
            if ($character === '-') {
                $index++;
            }
            continue;
        }
        if ($character === '/' && $next === '*') {
            $blockComment = true;
            $index++;
            continue;
        }
        if ($character === "'" || $character === '"' || $character === '`') {
            $quote = $character;
            continue;
        }
        if ($character === ';') {
            $statements[] = substr($sql, $start, $index - $start);
            $start = $index + 1;
        }
    }

    if (trim(substr($sql, $start)) !== '') {
        $statements[] = substr($sql, $start);
    }

    return $statements;
}

function columnExists(PDO $db, string $table, string $column): bool
{
    $statement = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
    );
    $statement->execute(['table' => $table, 'column' => $column]);

    return (int)$statement->fetchColumn() > 0;
}

function indexExists(PDO $db, string $table, string $index): bool
{
    $statement = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index_name'
    );
    $statement->execute(['table' => $table, 'index_name' => $index]);

    return (int)$statement->fetchColumn() > 0;
}

try {
    $root = dirname(__DIR__);
    $config = is_file($root . '/config/config.php')
        ? $root . '/config/config.php'
        : $root . '/config/config.example.php';
    require $config;
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Cấu hình không khởi tạo kết nối PDO.');
    }

    $schemaPath = $root . '/database/schema.sql';
    $schema = file_get_contents($schemaPath);
    if ($schema === false) {
        throw new RuntimeException('Không đọc được database/schema.sql.');
    }

    $pdo->exec('SET NAMES utf8mb4');
    $createdTableDefinitions = 0;
    foreach (splitSqlStatements($schema) as $statement) {
        if (preg_match('/\bCREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\b/i', $statement, $match, PREG_OFFSET_CAPTURE)) {
            $pdo->exec(substr($statement, $match[0][1]));
            $createdTableDefinitions++;
        }
    }
    if ($createdTableDefinitions === 0) {
        throw new RuntimeException('Không tìm thấy định nghĩa CREATE TABLE trong database/schema.sql.');
    }

    $columns = [
        ['diem', 'deleted_at', 'DATETIME NULL DEFAULT NULL'],
        ['sinhvien', 'deleted_at', 'DATETIME NULL DEFAULT NULL'],
        ['sinhvien', 'mat_khau', 'VARCHAR(255) NULL DEFAULT NULL'],
        ['sinhvien', 'must_change_password', 'TINYINT(1) NOT NULL DEFAULT 1'],
        ['sinhvien', 'dien_thoai', 'VARCHAR(25) NULL DEFAULT NULL AFTER ngay_sinh'],
        ['hocphan', 'deleted_at', 'DATETIME NULL DEFAULT NULL'],
        ['lop', 'deleted_at', 'DATETIME NULL DEFAULT NULL'],
        ['diem', 'hoc_ky', 'TINYINT UNSIGNED NOT NULL DEFAULT 1'],
        ['diem', 'nam_hoc', 'VARCHAR(9) NOT NULL DEFAULT \'2025-2026\''],
        ['nguoi_dung', 'ho_ten', 'VARCHAR(120) NOT NULL DEFAULT \'Quản trị viên\''],
        ['nguoi_dung', 'so_dien_thoai', 'VARCHAR(25) NULL'],
        ['nguoi_dung', 'email', 'VARCHAR(255) NULL'],
        ['dang_ky_hocphan', 'trang_thai', 'VARCHAR(20) NOT NULL DEFAULT \'Da_duyet\''],
        ['dang_ky_hocphan', 'duyet_luc', 'DATETIME NULL DEFAULT NULL'],
        ['dang_ky_hocphan', 'ly_do_tu_choi', 'VARCHAR(255) NULL DEFAULT NULL'],
    ];
    $addedColumns = 0;
    foreach ($columns as [$table, $column, $definition]) {
        if (!columnExists($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            $addedColumns++;
        }
    }

    $scheduleClassColumn = $pdo->query(
        "SELECT IS_NULLABLE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'thoi_khoa_bieu' AND COLUMN_NAME = 'lop_id'"
    )->fetchColumn();
    if ($scheduleClassColumn === 'NO') {
        $pdo->exec('ALTER TABLE thoi_khoa_bieu MODIFY lop_id INT UNSIGNED NULL');
    }

    $indexes = [
        ['thoi_khoa_bieu', 'idx_tkb_hp_lop_nh_hk', '(hocphan_id, lop_id, nam_hoc, hoc_ky)'],
        ['sinhvien', 'idx_sv_deleted_lop', '(deleted_at, lop_id)'],
        ['hocphan', 'idx_hp_deleted', '(deleted_at)'],
        ['diem', 'idx_diem_deleted_hp_hk_nh', '(deleted_at, hocphan_id, hoc_ky, nam_hoc)'],
    ];
    $addedIndexes = 0;
    foreach ($indexes as [$table, $index, $columns]) {
        if (!indexExists($pdo, $table, $index)) {
            $pdo->exec("ALTER TABLE `$table` ADD KEY `$index` $columns");
            $addedIndexes++;
        }
    }

    $pdo->exec(
        'INSERT IGNORE INTO thong_tin_ca_nhan (user_id, ho_ten, so_dien_thoai, email)
         SELECT id, ho_ten, so_dien_thoai, email FROM nguoi_dung'
    );

    fwrite(STDOUT, "Migration completed: checked {$createdTableDefinitions} table definitions, added {$addedColumns} columns and {$addedIndexes} indexes.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
