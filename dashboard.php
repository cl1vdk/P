<?php 
require_once 'config.php'; 
if(!is_logged_in() || is_admin()) redirect('/');

$stmt = db()->prepare('SELECT b.*, h.name as hall, h.image_url, r.id as review_id 
    FROM bookings b 
    JOIN halls h ON b.hall_id = h.id 
    LEFT JOIN reviews r ON r.booking_id = b.id
    WHERE b.user_id = ? 
    ORDER BY b.start_datetime DESC');
$stmt->execute([$_SESSION['user_id']]); 
$rows = $stmt->fetchAll(); 
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Личный кабинет | ContentLab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Montserrat', sans-serif; background-color: #f4f7f6; }
        .navbar { background: rgba(33, 37, 41, 0.95); backdrop-filter: blur(10px); }
        .booking-card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: transform 0.2s, box-shadow 0.2s; overflow: hidden; }
        .booking-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .card-img-top { height: 160px; object-fit: cover; }
        .status-badge { font-size: 0.85rem; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
        .btn-warning { background-color: #ffc107; border: none; color: #000; font-weight: 600; }
        .btn-warning:hover { background-color: #ffca2c; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/"><i class="bi bi-camera-reels-fill text-warning"></i> ContentLab</a>
    <div class="ms-auto">
        <a href="/api.php?action=logout" class="btn btn-outline-danger rounded-pill px-3">Выйти</a>
    </div>
  </div>
</nav>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1">Привет, <?= e($_SESSION['name'] ?? 'Пользователь') ?>! 👋</h2>
            <p class="text-muted mb-0">Здесь собраны все твои бронирования.</p>
        </div>
        <a href="/booking.php" class="btn btn-warning rounded-pill px-4 py-2 shadow-sm">
            <i class="bi bi-plus-lg"></i> Создать заявку
        </a>
    </div>

    <?php if(!$rows): ?>
        <!-- Если заявок нет -->
        <div class="text-center py-5 my-5 bg-white rounded-4 shadow-sm">
            <i class="bi bi-calendar-x text-muted" style="font-size: 4rem;"></i>
            <h4 class="mt-3 fw-bold">У вас пока нет заявок</h4>
            <p class="text-muted mb-4">Самое время выбрать зал и устроить съёмку!</p>
            <a href="/booking.php" class="btn btn-warning rounded-pill px-4">Забронировать зал</a>
        </div>
    <?php else: ?>
        <!-- Сетка с заявками -->
        <div class="row g-4">
            <?php foreach($rows as $r): ?>
            <div class="col-md-6 col-lg-4">
                <div class="booking-card card h-100 bg-white">
                    <!-- Картинка зала -->
                    <?php if(!empty($r['image_url'])): ?>
                        <img src="<?= e($r['image_url']) ?>" class="card-img-top" alt="<?= e($r['hall']) ?>">
                    <?php endif; ?>
                    
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="fw-bold mb-0"><?= e($r['hall']) ?></h5>
                            <?php 
                                $colors = [
                                    'new'=>'bg-secondary',
                                    'assigned'=>'bg-primary',
                                    'completed'=>'bg-success',
                                    'cancelled'=>'bg-danger'
                                ]; 
                                $labels = [
                                    'new'=>'На рассмотрении',
                                    'assigned'=>'Съёмка назначена',
                                    'completed'=>'Завершено',
                                    'cancelled'=>'Отменено'
                                ]; 
                            ?>
                            <span class="badge status-badge <?= $colors[$r['status']] ?> text-white">
                                <?= $labels[$r['status']] ?>
                            </span>
                        </div>
                        
                        <ul class="list-unstyled mt-3 mb-0 text-muted small">
                            <li class="mb-2"><i class="bi bi-calendar-event me-2 text-warning"></i><?= date('d.m.Y в H:i', strtotime($r['start_datetime'])) ?></li>
                            <li class="mb-2"><i class="bi bi-wallet2 me-2 text-warning"></i>Оплата: <?= $r['payment_method'] === 'sbp' ? 'СБП' : 'Очно' ?></li>
                            <li><i class="bi bi-hash me-2 text-warning"></i>Заявка №<?= $r['id'] ?></li>
                        </ul>
                    </div>

                    <!-- Кнопка отзыва (только для завершенных и если нет отзыва) -->
                    <?php if ($r['status'] === 'completed' && !$r['review_id']): ?>
                        <div class="card-footer bg-light border-0 p-3 text-center">
                            <button class="btn btn-outline-warning rounded-pill w-100 fw-bold" onclick="openReviewModal(<?= $r['id'] ?>)">
                                <i class="bi bi-star-fill"></i> Оставить отзыв
                            </button>
                        </div>
                    <?php elseif ($r['review_id']): ?>
                        <div class="card-footer bg-light border-0 p-3 text-center text-success small">
                            <i class="bi bi-check-circle-fill"></i> Вы оставили отзыв
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Модальное окно для отзыва -->
<div class="modal fade" id="reviewModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold">Оцените качество съёмки</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="reviewBookingId">
        <div class="mb-3">
            <label class="form-label text-muted small">Оценка</label>
            <select class="form-select form-select-lg bg-light" id="reviewRating">
                <option value="5">⭐⭐⭐⭐⭐ Отлично</option>
                <option value="4">⭐⭐⭐⭐ Хорошо</option>
                <option value="3">⭐⭐⭐ Нормально</option>
                <option value="2">⭐⭐ Плохо</option>
                <option value="1">⭐ Ужасно</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted small">Комментарий</label>
            <textarea class="form-control bg-light" id="reviewComment" rows="3" placeholder="Что вам понравилось или что можно улучшить?"></textarea>
        </div>
        <div class="text-danger small" id="reviewError"></div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-warning w-100 rounded-pill fw-bold" onclick="submitReview()">Отправить отзыв</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let reviewModal;

function openReviewModal(bookingId) {
    document.getElementById('reviewBookingId').value = bookingId;
    document.getElementById('reviewError').innerText = '';
    document.getElementById('reviewComment').value = '';
    if(!reviewModal) reviewModal = new bootstrap.Modal(document.getElementById('reviewModal'));
    reviewModal.show();
}

async function submitReview() {
    let bId = document.getElementById('reviewBookingId').value;
    let rating = document.getElementById('reviewRating').value;
    let comment = document.getElementById('reviewComment').value;
    
    let fd = new FormData();
    fd.append('action', 'review');
    fd.append('booking_id', bId);
    fd.append('rating', rating);
    fd.append('comment', comment);

    let res = await fetch('/api.php', {method: 'POST', body: fd});
    let data = await res.json();
    
    if(data.success) {
        location.reload(); // Перезагружаем, чтобы отобразился статус "Вы оставили отзыв"
    } else {
        document.getElementById('reviewError').innerText = data.errors?.global || 'Ошибка';
    }
}
</script>
</body>
</html>