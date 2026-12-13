const API = 'api.php';
let pieChart = null;
let lineChart = null;
let currentView = 'table';

async function loadStats() {
    try {
        const res = await fetch(`${API}?action=admin_stats`);
        const data = await res.json();
        
        if (!data.success) {
            console.error('Ошибка API (stats):', data.message);
            return;
        }

        document.getElementById('kpiTotal').textContent = data.kpi.total;
        document.getElementById('kpiNew').textContent = data.kpi.new;
        document.getElementById('kpiToday').textContent = data.kpi.today;
        document.getElementById('kpiPaid').textContent = data.kpi.paid_pct + '%';
        if (typeof Chart === 'undefined') return;
        
        const pieCtx = document.getElementById('pieChart');
        if (pieCtx) {
            if (pieChart) pieChart.destroy();
            pieChart = new Chart(pieCtx, {
                type: 'doughnut',
                data: {
                    labels: data.byHall.map(r => r.name),
                    datasets: [{ data: data.byHall.map(r => +r.cnt), backgroundColor: ['#dfe6e9', '#6c5ce7', '#e17055'] }]
                },
                options: { plugins: { legend: { labels: { color: '#222' } } } }
            });
        }

        const lineCtx = document.getElementById('lineChart');
        if (lineCtx) {
            if (lineChart) lineChart.destroy();
            const dayMap = { 'Monday':'Пн', 'Tuesday':'Вт', 'Wednesday':'Ср', 'Thursday':'Чт', 'Friday':'Пт', 'Saturday':'Сб', 'Sunday':'Вс', 'Среда':'Ср', 'Понедельник':'Пн' };
            const labels = data.byDay.map(r => dayMap[r.d] || r.d);
            const values = data.byDay.map(r => +r.cnt);

            lineChart = new Chart(lineCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{ label: 'Заявок', data: values, borderColor: '#6c5ce7', backgroundColor: 'rgba(108,92,231,0.2)', fill: true }]
                },
                options: {
                    plugins: { legend: { labels: { color: '#222' } } },
                    scales: {
                        x: { ticks: { color: '#555' }, grid: { color: '#ddd' } },
                        y: { ticks: { color: '#555' }, grid: { color: '#ddd' }, beginAtZero: true }
                    }
                }
            });
        }
    } catch (e) {
        console.error('Критическая ошибка в loadStats:', e);
    }
}

async function loadBookings() {
    const container = document.getElementById('bookingsContainer');
    if (!container) return;

    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border"></div> Загрузка…</div>';

    try {
        const params = new URLSearchParams({
            action: 'admin_bookings',
            status: document.getElementById('fStatus')?.value || '',
            hall_id: document.getElementById('fHall')?.value || '',
            date: document.getElementById('fDate')?.value || '',
            search: document.getElementById('fSearch')?.value || ''
        });

        const res = await fetch(`${API}?${params}`);
        const data = await res.json();

        if (!data.success) {
            container.innerHTML = `<div class="alert alert-danger">Ошибка: ${data.message}</div>`;
            return;
        }

        if (!data.bookings || data.bookings.length === 0) {
            container.innerHTML = '<div class="alert alert-secondary">Заявок не найдено</div>';
            return;
        }

        if (currentView === 'table') {
            let html = `<div class="table-responsive">
                <table class="table table-bordered align-middle">
                <thead><tr>
                    <th>#</th><th>ФИО</th><th>Телефон</th><th>Зал</th><th>Дата</th><th>Статус</th><th>Действие</th>
                </tr></thead><tbody>`;
            
            data.bookings.forEach(b => {
                html += `<tr>
                    <td>${b.id}</td>
                    <td>${b.full_name}</td>
                    <td>${b.phone}</td>
                    <td>${b.hall_name}</td>
                    <td>${new Date(b.start_datetime).toLocaleString('ru-RU')}</td>
                    <td>${b.status}</td>
                    <td>
                        <select class="form-select form-select-sm status-select" data-id="${b.id}">
                            <option value="new" ${b.status === 'new' ? 'selected' : ''}>Новая</option>
                            <option value="scheduled" ${b.status === 'scheduled' ? 'selected' : ''}>Съёмка назначена</option>
                            <option value="completed" ${b.status === 'completed' ? 'selected' : ''}>Завершено</option>
                            <option value="cancelled" ${b.status === 'cancelled' ? 'selected' : ''}>Отменено</option>
                        </select>
                    </td>
                </tr>`;
            });
            html += '</tbody></table></div>';
            container.innerHTML = html;
        } else {
            let html = '<div class="row g-3">';
            data.bookings.forEach(b => {
                html += `<div class="col-12 col-md-6"><div class="card p-3">
                    <b>${b.full_name}</b> (${b.phone})<br>
                    ${b.hall_name}<br>
                    ${new Date(b.start_datetime).toLocaleString('ru-RU')}
                    <hr>
                    <select class="form-select form-select-sm status-select" data-id="${b.id}">
                        <option value="new" ${b.status === 'new' ? 'selected' : ''}>Новая</option>
                        <option value="scheduled" ${b.status === 'scheduled' ? 'selected' : ''}>Съёмка назначена</option>
                        <option value="completed" ${b.status === 'completed' ? 'selected' : ''}>Завершено</option>
                        <option value="cancelled" ${b.status === 'cancelled' ? 'selected' : ''}>Отменено</option>
                    </select>
                </div></div>`;
            });
            html += '</div>';
            container.innerHTML = html;
        }

        container.querySelectorAll('.status-select').forEach(sel => {
            sel.addEventListener('change', async function() {
                const id = this.dataset.id;
                const status = this.value;
                
                const fd = new FormData();
                fd.append('id', id);
                fd.append('status', status);

                try {
                    const r = await fetch(`${API}?action=update_status`, { method: 'POST', body: fd });
                    const d = await r.json();
                    if (d.success) {
                        // Можно добавить визуальное подтверждение, например, зеленую рамку
                        this.style.borderColor = 'green';
                        setTimeout(() => this.style.borderColor = '', 1000);
                    } else {
                        alert('Ошибка: ' + d.message);
                    }
                } catch (e) {
                    alert('Ошибка сети');
                }
            });
        });
    } catch (e) {
        console.error('Ошибка в loadBookings:', e);
        container.innerHTML = '<div class="alert alert-danger">Ошибка соединения с сервером</div>';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadStats();
    loadBookings();

    const filterIds = ['fStatus', 'fHall', 'fDate'];
    filterIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', loadBookings);
    });

    const searchInput = document.getElementById('fSearch');
    if (searchInput) {
        let timer;
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(loadBookings, 500);
        });
    }

    const resetBtn = document.getElementById('fReset');
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (document.getElementById('fSearch')) document.getElementById('fSearch').value = '';
            if (document.getElementById('fStatus')) document.getElementById('fStatus').value = '';
            if (document.getElementById('fHall')) document.getElementById('fHall').value = '';
            if (document.getElementById('fDate')) document.getElementById('fDate').value = '';
            loadBookings();
        });
    }

    const viewBtn = document.getElementById('viewToggle');
    if (viewBtn) {
        viewBtn.addEventListener('click', () => {
            currentView = currentView === 'table' ? 'cards' : 'table';
            loadBookings();
        });
    }
});
async function loadHallsAdmin() {
    const tbody = document.getElementById('hallsTableBody');
    if (!tbody) return;
    const res = await fetch(`${API}?action=admin_halls`);
    const data = await res.json();
    if (!data.success) return;

    tbody.innerHTML = data.halls.map(h => `
        <tr>
            <td>${h.id}</td>
            <td>${h.name}</td>
            <td>${h.price_per_hour} ₽</td>
            <td>
                <button class="btn btn-sm btn-outline-primary" onclick='editHall(${JSON.stringify(h)})'>Ред.</button>
            </td>
        </tr>
    `).join('');
}

function clearHallForm() {
    document.getElementById('hallForm').reset();
    document.getElementById('hallForm').querySelector('[name="id"]').value = '';
}
function editHall(h) {
    const form = document.getElementById('hallForm');
    form.querySelector('[name="id"]').value = h.id;
    form.querySelector('[name="name"]').value = h.name;
    form.querySelector('[name="price"]').value = h.price_per_hour;
    form.querySelector('[name="description"]').value = h.description || '';
    new bootstrap.Modal(document.getElementById('hallFormModal')).show();
}
document.getElementById('hallForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${API}?action=save_hall`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) { location.reload(); } else alert(data.message);
});

async function loadServicesAdmin() {
    const tbody = document.getElementById('servicesTableBody');
    if (!tbody) return;
    const res = await fetch(`${API}?action=admin_services`);
    const data = await res.json();
    if (!data.success) return;

    tbody.innerHTML = data.services.map(s => `
        <tr>
            <td>${s.id}</td>
            <td>${s.name}</td>
            <td>${s.price} ₽</td>
            <td>${s.is_active == 1 ? 'Активна' : 'Скрыта'}</td>
            <td><button class="btn btn-sm btn-outline-primary" onclick='editService(${JSON.stringify(s)})'>Ред.</button></td>
        </tr>
    `).join('');
}
function clearServiceForm() {
    document.getElementById('serviceForm').reset();
    document.getElementById('serviceForm').querySelector('[name="id"]').value = '';
}
function editService(s) {
    const form = document.getElementById('serviceForm');
    form.querySelector('[name="id"]').value = s.id;
    form.querySelector('[name="name"]').value = s.name;
    form.querySelector('[name="price"]').value = s.price;
    new bootstrap.Modal(document.getElementById('serviceFormModal')).show();
}
document.getElementById('serviceForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${API}?action=save_service`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) { location.reload(); } else alert(data.message);
});

async function loadPromoAdmin() {
    const tbody = document.getElementById('promoTableBody');
    if (!tbody) return;
    const res = await fetch(`${API}?action=admin_promocodes`);
    const data = await res.json();
    if (!data.success) return;

    tbody.innerHTML = data.promocodes.map(p => `
        <tr>
            <td>${p.code}</td>
            <td>${p.discount_value} ${p.discount_type === 'percent' ? '%' : '₽'}</td>
            <td>${p.valid_until}</td>
            <td>${p.times_used} / ${p.usage_limit || '∞'}</td>
        </tr>
    `).join('');
}
function clearPromoForm() { document.getElementById('promoForm').reset(); }
document.getElementById('promoForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${API}?action=save_promocode`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) { location.reload(); } else alert(data.message);
});

async function loadReviewsAdmin() {
    const tbody = document.getElementById('reviewsTableBody');
    if (!tbody) return;
    const res = await fetch(`${API}?action=admin_reviews`);
    const data = await res.json();
    if (!data.success) return;

    tbody.innerHTML = data.reviews.map(r => `
        <tr>
            <td>${r.id}</td>
            <td>${r.full_name}</td>
            <td>${r.rating} ★</td>
            <td>${r.comment}</td>
            <td>${r.is_approved == 1 ? '<span class="badge bg-success">Опубликован</span>' : '<span class="badge bg-secondary">Скрыт</span>'}</td>
            <td>
                <button class="btn btn-sm ${r.is_approved == 1 ? 'btn-outline-danger' : 'btn-outline-success'}" onclick="toggleReview(${r.id}, ${r.is_approved})">
                    ${r.is_approved == 1 ? 'Скрыть' : 'Одобрить'}
                </button>
            </td>
        </tr>
    `).join('');
}
async function toggleReview(id, currentStatus) {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('status', currentStatus == 1 ? 0 : 1);
    const res = await fetch(`${API}?action=toggle_review`, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) loadReviewsAdmin();
}

document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
    tab.addEventListener('shown.bs.tab', (e) => {
        const target = e.target.getAttribute('data-bs-target');
        if (target === '#tab-halls') loadHallsAdmin();
        if (target === '#tab-services') loadServicesAdmin();
        if (target === '#tab-promo') loadPromoAdmin();
        if (target === '#tab-reviews') loadReviewsAdmin();
    });
});