<?php require_once 'config.php'; if(!is_admin()) redirect('/login.php');

// Статистика
$total = db()->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$new = db()->query("SELECT COUNT(*) FROM bookings WHERE status='new'")->fetchColumn();
$today = db()->query("SELECT COUNT(*) FROM bookings WHERE status='assigned' AND DATE(start_datetime)=CURDATE()")->fetchColumn();
$revenue = db()->query("SELECT SUM(h.price_per_hour) FROM bookings b JOIN halls h ON b.hall_id=h.id WHERE b.status IN ('assigned', 'completed')")->fetchColumn();

$rows = db()->query('SELECT b.*, u.full_name, u.phone, h.name as hall FROM bookings b JOIN users u ON u.id=b.user_id JOIN halls h ON h.id=b.hall_id ORDER BY b.created_at DESC')->fetchAll(); 
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Админ-панель</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .kpi-card { border-left: 5px solid #ffc107; border-radius: 8px; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0"><i class="bi bi-shield-lock-fill text-warning"></i> Панель администратора</h2>
        <a href="/api.php?action=logout" class="btn btn-outline-danger">Выйти</a>
    </div>

    <!-- KPI КАРТОЧКИ -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card kpi-card shadow-sm p-3"><h6 class="text-muted text-uppercase small">Всего заявок</h6><h3 class="fw-bold mb-0"><?= $total ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="card kpi-card shadow-sm p-3"><h6 class="text-muted text-uppercase small">Новые</h6><h3 class="fw-bold text-warning mb-0"><?= $new ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="card kpi-card shadow-sm p-3"><h6 class="text-muted text-uppercase small">Съёмок сегодня</h6><h3 class="fw-bold text-success mb-0"><?= $today ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="card kpi-card shadow-sm p-3"><h6 class="text-muted text-uppercase small">Выручка (ожид.)</h6><h3 class="fw-bold text-info mb-0"><?= number_format($revenue ?? 0, 0, '', ' ') ?> ₽</h3></div></div>
    </div>

    <!-- ТАБЛИЦА -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Список заявок</h5>
            <input type="text" id="search" class="form-control w-25" placeholder="Поиск по ФИО или телефону...">
        </div>
        <div class="card-body p-0 mt-3 table-responsive">
            <table class="table table-hover align-middle mb-0" id="bookingsTable">
                <thead class="table-light">
                    <tr><th class="ps-4">Клиент</th><th>Зал</th><th>Дата и время</th><th>Оплата</th><th>Статус</th><th class="text-end pe-4">Удалить</th></tr>
                </thead>
                <tbody>
                <?php foreach($rows as $r): ?>
                <tr id="row-<?= $r['id'] ?>">
                    <td class="ps-4"><div class="fw-bold"><?= e($r['full_name']) ?></div><div class="small text-muted"><?= e($r['phone']) ?></div></td>
                    <td><?= e($r['hall']) ?></td>
                    <td><?= date('d.m.Y H:i', strtotime($r['start_datetime'])) ?></td>
                    <td><?= $r['payment_method']==='sbp'?'СБП':'Очно' ?></td>
                    <td>
                        <select class="form-select form-select-sm border-0 bg-light" onchange="changeStatus(<?= $r['id'] ?>, this.value)">
                            <option value="new" <?= $r['status']==='new'?'selected':'' ?>>Новая</option>
                            <option value="assigned" <?= $r['status']==='assigned'?'selected':'' ?>>Назначена</option>
                            <option value="completed" <?= $r['status']==='completed'?'selected':'' ?>>Завершено</option>
                            <option value="cancelled" <?= $r['status']==='cancelled'?'selected':'' ?>>Отменено</option>
                        </select>
                    </td>
                    <td class="text-end pe-4"><button class="btn btn-sm btn-outline-danger" onclick="deleteBooking(<?= $r['id'] ?>)"><i class="bi bi-trash"></i></button></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.getElementById('search').addEventListener('keyup', function() {
    let val = this.value.toLowerCase();
    document.querySelectorAll('#bookingsTable tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(val) ? '' : 'none';
    });
});

async function changeStatus(id, status) {
    let fd = new FormData(); fd.append('action','change_status'); fd.append('id', id); fd.append('status', status);
    await fetch('/api.php',{method:'POST',body:fd});
    let sel = event.target;
    sel.classList.add('bg-success', 'text-white');
    setTimeout(() => sel.classList.remove('bg-success', 'text-white'), 500);
}

async function deleteBooking(id) {
    if(!confirm('Точно удалить заявку?')) return;
    let fd = new FormData(); fd.append('action','delete_booking'); fd.append('id', id);
    let res = await fetch('/api.php',{method:'POST',body:fd});
    let data = await res.json();
    if(data.success) document.getElementById('row-'+id).remove();
}
</script>
</body>
</html>