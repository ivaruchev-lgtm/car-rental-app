<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbName = 'car_rental';

$conn = new mysqli($host, $user, $pass, $dbName);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Ошибка подключения к MySQL: " . $conn->connect_error);
}

$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

$sqlScript = "-- Резервная копия БД `$dbName` от " . date('Y-m-d H:i:s') . "\n";
$sqlScript .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) {
    $tables[] = $row[0];
}

foreach ($tables as $table) {
    $createRes = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row();
    $sqlScript .= "-- Таблица `$table`\n";
    $sqlScript .= "DROP TABLE IF EXISTS `$table`;\n" . $createRes[1] . ";\n\n";

    $rows = $conn->query("SELECT * FROM `$table`");
    while ($row = $rows->fetch_assoc()) {
        $vals = array_map(function($val) use ($conn) {
            return $val === null ? "NULL" : "'" . $conn->real_escape_string((string)$val) . "'";
        }, array_values($row));
        $sqlScript .= "INSERT INTO `$table` VALUES (" . implode(", ", $vals) . ");\n";
    }
    $sqlScript .= "\n";
}

// Выгружаем хранимые процедуры
$procs = $conn->query("SHOW PROCEDURE STATUS WHERE Db = '" . $conn->real_escape_string($dbName) . "'");
if ($procs && $procs->num_rows > 0) {
    $sqlScript .= "-- Хранимые процедуры\nDELIMITER //\n";
    while ($p = $procs->fetch_assoc()) {
        $pName = $conn->real_escape_string($p['Name']);
        $createP = $conn->query("SHOW CREATE PROCEDURE `$pName`")->fetch_assoc();
        $sqlScript .= "DROP PROCEDURE IF EXISTS `$pName`//\n" . $createP['Create Procedure'] . "//\n\n";
    }
    $sqlScript .= "DELIMITER ;\n\n";
}

// Выгружаем триггеры
$trigs = $conn->query("SHOW TRIGGERS FROM `$dbName`");
if ($trigs && $trigs->num_rows > 0) {
    $sqlScript .= "-- Триггеры\nDELIMITER //\n";
    while ($t = $trigs->fetch_assoc()) {
        $tName = $conn->real_escape_string($t['Trigger']);
        $createT = $conn->query("SHOW CREATE TRIGGER `$tName`")->fetch_assoc();
        $sqlScript .= "DROP TRIGGER IF EXISTS `$tName`//\n" . $createT['SQL Original Statement'] . "//\n\n";
    }
    $sqlScript .= "DELIMITER ;\n\n";
}

$sqlScript .= "SET FOREIGN_KEY_CHECKS=1;\n";

$fileName = $backupDir . '/backup_' . $dbName . '_' . date('Y-m-d_H-i-s') . '.sql';
file_put_contents($fileName, $sqlScript);

$files = glob($backupDir . '/*.sql');
rsort($files);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Резервное копирование БД</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 28px; color: #0f172a; }
        .box { max-width: 680px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 16px rgba(15,23,42,0.08); }
        .ok { background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; }
        a.btn { display: inline-block; margin-top: 14px; background: #2563eb; color: #fff; text-decoration: none; padding: 9px 15px; border-radius: 6px; }
        ul { padding-left: 20px; }
        li { margin-bottom: 6px; }
    </style>
</head>
<body>
<div class="box">
    <h2>Резервное копирование базы данных</h2>
    <div class="ok">
        Создан новый дамп: <strong><?= htmlspecialchars(basename($fileName)) ?></strong>
    </div>
    <h3>Последние резервные копии в папке <code>backups/</code>:</h3>
    <ul>
        <?php foreach (array_slice($files, 0, 10) as $f): ?>
            <li><?= htmlspecialchars(basename($f)) ?> (<?= round(filesize($f) / 1024, 1) ?> КБ)</li>
        <?php endforeach; ?>
    </ul>
    <a class="btn" href="index.php">Вернуться к выбору авто</a>
    <a class="btn" style="background:#475569;margin-left:8px;" href="backup.php">Создать ещё копию</a>
</div>
</body>
</html>