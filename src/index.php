<?php
// src/index.php
require __DIR__ . '/config/db.php';

$perPage = 8;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$sql = "
SELECT a.id, a.title, a.price, a.description, a.created_at, ci.name AS city,
  (SELECT filename FROM images WHERE ad_id = a.id ORDER BY id LIMIT 1) AS image
FROM ads a
LEFT JOIN cities ci ON ci.id = a.city_id
ORDER BY a.created_at DESC
LIMIT :lim OFFSET :off
";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$ads = $stmt->fetchAll();

$countStmt = $pdo->query('SELECT COUNT(*) FROM ads');
$totalAds = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalAds / $perPage);

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Объявления</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <div class="container header-content">
      <div class="logo-container">
        <img class="logo-icon" src="images/logo.jpg" alt="logo" />
        <a class="logo" href="/">Объявления</a>
      </div>

      <div class="header-actions">
        <nav class="auth-links">
          <a href="add-ad.php" class="add-ad-btn">+ Добавить объявление</a>
          <a href="login.php">Вход</a>
        </nav>
      </div>
    </div>
  </header>

  <main class="container">
    <div class="page-header">
      <h1 class="page-title">Новые объявления</h1>
    </div>

    <section id="ads-container" class="ads-grid">
      <?php if (!$ads): ?>
        <p>Объявлений пока нет.</p>
      <?php else: ?>
        <?php foreach ($ads as $ad): ?>
          <?php
            $imageUrl = null;
            if (!empty($ad['image'])) {
                $raw = $ad['image'];
                $base = basename($raw);
                $candidates = [
                    'images/' . $base,
                    'uploads/' . $base,
                    $raw,
                    'images/' . $raw,
                    'uploads/' . $raw,
                ];
                foreach ($candidates as $cand) {
                    if ($cand === '') continue;
                    if (file_exists(__DIR__ . '/' . $cand)) {
                        $imageUrl = $cand;
                        break;
                    }
                }
            }
          ?>
          <article class="ad-card" id="ad-<?= e($ad['id']) ?>">
            <div class="ad-image-container">
              <?php if ($imageUrl): ?>
                <a href="ad-detail.php?id=<?= e($ad['id']) ?>">
                  <img class="ad-image" src="<?= e($imageUrl) ?>" alt="<?= e($ad['title']) ?>">
                </a>
              <?php else: ?>
                <div class="ad-image-container" style="display:flex;align-items:center;justify-content:center;color:var(--muted)">Нет изображения</div>
              <?php endif; ?>
            </div>

            <div class="ad-content" style="padding:16px;">
              <h3 class="ad-title"><a href="ad-detail.php?id=<?= e($ad['id']) ?>"><?= e($ad['title']) ?></a></h3>
              <div class="price" style="margin-top:10px;font-weight:700;"><?= e(number_format((float)$ad['price'], 0, '.', ' ')) ?> ₽</div>
              <div class="meta" style="margin-top:8px;color:var(--gray-600)"><?= e($ad['city']) ?> — <?= e($ad['created_at']) ?></div>
              <p class="desc" style="margin-top:10px;color:var(--gray-600)"><?= nl2br(e(mb_strimwidth($ad['description'], 0, 140, '...'))) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <?php if ($page < $totalPages): ?>
      <div style="text-align:center;margin:30px 0;">
        <button id="load-more-btn" class="add-ad-btn" data-next-page="<?= $page + 1 ?>">Показать ещё</button>
      </div>
    <?php endif; ?>

    <nav class="pager" aria-label="Страницы" style="text-align:center;margin-bottom:40px">
      <?php if ($totalPages > 1): ?>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <?php if ($p === $page): ?>
            <strong><?= $p ?></strong>
          <?php else: ?>
            <a href="?page=<?= $p ?>"><?= $p ?></a>
          <?php endif; ?>
        <?php endfor; ?>
      <?php endif; ?>
    </nav>
  </main>

  <footer style="padding:30px 0;border-top:1px solid var(--gray-200);color:var(--gray-600)">
    <div class="container">info@gmail.com</div>
  </footer>

<script>
(function(){
  const btn = document.getElementById('load-more-btn');
  const container = document.getElementById('ads-container');
  if (!btn || !container) return;

  btn.addEventListener('click', async function () {
    const next = btn.getAttribute('data-next-page');
    btn.disabled = true;
    btn.textContent = 'Загрузка...';
    try {
      let res = await fetch('load-more.php?page=' + encodeURIComponent(next), {cache: 'no-store'});
      if (res.status === 404) {
        res = await fetch('?page=' + encodeURIComponent(next), {cache: 'no-store'});
      }
      if (res.status === 204) {
        btn.textContent = 'Больше нет объявлений';
        return;
      }
      const html = await res.text();
      if (html.includes('ad-card')) {
        container.insertAdjacentHTML('beforeend', html);
      } else {
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        const newC = tmp.querySelector('#ads-container');
        if (newC) newC.querySelectorAll('.ad-card').forEach(n => container.appendChild(n));
      }
      btn.disabled = false;
      btn.textContent = 'Показать ещё';
      btn.setAttribute('data-next-page', parseInt(next,10) + 1);
    } catch (err) {
      console.error(err);
      btn.textContent = 'Ошибка — повторить';
      btn.disabled = false;
    }
  });
})();
</script>

<!-- Менеджеры и данные -->
<script src="js/ads-data.js" defer></script>
<script src="js/ads-manager.js" defer></script>

<!-- Создание и инициализация authManager (auth.js должно быть ДО app.js) -->
<script src="js/auth.js" defer></script>
<script src="js/auth-manager.js" defer></script>
<script src="js/app.js" defer></script>

<!-- Интерфейс и логика -->
<script src="js/modal.js" defer></script>
<script src="js/validation.js" defer></script>
<script src="js/header.js" defer></script>

<!-- Главная страница: отображение объявлений -->
<script src="js/main.js" defer></script>

</body>
</html>
