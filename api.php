<?php
require_once 'config.php';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'logout') { session_destroy(); redirect('/'); }

if ($action === 'register') {
    $login = trim($_POST['login'] ?? '');
    if (strlen($login) < 6) json_response(['success'=>false, 'errors'=>['login'=>'Логин: минимум 6 символов']]);
    if (strlen($_POST['password'] ?? '') < 8) json_response(['success'=>false, 'errors'=>['password'=>'Пароль: минимум 8 символов']]);
    if (empty($_POST['consent'])) json_response(['success'=>false, 'errors'=>['consent'=>'Нужно согласие на ПДн']]);
    
    $s = db()->prepare('SELECT id FROM users WHERE login=?'); $s->execute([$login]);
    if ($s->fetch()) json_response(['success'=>false, 'errors'=>['login'=>'Такой логин уже занят']]);

    db()->prepare('INSERT INTO users (login, password_hash, full_name, phone, email) VALUES (?,?,?,?,?)')
        ->execute([$login, password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['full_name'], $_POST['phone'], $_POST['email']]);
    json_response(['success'=>true, 'redirect'=>'/login.php']);
}

if ($action === 'login') {
    $s = db()->prepare('SELECT * FROM users WHERE login=?'); $s->execute([$_POST['login'] ?? '']); $u = $s->fetch();
    if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        json_response(['success'=>false, 'errors'=>['global'=>'Неверный логин или пароль']], 401);
    }
    $_SESSION['user_id'] = $u['id']; $_SESSION['role'] = $u['role']; $_SESSION['name'] = $u['full_name'];
    json_response(['success'=>true, 'redirect'=> $u['role']==='admin' ? '/admin.php' : '/dashboard.php']);
}

if ($action === 'booking') {
    if (!is_logged_in()) json_response(['success'=>false, 'errors'=>['global'=>'Требуется вход']], 403);
    $errors = [];
    if (empty($_POST['hall_id'])) $errors['hall_id'] = 'Выберите зал';
    if (empty($_POST['start_datetime']) || strtotime($_POST['start_datetime']) < time()) $errors['start_datetime'] = 'Неверная дата';
    if (empty($_POST['payment_method'])) $errors['payment_method'] = 'Выберите способ оплаты';
    if ($errors) json_response(['success'=>false, 'errors'=>$errors], 422);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Сохраняем бронь
        $stmt = $pdo->prepare('INSERT INTO bookings (user_id, hall_id, start_datetime, payment_method) VALUES (?,?,?,?)');
        $stmt->execute([$_SESSION['user_id'], $_POST['hall_id'], date('Y-m-d H:i:s', strtotime($_POST['start_datetime'])), $_POST['payment_method']]);
        $bookingId = $pdo->lastInsertId();

        // Сохраняем опции (если выбраны)
        if (!empty($_POST['options']) && is_array($_POST['options'])) {
            $optStmt = $pdo->prepare('INSERT INTO booking_options (booking_id, option_id) VALUES (?,?)');
            foreach ($_POST['options'] as $optId) {
                $optStmt->execute([$bookingId, (int)$optId]);
            }
        }
        $pdo->commit();
        json_response(['success'=>true, 'redirect'=>'/dashboard.php']);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['success'=>false, 'errors'=>['global'=>'Ошибка сервера: '.$e->getMessage()]], 500);
    }
}

if ($action === 'review') {
    if (!is_logged_in()) json_response(['success'=>false, 'errors'=>['global'=>'Требуется вход']], 403);
    $bId = (int)$_POST['booking_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');

    $s = db()->prepare('SELECT id FROM bookings WHERE id=? AND user_id=? AND status="completed"');
    $s->execute([$bId, $_SESSION['user_id']]);
    if (!$s->fetch()) json_response(['success'=>false, 'errors'=>['global'=>'Нельзя оставить отзыв']], 403);

    $s = db()->prepare('SELECT id FROM reviews WHERE booking_id=?');
    $s->execute([$bId]);
    if ($s->fetch()) json_response(['success'=>false, 'errors'=>['global'=>'Отзыв уже оставлен']], 422);

    db()->prepare('INSERT INTO reviews (booking_id, rating, comment) VALUES (?,?,?)')->execute([$bId, $rating, $comment]);
    json_response(['success'=>true]);
}

if ($action === 'change_status') {
    if (!is_admin()) json_response(['success'=>false], 403);
    db()->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$_POST['status'], $_POST['id']]);
    json_response(['success'=>true]);
}

if ($action === 'delete_booking') {
    if (!is_admin()) json_response(['success'=>false], 403);
    db()->prepare('DELETE FROM bookings WHERE id=?')->execute([$_POST['id']]);
    json_response(['success'=>true]);
}
?>