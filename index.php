<?php
$env = file_exists('.env') ? parse_ini_file('.env') : array();

$dbHost = $env['DB_HOST'] ?? 'localhost';
$dbPort = $env['DB_PORT'] ?? '5432';
$dbName = $env['DB_NAME'] ?? 'graf_db';
$dbUser = $env['DB_USER'] ?? 'postgres';
$dbPass = $env['DB_PASS'] ?? '1234';

$dsn = "pgsql:host=$dbHost;port=$dbPort;dbname=$dbName;";
$savedCharts = array();

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ));

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS charts (
            id SERIAL PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            labels JSONB NOT NULL,
            values JSONB NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $savedCharts = $pdo->query("SELECT * FROM charts ORDER BY id DESC LIMIT 20")->fetchAll();
} catch (PDOException $e) {
    $dbError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Graf.com</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <aside class="sidebar">
        <div class="nav-group">
            <button class="side-btn" data-view="my">
                <span class="icon">📊</span>
                <span>Мои графики</span>
            </button>
            <button class="side-btn active" data-view="create">
                <span class="icon">✨</span>
                <span>Новый график</span>
            </button>
            <button class="side-btn" data-view="search">
                <span class="icon">🔍</span>
                <span>Поиск</span>
            </button>
        </div>
        <button class="side-btn" data-view="profile">
            <span class="icon">👤</span>
            <span>Профиль</span>
        </button>
    </aside>

    <main class="workspace">
        <header class="topbar">
            <div class="brand">Graf<span>.com</span></div>
            <button class="btn-build" id="download-btn" style="padding:7px 14px; font-size:13px;">📥 Скачать PNG</button>
        </header>

        <section id="view-create" class="view-panel active">
            <div class="chart-box">
                <div class="chart-title" id="chart-title">Олимпиады БВИ (балл ЕГЭ для подтверждения)</div>
                <div class="canvas-wrap">
                    <canvas id="mainChart"></canvas>
                </div>
            </div>

            <form class="prompt-bar" id="prompt-form">
                <input type="text" id="prompt-input" placeholder="Например: Чипсы Lays: Янв=120, Фев=135, Мар=150 или Задачи: 5, 12, 19, 28" required>
                <button type="submit" class="btn-build">Построить</button>
            </form>
        </section>

        <section id="view-my" class="view-panel">
            <h3>📊 Мои графики из PostgreSQL</h3>
            <div id="saved-list">
                <?php if (empty($savedCharts)): ?>
                    <p style="color:var(--text-muted)">Пока нет сохранённых графиков — опиши первый на главном экране!</p>
                <?php else: ?>
                    <?php foreach ($savedCharts as $row): ?>
                        <div class="saved-item"
                             data-title="<?= htmlspecialchars($row['title']) ?>"
                             data-labels='<?= htmlspecialchars($row['labels']) ?>'
                             data-values='<?= htmlspecialchars($row['values']) ?>'>
                            <span>📈 <?= htmlspecialchars($row['title']) ?></span>
                            <b>Открыть →</b>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section id="view-search" class="view-panel">
            <h3>🔍 Быстрые шаблоны</h3>
            <div class="saved-item preset-item" data-query="Олимпиады БВИ: Технокубок=75, Шаг=80, Физтех=85, Высшая проба=88, ВсОШ=100">
                <span>🎓 Олимпиады БВИ (МГТУ / Физтех / Высшая проба)</span><b>Построить →</b>
            </div>
            <div class="saved-item preset-item" data-query="Мой прогресс по задачам: Пн=4, Вт=9, Ср=7, Чт=15, Пт=11, Сб=22, Вс=30">
                <span>📈 Прогресс по задачам за неделю</span><b>Построить →</b>
            </div>
        </section>

        <section id="view-profile" class="view-panel">
            <h3>👤 Профиль пользователя</h3>
            <div class="chart-box" style="flex:0;">
                <p><b>Аккаунт:</b> ddjkas</p>
                <p><b>Графиков в базе PostgreSQL:</b> <?= count($savedCharts) ?></p>
            </div>
        </section>
    </main>

    <script src="app.js"></script>
</body>
</html>
