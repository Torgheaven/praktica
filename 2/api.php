<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$input  = $method === 'POST' ? $_POST : $_GET;


if ($method === 'POST' && empty($_POST)) {
    $raw  = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json)) $input = array_merge($input, $json);
}

try {
    switch ($action) {

        case 'register':
            if ($method !== 'POST') json_response(['success' => false, 'message' => 'POST only'], 405);
            $errors = [];
            $login   = trim($input['login'] ?? '');
            $pass    = $input['password'] ?? '';
            $name    = trim($input['full_name'] ?? '');
            $phone   = trim($input['phone'] ?? '');
            $email   = trim($input['email'] ?? '');
            $consent = !empty($input['consent']);

            if ($e = validate_login($login))    $errors['login'] = $e;
            if ($e = validate_password($pass))  $errors['password'] = $e;
            if ($e = validate_full_name($name)) $errors['full_name'] = $e;
            if ($e = validate_phone($phone))    $errors['phone'] = $e;
            if ($e = validate_email($email))    $errors['email'] = $e;
            if (!$consent) $errors['consent'] = 'Необходимо согласие на обработку ПДн';

            if (!$errors) {
                $st = db()->prepare('SELECT id FROM users WHERE login = ?');
                $st->execute([$login]);
                if ($st->fetch()) $errors['login'] = 'Такой логин уже занят';
            }
            if ($errors) json_response(['success' => false, 'errors' => $errors], 422);

            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $st = db()->prepare('INSERT INTO users (login, password_hash, full_name, phone, email) VALUES (?,?,?,?,?)');
            $st->execute([$login, $hash, $name, $phone, $email]);
            json_response(['success' => true, 'message' => 'Пользователь создан']);

        case 'login':
            if ($method !== 'POST') json_response(['success' => false, 'message' => 'POST only'], 405);
            $login = trim($input['login'] ?? '');
            $pass  = $input['password'] ?? '';
            if ($login === '' || $pass === '') {
                json_response(['success' => false, 'message' => 'Введите логин и пароль'], 422);
            }
            $st = db()->prepare('SELECT * FROM users WHERE login = ?');
            $st->execute([$login]);
            $u = $st->fetch();
            if (!$u || !password_verify($pass, $u['password_hash'])) {
                json_response(['success' => false, 'message' => 'Неверный логин или пароль'], 401);
            }
            $_SESSION['user'] = [
                'id'        => (int)$u['id'],
                'login'     => $u['login'],
                'full_name' => $u['full_name'],
                'role'      => $u['role'],
            ];
            json_response(['success' => true, 'role' => $u['role']]);

        case 'create_booking':
            $me = current_user();
            if (!$me) json_response(['success' => false, 'message' => 'Требуется вход'], 401);
            if ($method !== 'POST') json_response(['success' => false, 'message' => 'POST only'], 405);

            $hallId = (int)($input['hall_id'] ?? 0);
            $date   = $input['date'] ?? '';
            $time   = $input['time'] ?? '';
            $pay    = $input['payment_method'] ?? '';
            $opts   = $input['options'] ?? [];
            $errors = [];

            if ($hallId <= 0) $errors['hall_id'] = 'Выберите зал';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors['date'] = 'Укажите дату';
            if (!preg_match('/^\d{2}:\d{2}$/', $time))       $errors['time'] = 'Укажите время';
            if (!in_array($pay, ['onsite', 'sbp'], true))    $errors['payment_method'] = 'Способ оплаты';

            $dt = $date . ' ' . $time . ':00';
            if (strtotime($dt) === false || strtotime($dt) < time()) {
                $errors['date'] = 'Нельзя выбрать прошедшую дату';
            }
            if ($errors) json_response(['success' => false, 'errors' => $errors], 422);

            $st = db()->prepare('INSERT INTO bookings (user_id, hall_id, start_datetime, payment_method, options, status) VALUES (?,?,?,?,?,\'new\')');
            $st->execute([$me['id'], $hallId, $dt, $pay, json_encode($opts, JSON_UNESCAPED_UNICODE)]);
            json_response(['success' => true, 'message' => 'Заявка отправлена']);

        case 'add_review':
            $me = current_user();
            if (!$me) json_response(['success' => false, 'message' => 'Требуется вход'], 401);
            if ($method !== 'POST') json_response(['success' => false, 'message' => 'POST only'], 405);

            $bid     = (int)($input['booking_id'] ?? 0);
            $rating  = (int)($input['rating'] ?? 0);
            $comment = trim($input['comment'] ?? '');

            if ($bid <= 0 || $rating < 1 || $rating > 5) {
                json_response(['success' => false, 'message' => 'Некорректные данные'], 422);
            }
            $st = db()->prepare('SELECT b.status, r.id AS review_id FROM bookings b LEFT JOIN reviews r ON r.booking_id = b.id WHERE b.id = ? AND b.user_id = ?');
            $st->execute([$bid, $me['id']]);
            $row = $st->fetch();
            if (!$row) json_response(['success' => false, 'message' => 'Заявка не найдена'], 404);
            if ($row['status'] !== 'completed') json_response(['success' => false, 'message' => 'Отзыв доступен только после завершения'], 403);
            if ($row['review_id']) json_response(['success' => false, 'message' => 'Отзыв уже оставлен'], 409);

            $st = db()->prepare('INSERT INTO reviews (booking_id, rating, comment) VALUES (?,?,?)');
            $st->execute([$bid, $rating, $comment]);
            json_response(['success' => true, 'message' => 'Спасибо за отзыв']);

        case 'admin_stats':
            require_admin_api();
            $pdo = db();

            $total = (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
            $new   = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='new'")->fetchColumn();
            $today = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(start_datetime)=CURDATE() AND status IN ('new','scheduled')")->fetchColumn();
            $paid  = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE payment_method='sbp'")->fetchColumn();
            $paidPct = $total > 0 ? round($paid / $total * 100) : 0;

            $byHall = $pdo->query('SELECT h.name, COUNT(b.id) AS cnt FROM halls h LEFT JOIN bookings b ON b.hall_id=h.id GROUP BY h.id')->fetchAll();
            $byDay  = $pdo->query("SELECT DAYNAME(start_datetime) AS d, COUNT(*) AS cnt FROM bookings GROUP BY d")->fetchAll();

            json_response([
                'success' => true,
                'kpi'     => ['total' => $total, 'new' => $new, 'today' => $today, 'paid_pct' => $paidPct],
                'byHall'  => $byHall,
                'byDay'   => $byDay,
            ]);

        case 'admin_bookings':
            require_admin_api();
            $where = [];
            $args  = [];
            if (!empty($input['status']))  { $where[] = 'b.status = ?';               $args[] = $input['status']; }
            if (!empty($input['hall_id'])) { $where[] = 'b.hall_id = ?';              $args[] = (int)$input['hall_id']; }
            if (!empty($input['date']))    { $where[] = 'DATE(b.start_datetime) = ?'; $args[] = $input['date']; }
            if (!empty($input['search'])) {
                $where[] = '(u.full_name LIKE ? OR u.phone LIKE ?)';
                $s = '%' . $input['search'] . '%';
                $args[] = $s;
                $args[] = $s;
            }
            $sql = 'SELECT b.id, b.start_datetime, b.payment_method, b.options, b.status, b.created_at,
                           u.full_name, u.phone, h.name AS hall_name
                    FROM bookings b
                    JOIN users u ON u.id = b.user_id
                    JOIN halls h ON h.id = b.hall_id';
            if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' ORDER BY b.created_at DESC';
            $st = db()->prepare($sql);
            $st->execute($args);
            json_response(['success' => true, 'bookings' => $st->fetchAll()]);

        case 'update_status':
            require_admin_api();
            if ($method !== 'POST') json_response(['success' => false, 'message' => 'POST only'], 405);
            $bid    = (int)($input['id'] ?? 0);
            $status = $input['status'] ?? '';
            if (!in_array($status, ['new', 'scheduled', 'completed', 'cancelled'], true) || $bid <= 0) {
                json_response(['success' => false, 'message' => 'Некорректные данные'], 422);
            }
            $st = db()->prepare('UPDATE bookings SET status = ? WHERE id = ?');
            $st->execute([$status, $bid]);
            json_response(['success' => true]);

        default:
            json_response(['success' => false, 'message' => 'Unknown action'], 404);
    }
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

function require_admin_api(): void
{
    $u = current_user();
    if (!$u || ($u['role'] ?? '') !== 'admin') {
        json_response(['success' => false, 'message' => 'Доступ запрещён'], 403);
    }
}