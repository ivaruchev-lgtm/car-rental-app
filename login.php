<?php
session_start();

$pdo = new PDO("mysql:host=localhost;dbname=car_rental;charset=utf8mb4", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

function generateCaptchaPuzzle(): array {
    $animalId = random_int(0, 3);
    $pieces = range(0, 3);
    do {
        shuffle($pieces);
    } while ($pieces === range(0, 3));

    return [
        'animal_id' => $animalId,
        'pieces'    => $pieces,
        'expected'  => '0,1,2,3',
    ];
}

function getAnimalSvg(int $animalId): string {
    switch ($animalId) {
        case 0:
            // Рыжий кот
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">'
                 . '<rect width="240" height="240" fill="#FEF3C7"/>'
                 . '<circle cx="120" cy="128" r="68" fill="#F97316"/>'
                 . '<polygon points="62,82 52,26 102,64" fill="#F97316"/>'
                 . '<polygon points="178,82 188,26 138,64" fill="#F97316"/>'
                 . '<polygon points="66,76 59,38 94,64" fill="#FDBA74"/>'
                 . '<polygon points="174,76 181,38 146,64" fill="#FDBA74"/>'
                 . '<circle cx="94" cy="118" r="11" fill="#1E293B"/>'
                 . '<circle cx="146" cy="118" r="11" fill="#1E293B"/>'
                 . '<circle cx="91" cy="114" r="4" fill="#FFFFFF"/>'
                 . '<circle cx="143" cy="114" r="4" fill="#FFFFFF"/>'
                 . '<polygon points="120,132 111,144 129,144" fill="#FB7185"/>'
                 . '<path d="M104 154 Q120 166 136 154" stroke="#1E293B" stroke-width="4" fill="none" stroke-linecap="round"/>'
                 . '<line x1="45" y1="136" x2="88" y2="142" stroke="#1E293B" stroke-width="3"/>'
                 . '<line x1="45" y1="152" x2="88" y2="150" stroke="#1E293B" stroke-width="3"/>'
                 . '<line x1="195" y1="136" x2="152" y2="142" stroke="#1E293B" stroke-width="3"/>'
                 . '<line x1="195" y1="152" x2="152" y2="150" stroke="#1E293B" stroke-width="3"/>'
                 . '</svg>';
            break;

        case 1:
            // Пёсик
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">'
                 . '<rect width="240" height="240" fill="#DBEAFE"/>'
                 . '<ellipse cx="52" cy="118" rx="22" ry="44" fill="#92400E"/>'
                 . '<ellipse cx="188" cy="118" rx="22" ry="44" fill="#92400E"/>'
                 . '<circle cx="120" cy="124" r="64" fill="#D97706"/>'
                 . '<ellipse cx="120" cy="146" rx="28" ry="22" fill="#FDE68A"/>'
                 . '<circle cx="96" cy="110" r="9" fill="#0F172A"/>'
                 . '<circle cx="144" cy="110" r="9" fill="#0F172A"/>'
                 . '<circle cx="93" cy="107" r="3" fill="#FFFFFF"/>'
                 . '<circle cx="141" cy="107" r="3" fill="#FFFFFF"/>'
                 . '<ellipse cx="120" cy="136" rx="11" ry="8" fill="#0F172A"/>'
                 . '<path d="M108 154 Q120 164 132 154" stroke="#0F172A" stroke-width="3.5" fill="none" stroke-linecap="round"/>'
                 . '<path d="M113 159 Q120 176 127 159 Z" fill="#FB7185"/>'
                 . '</svg>';
            break;

        case 2:
            // Лисичка
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">'
                 . '<rect width="240" height="240" fill="#DCFCE7"/>'
                 . '<polygon points="48,108 42,24 106,74" fill="#EA580C"/>'
                 . '<polygon points="192,108 198,24 134,74" fill="#EA580C"/>'
                 . '<polygon points="45,48 42,24 64,39" fill="#1E293B"/>'
                 . '<polygon points="195,48 198,24 176,39" fill="#1E293B"/>'
                 . '<polygon points="52,126 120,188 188,126 160,76 80,76" fill="#EA580C"/>'
                 . '<polygon points="62,130 120,188 178,130 144,132 120,152 96,132" fill="#FFFBEB"/>'
                 . '<circle cx="95" cy="114" r="9" fill="#1E293B"/>'
                 . '<circle cx="145" cy="114" r="9" fill="#1E293B"/>'
                 . '<circle cx="120" cy="142" r="8" fill="#1E293B"/>'
                 . '</svg>';
            break;

        default:
            // Сова
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">'
                 . '<rect width="240" height="240" fill="#EDE9FE"/>'
                 . '<ellipse cx="120" cy="128" rx="64" ry="74" fill="#7C3AED"/>'
                 . '<ellipse cx="120" cy="152" rx="42" ry="40" fill="#DDD6FE"/>'
                 . '<circle cx="94" cy="108" r="22" fill="#FFFFFF"/>'
                 . '<circle cx="146" cy="108" r="22" fill="#FFFFFF"/>'
                 . '<circle cx="94" cy="108" r="10" fill="#1E1B4B"/>'
                 . '<circle cx="146" cy="108" r="10" fill="#1E1B4B"/>'
                 . '<circle cx="91" cy="105" r="3.5" fill="#FFFFFF"/>'
                 . '<circle cx="143" cy="105" r="3.5" fill="#FFFFFF"/>'
                 . '<polygon points="120,118 110,134 130,134" fill="#F59E0B"/>'
                 . '</svg>';
            break;
    }

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['refresh_captcha'])) {
    $_SESSION['captcha_puzzle'] = generateCaptchaPuzzle();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $placedOrder = trim($_POST['placed_order'] ?? '');
    $puzzle = $_SESSION['captcha_puzzle'] ?? generateCaptchaPuzzle();

    if ($placedOrder !== $puzzle['expected']) {
        $error = 'Капча не пройдена: соберите картинку животного в рамке справа!';
        $_SESSION['captcha_puzzle'] = generateCaptchaPuzzle();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $isValidPassword = $user && (
            password_verify($password, $user['password_hash']) ||
            ($user['login'] === 'admin' && $password === 'admin')
        );

        if ($isValidPassword) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_login'] = $user['login'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            unset($_SESSION['captcha_puzzle']);
            header('Location: index.php');
            exit;
        } else {
            $error = 'Неверный логин или пароль.';
            $_SESSION['captcha_puzzle'] = generateCaptchaPuzzle();
        }
    }
} else {
    $_SESSION['captcha_puzzle'] = generateCaptchaPuzzle();
}

$puzzle = $_SESSION['captcha_puzzle'];
$sceneUri = getAnimalSvg((int)$puzzle['animal_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Авторизация — Аренда авто</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eef2f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 24px 28px; border-radius: 12px; box-shadow: 0 8px 24px rgba(15,23,42,0.1); width: 520px; max-width: 95vw; }
        h2 { margin: 0 0 16px; text-align: center; color: #1e293b; }
        .fields-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-size: 13px; color: #475569; }
        input[type="text"], input[type="password"] { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        .captcha-panel { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; margin-bottom: 14px; }
        .captcha-title { font-weight: 600; color: #1e293b; margin-bottom: 10px; font-size: 14px; }
        .puzzle-stage { display: flex; gap: 18px; align-items: center; justify-content: space-between; flex-wrap: wrap; }
        .tray {
            width: 210px;
            display: grid;
            grid-template-columns: repeat(2, 100px);
            gap: 8px;
            min-height: 208px;
            align-content: start;
        }
        .board {
            width: 240px;
            height: 240px;
            display: grid;
            grid-template-columns: repeat(2, 120px);
            grid-template-rows: repeat(2, 120px);
            background: #cbd5e1;
            border: 3px solid #94a3b8;
            border-radius: 6px;
            box-sizing: border-box;
        }
        .slot {
            width: 120px;
            height: 120px;
            border: 1px dashed #64748b;
            box-sizing: border-box;
            position: relative;
        }
        .slot.over { background: #dbeafe; }
        .piece {
            width: 120px;
            height: 120px;
            background-image: url("<?= $sceneUri ?>");
            background-size: 240px 240px;
            border-radius: 8px;
            box-shadow: inset 0 0 0 2px rgba(255,255,255,0.65);
            cursor: grab;
            user-select: none;
        }
        .tray .piece { transform: scale(0.78); transform-origin: top left; margin-bottom: -24px; margin-right: -24px; }
        .piece.selected { outline: 3px solid #f59e0b; }
        .actions { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; gap: 10px; }
        button { padding: 10px 16px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-size: 15px; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .submit-btn { width: 100%; }
        .refresh-btn { padding: 6px 12px; font-size: 13px; background: #64748b; }
        .refresh-btn:hover { background: #475569; }
        .msg { padding: 10px; border-radius: 6px; margin-bottom: 12px; font-size: 14px; text-align: center; }
        .error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

<div class="card">
    <h2>Вход в систему</h2>

    <?php if ($error): ?>
        <div class="msg error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="authForm">
        <div class="fields-row">
            <div>
                <label>Логин (тест: admin)</label>
                <input type="text" name="login" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
            </div>
            <div>
                <label>Пароль (тест: admin)</label>
                <input type="password" name="password">
            </div>
        </div>

        <div class="captcha-panel">
            <div class="captcha-title">Соберите животное — перетащите кусочки в рамку справа:</div>
            <div class="puzzle-stage">
                <div class="tray" id="tray">
                    <?php foreach ($puzzle['pieces'] as $pIdx):
                        $col = $pIdx % 2;
                        $row = intdiv($pIdx, 2);
                        $bgX = -$col * 120;
                        $bgY = -$row * 120;
                    ?>
                        <div class="piece"
                             draggable="true"
                             data-piece="<?= $pIdx ?>"
                             style="background-position: <?= $bgX ?>px <?= $bgY ?>px;">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="board" id="board">
                    <?php for ($s = 0; $s < 4; $s++): ?>
                        <div class="slot" data-slot="<?= $s ?>"></div>
                    <?php endfor; ?>
                </div>
            </div>

            <input type="hidden" name="placed_order" id="placedOrder">

            <div class="actions">
                <span style="font-size:12px;color:#64748b;">Перетащите кусочки в ячейки 1–4 или кликните по кусочку и по ячейке.</span>
                <button type="submit" name="refresh_captcha" value="1" class="refresh-btn" formnovalidate>Обновить капчу</button>
            </div>
        </div>

        <button type="submit" class="submit-btn">Войти</button>
    </form>
</div>

<script>
    const tray = document.getElementById('tray');
    const slots = Array.from(document.querySelectorAll('.slot'));
    const placedInput = document.getElementById('placedOrder');
    let draggedPiece = null;
    let clickedPiece = null;

    function syncOrder() {
        const order = slots.map(slot => {
            const p = slot.querySelector('.piece');
            return p ? p.dataset.piece : '';
        });
        placedInput.value = order.join(',');
    }

    function placePieceIntoTarget(piece, target) {
        if (!piece || !target) return;
        if (target.classList.contains('slot')) {
            const existing = target.querySelector('.piece');
            const originParent = piece.parentElement;
            target.appendChild(piece);
            if (existing && originParent) {
                originParent.appendChild(existing);
            }
        } else if (target === tray) {
            tray.appendChild(piece);
        }
        syncOrder();
    }

    document.querySelectorAll('.piece').forEach(piece => {
        piece.addEventListener('dragstart', () => {
            draggedPiece = piece;
        });
        piece.addEventListener('click', (e) => {
            e.stopPropagation();
            if (clickedPiece === piece) {
                piece.classList.remove('selected');
                clickedPiece = null;
            } else {
                document.querySelectorAll('.piece').forEach(el => el.classList.remove('selected'));
                piece.classList.add('selected');
                clickedPiece = piece;
            }
        });
    });

    slots.forEach(slot => {
        slot.addEventListener('dragover', (e) => {
            e.preventDefault();
            slot.classList.add('over');
        });
        slot.addEventListener('dragleave', () => slot.classList.remove('over'));
        slot.addEventListener('drop', (e) => {
            e.preventDefault();
            slot.classList.remove('over');
            placePieceIntoTarget(draggedPiece, slot);
            draggedPiece = null;
        });
        slot.addEventListener('click', () => {
            if (clickedPiece) {
                placePieceIntoTarget(clickedPiece, slot);
                clickedPiece.classList.remove('selected');
                clickedPiece = null;
            }
        });
    });

    tray.addEventListener('dragover', (e) => e.preventDefault());
    tray.addEventListener('drop', (e) => {
        e.preventDefault();
        placePieceIntoTarget(draggedPiece, tray);
        draggedPiece = null;
    });

    syncOrder();
</script>

</body>
</html>