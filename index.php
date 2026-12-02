<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$pdo = new PDO("mysql:host=localhost;dbname=car_rental;charset=utf8mb4", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

$message = '';
$error = '';
$revenueResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'rent_car') {
            $carId = (int)($_POST['car_id'] ?? 0);
            $startDate = $_POST['start_date'] ?? date('Y-m-d');
            $endDate = $_POST['end_date'] ?? date('Y-m-d', strtotime('+1 day'));

            $stmt = $pdo->prepare("CALL sp_create_rental(?, ?, ?, ?)");
            $stmt->execute([(int)$_SESSION['user_id'], $carId, $startDate, $endDate]);
            $stmt->closeCursor();
            $message = "Аренда успешно оформлена! Статус авто и стоимость рассчитаны автоматически.";
        } elseif ($action === 'complete_rental') {
            $rentalId = (int)($_POST['rental_id'] ?? 0);

            $stmt = $pdo->prepare("CALL sp_complete_rental(?)");
            $stmt->execute([$rentalId]);
            $stmt->closeCursor();
            $message = "Аренда #$rentalId завершена, автомобиль снова доступен.";
        } elseif ($action === 'calc_revenue') {
            $fromDate = $_POST['from_date'] ?? date('Y-m-01');
            $toDate = $_POST['to_date'] ?? date('Y-m-t');

            $pdo->prepare("CALL sp_get_revenue(?, ?, @total)")->execute([$fromDate, $toDate]);
            $rev = $pdo->query("SELECT @total AS total")->fetch(PDO::FETCH_ASSOC);
            $revenueResult = [
                'from'  => $fromDate,
                'to'    => $toDate,
                'total' => (float)($rev['total'] ?? 0),
            ];
        }
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (preg_match('/1644\s+(.*)$/s', $msg, $m)) {
            $error = $m[1];
        } else {
            $error = $msg;
        }
    }
}

$cars = $pdo->query("SELECT * FROM cars ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

$rentals = $pdo->query("
    SELECT r.*, c.brand, c.model, c.plate_number, u.full_name
    FROM rentals r
    JOIN cars c ON c.id = r.car_id
    JOIN users u ON u.id = r.user_id
    ORDER BY r.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = [
    'available'   => ['Доступна', 'badge-ok'],
    'rented'      => ['В аренде', 'badge-busy'],
    'maintenance' => ['На обслуживании', 'badge-maint'],
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Аренда авто — Каталог</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f1f5f9; margin: 0; color: #0f172a; }
        header { background: #1e293b; color: #fff; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .nav-links a { color: #e2e8f0; text-decoration: none; margin-left: 14px; background: #334155; padding: 7px 12px; border-radius: 6px; font-size: 14px; }
        .nav-links a:hover { background: #475569; }
        .container { max-width: 1060px; margin: 24px auto; padding: 0 18px; }
        .msg { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .err { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        h2 { margin: 20px 0 12px; font-size: 20px; }
        .cars-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
        .car-card { background: #fff; border-radius: 10px; padding: 18px; box-shadow: 0 2px 10px rgba(15,23,42,0.06); display: flex; flex-direction: column; justify-content: space-between; }
        .car-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .car-title { font-size: 18px; font-weight: 700; margin: 0; }
        .plate { color: #64748b; font-size: 13px; margin-top: 4px; }
        .price { font-size: 17px; font-weight: 700; color: #2563eb; margin: 12px 0; }
        .badge { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .badge-ok { background: #dcfce7; color: #166534; }
        .badge-busy { background: #fee2e2; color: #991b1b; }
        .badge-maint { background: #fef3c7; color: #92400e; }
        .rent-form { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 10px; }
        .rent-form label { font-size: 12px; color: #475569; display: block; margin-bottom: 3px; }
        .rent-form input[type="date"] { width: 100%; padding: 6px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        button { background: #2563eb; color: #fff; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 14px; }
        button:hover { background: #1d4ed8; }
        button:disabled { background: #94a3b8; cursor: not-allowed; }
        .rent-btn { grid-column: span 2; margin-top: 4px; }
        .panel { background: #fff; border-radius: 10px; padding: 18px; box-shadow: 0 2px 10px rgba(15,23,42,0.06); margin-top: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; color: #334155; }
        .rev-form { display: flex; gap: 12px; align-items: end; flex-wrap: wrap; }
        .rev-form input { padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px; }
    </style>
</head>
<body>

<header>
    <div>
        <strong>Аренда авто</strong> — <?= htmlspecialchars($_SESSION['user_name']) ?> (<?= htmlspecialchars($_SESSION['user_role']) ?>)
    </div>
    <div class="nav-links">
        <a href="backup.php">Создать бэкап БД</a>
        <a href="index.php?logout=1">Выйти</a>
    </div>
</header>

<div class="container">
    <?php if ($message): ?>
        <div class="msg ok"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="msg err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <h2>Выбор автомобиля</h2>
    <div class="cars-grid">
        <?php foreach ($cars as $car):
            $st = $car['status'];
            [$stText, $stClass] = $statusLabels[$st] ?? [$st, 'badge-maint'];
            $isAvailable = ($st === 'available');
        ?>
            <div class="car-card">
                <div>
                    <div class="car-top">
                        <div>
                            <h3 class="car-title"><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></h3>
                            <div class="plate">Госномер: <?= htmlspecialchars($car['plate_number']) ?></div>
                        </div>
                        <span class="badge <?= $stClass ?>"><?= $stText ?></span>
                    </div>
                    <div class="price"><?= number_format((float)$car['daily_rate'], 0, ',', ' ') ?> ₽ / сутки</div>
                </div>

                <?php if ($isAvailable): ?>
                    <form method="POST" class="rent-form">
                        <input type="hidden" name="action" value="rent_car">
                        <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                        <div>
                            <label>Дата начала</label>
                            <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div>
                            <label>Дата окончания</label>
                            <input type="date" name="end_date" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
                        </div>
                        <button type="submit" class="rent-btn">Арендовать</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="rent-btn" style="width:100%;margin-top:10px;" disabled>Недоступна для аренды</button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <h2>Заказы на аренду</h2>
    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Автомобиль</th>
                    <th>Клиент</th>
                    <th>Период</th>
                    <th>Сумма</th>
                    <th>Статус</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rentals as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td><?= htmlspecialchars($r['brand'] . ' ' . $r['model'] . ' (' . $r['plate_number'] . ')') ?></td>
                        <td><?= htmlspecialchars($r['full_name']) ?></td>
                        <td><?= htmlspecialchars($r['start_date'] . ' — ' . $r['end_date']) ?></td>
                        <td><?= number_format((float)$r['total_price'], 0, ',', ' ') ?> ₽</td>
                        <td><?= htmlspecialchars($r['status']) ?></td>
                        <td>
                            <?php if ($r['status'] === 'active'): ?>
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="action" value="complete_rental">
                                    <input type="hidden" name="rental_id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit">Завершить</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rentals): ?>
                    <tr><td colspan="7">Заказов пока нет. Оформите первую аренду выше!</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <h2>Выручка по завершённым заказам (процедура `sp_get_revenue`)</h2>
    <div class="panel">
        <form method="POST" class="rev-form">
            <input type="hidden" name="action" value="calc_revenue">
            <div>
                <label style="display:block;font-size:12px;color:#475569;margin-bottom:3px;">С даты</label>
                <input type="date" name="from_date" value="<?= htmlspecialchars($_POST['from_date'] ?? date('Y-m-01')) ?>">
            </div>
            <div>
                <label style="display:block;font-size:12px;color:#475569;margin-bottom:3px;">По дату</label>
                <input type="date" name="to_date" value="<?= htmlspecialchars($_POST['to_date'] ?? date('Y-m-t')) ?>">
            </div>
            <button type="submit">Рассчитать выручку</button>
        </form>

        <?php if ($revenueResult !== null): ?>
            <div style="margin-top:12px;font-weight:700;color:#166534;">
                Выручка с <?= htmlspecialchars($revenueResult['from']) ?> по <?= htmlspecialchars($revenueResult['to']) ?>:
                <?= number_format($revenueResult['total'], 2, ',', ' ') ?> ₽
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>