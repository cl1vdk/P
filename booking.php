<?php require_once 'config.php'; if(!is_logged_in() || is_admin()) redirect('/'); 
$halls = db()->query('SELECT * FROM halls')->fetchAll(); 
$options = db()->query('SELECT * FROM options')->fetchAll();
$sel = $_GET['hall'] ?? 0; ?>
<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Бронирование</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
<style>body { font-family: 'Montserrat', sans-serif; background-color: #f4f7f6; } .card { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }</style>
</head><body class="d-flex align-items-center" style="min-height: 100vh;">
<div class="container py-5"><div class="row justify-content-center"><div class="col-md-6 col-lg-5">
<div class="card p-5">
<h2 class="fw-bold mb-4 text-center">Новая заявка</h2>
<form id="bookForm">
<div class="mb-3"><label class="form-label fw-bold">Съёмочный зал</label>
<select name="hall_id" class="form-select form-select-lg bg-light" required><option value="">Выберите...</option>
<?php foreach($halls as $h): ?><option value="<?= $h['id'] ?>" <?= $sel==$h['id']?'selected':'' ?>><?= e($h['name']) ?> — <?= $h['price_per_hour'] ?> ₽/ч</option><?php endforeach; ?>
</select><small class="text-danger" data-err="hall_id"></small></div>

<div class="mb-3"><label class="form-label fw-bold">Дополнительные опции <span class="text-muted fw-normal">(Зажмите Ctrl для выбора)</span></label>
<select name="options[]" class="form-select bg-light" multiple size="4">
<?php foreach($options as $o): ?>
<option value="<?= $o['id'] ?>"><?= e($o['name']) ?> (+<?= $o['price'] ?> ₽)</option>
<?php endforeach; ?>
</select></div>

<div class="mb-3"><label class="form-label fw-bold">Дата и время начала</label>
<input type="datetime-local" name="start_datetime" id="dt" class="form-control form-control-lg bg-light" required><small class="text-danger" data-err="start_datetime"></small></div>

<div class="mb-4"><label class="form-label fw-bold d-block">Способ оплаты</label>
<div class="form-check"><input class="form-check-input" type="radio" name="payment_method" value="onsite" id="p1" required><label class="form-check-label" for="p1">При очном посещении</label></div>
<div class="form-check"><input class="form-check-input" type="radio" name="payment_method" value="sbp" id="p2"><label class="form-check-label" for="p2">Перевод СБП</label></div>
<small class="text-danger" data-err="payment_method"></small></div>

<div class="text-danger mb-3" data-err="global"></div>
<button type="submit" class="btn btn-warning btn-lg w-100 rounded-pill fw-bold">Отправить заявку</button>
</form>
</div></div></div></div>

<script>
document.getElementById('dt').min = new Date().toISOString().slice(0,16);
document.getElementById('bookForm').onsubmit = async function(e) { 
    e.preventDefault(); 
    let fd = new FormData(this); fd.append('action','booking'); 
    let btn = this.querySelector('button[type="submit"]');
    let oldText = btn.innerHTML;
    btn.innerHTML = 'Отправка...'; btn.disabled = true;
    
    let res = await fetch('/api.php',{method:'POST',body:fd}); 
    let data = await res.json(); 
    if(data.success) location.href='/dashboard.php'; 
    else {
        btn.innerHTML = oldText; btn.disabled = false;
        for(let k in data.errors) document.querySelector(`[data-err="${k}"]`).innerText = data.errors[k]; 
    }
};
</script>
</body></html>