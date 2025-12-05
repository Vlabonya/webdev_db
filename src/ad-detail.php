<?php
require __DIR__ . '/config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header('Location: index.php');
    exit;
}

// Получаем объявление
$stmt = $pdo->prepare('
  SELECT a.*, ci.name AS city
  FROM ads a
  LEFT JOIN cities ci ON a.city_id = ci.id
  WHERE a.id = :id
  LIMIT 1
');
$stmt->execute([':id' => $id]);
$ad = $stmt->fetch();
if (!$ad) {
    echo '<!doctype html><html><body><h1>Объявление не найдено</h1><p><a href="index.php">Вернуться</a></p></body></html>';
    exit;
}

// Получаем картинки
$imgs = $pdo->prepare('SELECT filename FROM images WHERE ad_id = :id');
$imgs->execute([':id' => $id]);
$images = $imgs->fetchAll();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8" />
    <title><?= htmlspecialchars($ad['title']) ?> — Объявление</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo-container">
                    <img src="images/logo.jpg" alt="Логотип" class="logo-icon" onerror="this.style.display='none'">
                    <a href="index.php" class="logo">Объявления</a>
                </div>
                <nav class="main-nav">
                    <a href="index.php" class="nav-link">Главная</a>
                    <a href="add-ad.php" class="nav-link">Добавить</a>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="ad-grid">
                <div class="left-col">
                    <div class="photo-wrap" id="photo-wrap">
                        <?php if (!empty($images)): ?>
                            <?php foreach ($images as $img): ?>
                                <img src="uploads/<?= htmlspecialchars($img['filename']) ?>" alt="" style="width: 100%; margin-bottom: 10px;">
                            <?php endforeach; ?>
                        <?php else: ?>
                            <img src="images/no-image.png" alt="Нет фото" style="width:100%; opacity:0.6;">
                        <?php endif; ?>
                    </div>
                </div>

                <div class="right-col">
                    <h1><?= htmlspecialchars($ad['title']) ?></h1>
                    <p class="price">Цена: <?= htmlspecialchars($ad['price']) ?> ₽</p>
                    <p class="meta">Город: <?= htmlspecialchars($ad['city']) ?> | Размещено: <?= htmlspecialchars($ad['created_at']) ?></p>
                    <div class="description"><?= nl2br(htmlspecialchars($ad['description'])) ?></div>

                    <div class="contact">
                        <h3>Контакты</h3>
                        <p><?= nl2br(htmlspecialchars($ad['contact'])) ?></p>
                    </div>

                    <p><a href="index.php">Вернуться к списку</a></p>
                </div>
            </div>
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