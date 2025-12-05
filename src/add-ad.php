<?php
require __DIR__ . '/config/db.php';

$error = '';
// Обработка формы добавления объявления
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
    $city_id = isset($_POST['city_id']) ? (int)$_POST['city_id'] : null;
    $contact = trim($_POST['contact'] ?? '');

    if ($title === '') {
        $error = 'Заполните заголовок объявления';
    } else {
        $stmt = $pdo->prepare('INSERT INTO ads (title, description, price, city_id, contact) VALUES (:t,:d,:p,:c,:cnt)');
        $stmt->execute([
            ':t' => $title,
            ':d' => $desc,
            ':p' => $price,
            ':c' => $city_id,
            ':cnt' => $contact
        ]);
        $newId = $pdo->lastInsertId();

        // Обработка загрузки изображения (опционально)
        if (!empty($_FILES['image']['tmp_name'])) {
            $updir = __DIR__ . '/uploads/';
            if (!is_dir($updir)) mkdir($updir, 0755, true);
            $fn = time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $_FILES['image']['name']);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $updir . $fn)) {
                $s = $pdo->prepare('INSERT INTO images (ad_id, filename) VALUES (:ad,:fn)');
                $s->execute([':ad' => $newId, ':fn' => $fn]);
            }
        }

        header('Location: ad-detail.php?id=' . $newId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Добавить объявление</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- Шапка -->
<header>
    <div class="container">
        <div class="header-content">
            <div class="logo-container">
                <img src="images/logo.jpg" alt="Логотип" class="logo-icon" onerror="this.style.display='none'">
                <a href="index.php" class="logo">Объявления</a>
            </div>
            <nav class="main-nav">
                <a href="index.php" class="nav-link">Главная</a>
                <a href="#" class="nav-link">Регистрация</a>
                <a href="#" class="nav-link">Вход</a>
            </nav>
        </div>
    </div>
</header>

<!-- Основной контент -->
<main class="container">
    <div class="page-header">
        <h1 class="page-title">Добавить объявление</h1>
    </div>

    <div class="add-ad-block">
        <?php if ($error): ?>
            <div class="error-block"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form id="add-ad-form" class="ad-form" action="add-ad.php" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label">Заголовок</label>
                <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Описание</label>
                <textarea name="description" class="form-control" rows="6"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Цена</label>
                <input type="number" name="price" class="form-control" step="0.01" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Город</label>
                <select name="city_id" class="form-control">
                    <option value="">— выберите —</option>
                    <?php
                    // Подтянем города
                    $cstmt = $pdo->query('SELECT id, name FROM cities ORDER BY name');
                    $cities = $cstmt->fetchAll();
                    foreach ($cities as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (isset($_POST['city_id']) && $_POST['city_id']==$c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Контакт (телефон или email)</label>
                <input type="text" name="contact" class="form-control" value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Фото (опционально)</label>
                <input type="file" name="image" accept="image/*" class="form-control">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Добавить объявление</button>
            </div>
        </form>
    </div>
</main>

<!-- Подвал -->
<footer>
  <div class="container">
    <div class="footer-content">
      <div class="footer-left">
        <p class="footer-email">info@gmail.com</p>
      </div>

      <div class="footer-right">
        <p class="footer-copy">Информация о разработчике</p>
      </div>
    </div>
  </div>
</footer>

<!-- Менеджеры и данные -->
<script src="js/ads-data.js" defer></script>
<script src="js/ads-manager.js" defer></script>

<!-- Создание и инициализация authManager (auth.js должно быть ДО app.js) -->
<script src="js/auth.js" defer></script>
<script src="js/app.js" defer></script>

<!-- Интерфейс и логика -->
<script src="js/modal.js" defer></script>
<script src="js/validation.js" defer></script>
<script src="js/header.js" defer></script>

<!-- Главная страница: отображение объявлений -->
<script src="js/main.js" defer></script>

</body>
</html>