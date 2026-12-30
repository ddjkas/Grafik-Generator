// =========================================================
// 1. ПЕРЕКЛЮЧЕНИЕ ВКЛАДОК МЕНЮ (РАБОТАЕТ ВСЕГДА)
// =========================================================
function switchView(viewName) {
    document.querySelectorAll('.view-panel').forEach(p => {
        p.classList.remove('active');
        p.style.opacity = 0;
    });
    document.querySelectorAll('.side-btn').forEach(b => b.classList.remove('active'));

    const target = document.getElementById('view-' + viewName);
    if (target) {
        target.classList.add('active');
        setTimeout(() => { target.style.transition = 'opacity 0.25s ease'; target.style.opacity = 1; }, 10);
    }

    const activeBtn = document.querySelector(`.side-btn[data-view="${viewName}"]`);
    if (activeBtn) activeBtn.classList.add('active');
}

document.querySelectorAll('.side-btn').forEach(btn => {
    btn.addEventListener('click', () => switchView(btn.dataset.view));
});

// =========================================================
// 2. ИНИЦИАЛИЗАЦИЯ ГРАФИКА CHART.JS
// =========================================================
const canvas = document.getElementById('mainChart');
const ctx = canvas.getContext('2d');
let mainChart = null;

if (typeof Chart !== 'undefined') {
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(59, 130, 246, 0.38)');
    gradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)');

    mainChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Технокубок', 'Шаг в будущее', 'Физтех', 'Высшая проба', 'ВсОШ (Регион)', 'ВсОШ (Закл)'],
            datasets: [{
                label: 'Балл ЕГЭ для подтверждения БВИ',
                data: new Array(75, 80, 82, 85, 88, 100),
                borderColor: '#3b82f6',
                backgroundColor: gradient,
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointRadius: 5,
                pointHoverRadius: 8,
                pointBackgroundColor: '#f8fafc',
                pointBorderColor: '#3b82f6',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 950, easing: 'easeOutQuart' },
            scales: {
                x: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(255,255,255,0.06)' } },
                y: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(255,255,255,0.06)' } }
            },
            plugins: {
                legend: { labels: { color: '#f8fafc' } },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleColor: '#f8fafc',
                    bodyColor: '#38bdf8',
                    padding: 12,
                    cornerRadius: 10
                }
            }
        }
    });
} else {
    document.getElementById('chart-title').textContent = '⚠️ Проверь в index.php ссылку на /npm/chart.js';
}

// =========================================================
// 3. ОБНОВЛЕНИЕ ГРАФИКА И ОТПРАВКА ЗАПРОСА В API.PHP
// =========================================================
function updateChart(title, labels, values) {
    document.getElementById('chart-title').textContent = title;
    if (!mainChart) return;
    mainChart.data.labels = labels;
    mainChart.data.datasets[0].label = title;
    mainChart.data.datasets[0].data = values;
    mainChart.update();
}

async function sendQueryToPhp(query) {
    const btn = document.querySelector('#prompt-form .btn-build');
    const oldText = btn.textContent;
    btn.textContent = '⏳ ИИ думает...';
    btn.disabled = true;

    try {
        const response = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ query })
        });
        const data = await response.json();
        if (data.error) {
            alert('Ошибка: ' + data.error);
        } else {
            updateChart(data.title, data.labels, data.values);
        }
    } catch (err) {
        alert('Не удалось связаться с сервером api.php');
    } finally {
        btn.textContent = oldText;
        btn.disabled = false;
    }
}

document.getElementById('prompt-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const input = document.getElementById('prompt-input');
    const query = input.value.trim();
    if (!query) return;
    await sendQueryToPhp(query);
    input.value = '';
});

document.querySelectorAll('.preset-item').forEach(item => {
    item.addEventListener('click', async () => {
        switchView('create');
        await sendQueryToPhp(item.dataset.query);
    });
});

document.querySelectorAll('#saved-list .saved-item').forEach(item => {
    item.addEventListener('click', () => {
        switchView('create');
        updateChart(
            item.dataset.title,
            JSON.parse(item.dataset.labels),
            JSON.parse(item.dataset.values)
        );
    });
});

document.getElementById('download-btn').addEventListener('click', () => {
    const link = document.createElement('a');
    link.download = 'graf-com.png';
    link.href = canvas.toDataURL('image/png');
    link.click();
});
