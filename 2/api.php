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

        case 'get_schedule':
            $hallId = (int)($_GET['hall_id'] ?? 0);
            $date   = $_GET['date'] ?? '';
            if (!$hallId || !$date) json_response(['success' => false, 'message' => 'Не переданы параметры'], 400);

            $stmt = db()->prepare("SELECT start_time, end_time FROM schedules WHERE hall_id = ? AND DATE(start_time) = ?");
            $stmt->execute([$hallId, $date]);
            $slots = $stmt->fetchAll();

            $bookedHours = [];
            foreach ($slots as $slot) {
                $start = (int)date('H', strtotime($slot['start_time']));
                $end = (int)date('H', strtotime($slot['end_time']));
                if (date('i', strtotime($slot['end_time'])) == '00' && $end > $start) $end--;
                for ($h = $start; $h <= $end; $h++) $bookedHours[] = $h;
            }
            json_response(['success' => true, 'booked_hours' => array_values(array_unique($bookedHours))]);

        case 'create_booking':
            $me = current_user();
            if (!$me) json_response(['success' => false, 'message' => 'Требуется вход'], 401);
            if ($method !== 'POST') json_response(['success' => false, 'message' => 'POST only'], 405);

            $hallId   = (int)($input['hall_id'] ?? 0);
            $date     = $input['date'] ?? '';
            $time     = $input['time'] ?? '';
            $duration = (int)($input['duration'] ?? 1);
            $pay      = $input['payment_method'] ?? '';
            $opts     = $input['options'] ?? []; 
            $promoCode = trim($input['promocode'] ?? '');

            $errors = [];
            if ($hallId <= 0) $errors['hall_id'] = 'Выберите зал';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors['date'] = 'Укажите дату';
            if (!preg_match('/^\d{2}:\d{2}$/', $time))       $errors['time'] = 'Укажите время';
            if ($duration < 1 || $duration > 12)             $errors['duration'] = 'От 1 до 12 часов';
            if (!in_array($pay, ['onsite', 'sbp'], true))    $errors['payment_method'] = 'Способ оплаты';

            $startDt = $date . ' ' . $time . ':00';
            $endDt   = date('Y-m-d H:i:s', strtotime($startDt . ' + ' . $duration . ' hours'));

            if (strtotime($startDt) < time()) $errors['date'] = 'Нельзя выбрать прошедшую дату';
            if ($errors) json_response(['success' => false, 'errors' => $errors], 422);

            $bookingModel = new Booking();
            if (!$bookingModel->isAvailable($hallId, $startDt, $endDt)) {
                json_response(['success' => false, 'message' => 'Это время уже занято. Выберите другое.'], 409);
            }
            $promoData = null;
            if ($promoCode) {
                $stmt = db()->prepare("SELECT * FROM promocodes WHERE code = ? AND valid_until >= CURDATE() AND (usage_limit IS NULL OR times_used < usage_limit)");
                $stmt->execute([$promoCode]);
                $promoData = $stmt->fetch();
                if (!$promoData) json_response(['success' => false, 'message' => 'Промокод недействителен или истек'], 422);
            }

            $totalPrice = $bookingModel->calculatePrice($hallId, $startDt, $duration, $opts, $promoData);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO bookings (user_id, hall_id, start_datetime, end_datetime, duration_hours, payment_method, options, total_price, promocode_id, status) VALUES (?,?,?,?,?,?,?,?,?,"new")');
                $stmt->execute([$me['id'], $hallId, $startDt, $endDt, $duration, $pay, json_encode($opts, JSON_UNESCAPED_UNICODE), $totalPrice, $promoData['id'] ?? null]);
                $bookingId = $pdo->lastInsertId();

                $pdo->prepare('INSERT INTO schedules (booking_id, hall_id, start_time, end_time) VALUES (?,?,?,?)')->execute([$bookingId, $hallId, $startDt, $endDt]);
                $pdo->prepare('INSERT INTO payments (booking_id, amount, method, status) VALUES (?,?,?,"pending")')->execute([$bookingId, $totalPrice, $pay]);

                if ($promoData) {
                    $pdo->prepare("UPDATE promocodes SET times_used = times_used + 1 WHERE id = ?")->execute([$promoData['id']]);
                }

                $pdo->commit();
                json_response(['success' => true, 'message' => 'Заявка создана', 'total' => $totalPrice]);
            } catch (Exception $e) {
                $pdo->rollBack();
                json_response(['success' => false, 'message' => 'Ошибка БД: ' . $e->getMessage()], 500);
            }
            break;

        case 'add_review':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $bid = (int)($input['booking_id'] ?? 0);
            $rating = (int)($input['rating'] ?? 0);
            $comment = trim($input['comment'] ?? '');
            if ($bid <= 0 || $rating < 1 || $rating > 5) json_response(['success' => false, 'message' => 'Некорректные данные'], 422);

            $st = db()->prepare('SELECT b.status, r.id AS review_id FROM bookings b LEFT JOIN reviews r ON r.booking_id = b.id WHERE b.id = ? AND b.user_id = ?');
            $st->execute([$bid, $me['id']]);
            $row = $st->fetch();
            if (!$row) json_response(['success' => false], 404);
            if ($row['status'] !== 'completed') json_response(['success' => false, 'message' => 'Отзыв доступен только после завершения'], 403);
            if ($row['review_id']) json_response(['success' => false, 'message' => 'Отзыв уже оставлен'], 409);

            db()->prepare('INSERT INTO reviews (booking_id, rating, comment) VALUES (?,?,?)')->execute([$bid, $rating, $comment]);
            json_response(['success' => true]);

        case 'update_review':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $bid = (int)($input['booking_id'] ?? 0);
            $rating = (int)($input['rating'] ?? 5);
            $comment = trim($input['comment'] ?? '');
            db()->prepare("UPDATE reviews r JOIN bookings b ON b.id = r.booking_id SET r.rating = ?, r.comment = ?, r.is_approved = 0 WHERE r.booking_id = ? AND b.user_id = ?")->execute([$rating, $comment, $bid, $me['id']]);
            json_response(['success' => true]);

        case 'delete_review':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $bid = (int)($input['booking_id'] ?? 0);
            db()->prepare("DELETE r FROM reviews r JOIN bookings b ON b.id = r.booking_id WHERE r.booking_id = ? AND b.user_id = ?")->execute([$bid, $me['id']]);
            json_response(['success' => true]);
        case 'get_notifications':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $stmt = db()->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
            $stmt->execute([$me['id']]);
            $notifs = $stmt->fetchAll();
            $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$me['id']]);
            $unread = $stmt->fetchColumn();
            json_response(['success' => true, 'notifications' => $notifs, 'unread_count' => $unread]);

        case 'read_notifications':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            db()->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$me['id']]);
            json_response(['success' => true]);

        case 'update_profile':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $phone = trim($input['phone'] ?? '');
            $email = trim($input['email'] ?? '');
            $errors = [];
            if ($e = validate_phone($phone)) $errors['phone'] = $e;
            if ($e = validate_email($email)) $errors['email'] = $e;
            if ($errors) json_response(['success' => false, 'errors' => $errors], 422);
            db()->prepare("UPDATE users SET phone = ?, email = ? WHERE id = ?")->execute([$phone, $email, $me['id']]);
            json_response(['success' => true]);

        case 'change_password':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $old = $input['old_password'] ?? '';
            $new = $input['new_password'] ?? '';
            $stmt = db()->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$me['id']]);
            $hash = $stmt->fetchColumn();
            $errors = [];
            if (!password_verify($old, $hash)) $errors['old_password'] = 'Неверный текущий пароль';
            if ($e = validate_password($new)) $errors['new_password'] = $e;
            if ($errors) json_response(['success' => false, 'errors' => $errors], 422);
            db()->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            json_response(['success' => true]);

        case 'cancel_booking':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $bid = (int)($input['booking_id'] ?? 0);
            $stmt = db()->prepare("SELECT start_datetime FROM bookings WHERE id = ? AND user_id = ? AND status IN ('new', 'scheduled')");
            $stmt->execute([$bid, $me['id']]);
            $b = $stmt->fetch();
            if (!$b) json_response(['success' => false, 'message' => 'Не найдена'], 404);
            if ((strtotime($b['start_datetime']) - time()) < 24 * 3600) json_response(['success' => false, 'message' => 'Менее 24 часов'], 403);
            
            db()->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bid]);
            db()->prepare("DELETE FROM schedules WHERE booking_id = ?")->execute([$bid]);
            json_response(['success' => true]);

        case 'reschedule_booking':
            $me = current_user();
            if (!$me) json_response(['success' => false], 401);
            $bid = (int)($input['booking_id'] ?? 0);
            $date = $input['new_date'] ?? '';
            $time = $input['new_time'] ?? '';
            $duration = (int)($input['new_duration'] ?? 1);
            
            $stmt = db()->prepare("SELECT hall_id, start_datetime FROM bookings WHERE id = ? AND user_id = ? AND status IN ('new', 'scheduled')");
            $stmt->execute([$bid, $me['id']]);
            $b = $stmt->fetch();
            if (!$b) json_response(['success' => false], 404);
            if ((strtotime($b['start_datetime']) - time()) < 24 * 3600) json_response(['success' => false, 'message' => 'Менее 24 часов'], 403);
            
            $startDt = $date . ' ' . $time . ':00';
            $endDt = date('Y-m-d H:i:s', strtotime($startDt . ' + ' . $duration . ' hours'));
            
            $bookingModel = new Booking();
            if (!$bookingModel->isAvailable($b['hall_id'], $startDt, $endDt, $bid)) json_response(['success' => false, 'message' => 'Занято'], 409);
            
            db()->beginTransaction();
            try {
                db()->prepare("UPDATE bookings SET start_datetime = ?, end_datetime = ?, duration_hours = ? WHERE id = ?")->execute([$startDt, $endDt, $duration, $bid]);
                db()->prepare("UPDATE schedules SET start_time = ?, end_time = ? WHERE booking_id = ?")->execute([$startDt, $endDt, $bid]);
                db()->commit();
                json_response(['success' => true]);
            } catch (Exception $e) { db()->rollBack(); json_response(['success' => false], 500); }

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
            
            $revenue = $pdo->query("SELECT DATE_FORMAT(start_datetime, '%Y-%m') as month, SUM(total_price) as sum FROM bookings WHERE status = 'completed' GROUP BY month ORDER BY month")->fetchAll();

            json_response(['success' => true, 'kpi' => ['total' => $total, 'new' => $new, 'today' => $today, 'paid_pct' => $paidPct], 'byHall' => $byHall, 'byDay' => $byDay, 'revenue' => $revenue]);

        case 'admin_bookings':
            require_admin_api();
            $where = []; $args = [];
            if (!empty($input['status']))  { $where[] = 'b.status = ?';               $args[] = $input['status']; }
            if (!empty($input['hall_id'])) { $where[] = 'b.hall_id = ?';              $args[] = (int)$input['hall_id']; }
            if (!empty($input['date']))    { $where[] = 'DATE(b.start_datetime) = ?'; $args[] = $input['date']; }
            if (!empty($input['search'])) {
                $where[] = '(u.full_name LIKE ? OR u.phone LIKE ?)';
                $s = '%' . $input['search'] . '%'; $args[] = $s; $args[] = $s;
            }
            $sql = 'SELECT b.id, b.user_id, b.start_datetime, b.payment_method, b.options, b.status, b.created_at, u.full_name, u.phone, h.name AS hall_name
                    FROM bookings b JOIN users u ON u.id = b.user_id JOIN halls h ON h.id = b.hall_id';
            if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' ORDER BY b.created_at DESC';
            $st = db()->prepare($sql);
            $st->execute($args);
            json_response(['success' => true, 'bookings' => $st->fetchAll()]);

        case 'update_status':
            require_admin_api();
            $bid = (int)($input['id'] ?? 0);
            $status = $input['status'] ?? '';
            if (!in_array($status, ['new','scheduled','completed','cancelled'], true) || $bid <= 0) json_response(['success' => false], 422);
            
            $stmt = db()->prepare("SELECT user_id, status FROM bookings WHERE id = ?");
            $stmt->execute([$bid]);
            $booking = $stmt->fetch();
            if (!$booking) json_response(['success' => false], 404);

            db()->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$status, $bid]);
            if ($booking['status'] !== $status && in_array($status, ['scheduled', 'cancelled'])) {
                $notif = new Notification();
                $statusText = $status === 'scheduled' ? 'Съёмка назначена' : 'Отменено';
                $notif->create($booking['user_id'], "Статус вашей заявки №{$bid} изменен на «{$statusText}».");
            }

            if ($status === 'cancelled') db()->prepare("DELETE FROM schedules WHERE booking_id = ?")->execute([$bid]);

            json_response(['success' => true]);

        case 'admin_halls':
            require_admin_api();
            json_response(['success' => true, 'halls' => db()->query("SELECT * FROM halls ORDER BY id")->fetchAll()]);
            
        case 'save_hall':
            require_admin_api();
            $id = (int)($input['id'] ?? 0);
            $name = $input['name'] ?? '';
            $price = (float)($input['price'] ?? 0);
            $desc = $input['description'] ?? '';
            
            if ($id > 0) {
                db()->prepare("UPDATE halls SET name=?, price_per_hour=?, description=? WHERE id=?")->execute([$name, $price, $desc, $id]);
            } else {
                db()->prepare("INSERT INTO halls (name, price_per_hour, description) VALUES (?,?,?)")->execute([$name, $price, $desc]);
            }
            json_response(['success' => true]);

        case 'admin_services':
            require_admin_api();
            json_response(['success' => true, 'services' => db()->query("SELECT * FROM services ORDER BY id")->fetchAll()]);

        case 'save_service':
            require_admin_api();
            $id = (int)($input['id'] ?? 0);
            $name = $input['name'] ?? '';
            $price = (float)($input['price'] ?? 0);
            $active = (int)($input['is_active'] ?? 1);
            
            if ($id > 0) {
                db()->prepare("UPDATE services SET name=?, price=?, is_active=? WHERE id=?")->execute([$name, $price, $active, $id]);
            } else {
                db()->prepare("INSERT INTO services (name, price, is_active) VALUES (?,?,?)")->execute([$name, $price, $active]);
            }
            json_response(['success' => true]);

        case 'admin_promocodes':
            require_admin_api();
            json_response(['success' => true, 'promocodes' => db()->query("SELECT * FROM promocodes ORDER BY id DESC")->fetchAll()]);

        case 'save_promocode':
            require_admin_api();
            $code = strtoupper(trim($input['code'] ?? ''));
            $type = $input['discount_type'] ?? 'percent';
            $val = (float)($input['discount_value'] ?? 0);
            $until = $input['valid_until'] ?? '';
            
            if (!$code || !$val || !$until) json_response(['success' => false, 'message' => 'Заполните поля'], 422);
            
            try {
                db()->prepare("INSERT INTO promocodes (code, discount_type, discount_value, valid_until) VALUES (?,?,?,?)")->execute([$code, $type, $val, $until]);
                json_response(['success' => true]);
            } catch (Exception $e) {
                json_response(['success' => false, 'message' => 'Промокод уже существует'], 409);
            }

        case 'admin_reviews':
            require_admin_api();
            $sql = "SELECT r.id, r.rating, r.comment, r.is_approved, u.full_name 
                    FROM reviews r 
                    JOIN bookings b ON b.id = r.booking_id 
                    JOIN users u ON u.id = b.user_id 
                    ORDER BY r.is_approved ASC, r.created_at DESC";
            json_response(['success' => true, 'reviews' => db()->query($sql)->fetchAll()]);

        case 'toggle_review':
            require_admin_api();
            $id = (int)($input['id'] ?? 0);
            $status = (int)($input['status'] ?? 0);
            db()->prepare("UPDATE reviews SET is_approved = ? WHERE id = ?")->execute([$status, $id]);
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