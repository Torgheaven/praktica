const API = 'api.php';

const formatPrice = (num) => new Intl.NumberFormat('ru-RU').format(num) + ' ₽';

const hallSelect = document.getElementById('hallSelect');
const dateInput = document.getElementById('dateInput');
const timeInput = document.getElementById('timeInput');
const durationInput = document.getElementById('durationInput');
const promocodeInput = document.getElementById('promocodeInput');
const serviceCheckboxes = document.querySelectorAll('.service-checkbox');
const scheduleGrid = document.getElementById('scheduleGrid');
const scheduleDateLabel = document.getElementById('scheduleDateLabel');
const slotError = document.getElementById('slotError');

function updateCalculator() {
    if (!hallSelect) return;

    const basePrice = parseFloat(hallSelect.options[hallSelect.selectedIndex].dataset.price);
    const duration = parseInt(durationInput.value);
    const date = dateInput.value;

    let servicesPrice = 0;
    serviceCheckboxes.forEach(cb => {
        if (cb.checked) servicesPrice += parseFloat(cb.dataset.price);
    });

    let hourPrice = basePrice;
    if (date) {
        const dayOfWeek = new Date(date).getDay();
        if (dayOfWeek === 0 || dayOfWeek === 6) {
            hourPrice = basePrice * 1.2;
        }
    }

    let total = (hourPrice * duration) + servicesPrice;
    let discount = 0;

    const promo = promocodeInput.value.trim().toUpperCase();
    if (promo === 'SALE10') {
        discount = total * 0.10;
    } else if (promo === 'LAB500') {
        discount = 500;
    }
    
    total = Math.max(0, total - discount);

    document.getElementById('calcBase').textContent = formatPrice(hourPrice * duration);
    document.getElementById('calcServices').textContent = formatPrice(servicesPrice);
    
    const discountRow = document.getElementById('calcDiscountRow');
    if (discount > 0) {
        document.getElementById('calcDiscount').textContent = '-' + formatPrice(discount);
        discountRow.classList.remove('d-none');
    } else {
        discountRow.classList.add('d-none');
    }
    document.getElementById('calcTotal').textContent = formatPrice(total);
}

async function loadSchedule() {
    if (!hallSelect || !scheduleGrid) return;
    const hallId = hallSelect.value;
    const date = dateInput.value;
    
    if (!date) return;

    const d = new Date(date);
    scheduleDateLabel.textContent = d.toLocaleDateString('ru-RU');

    scheduleGrid.innerHTML = '<div class="spinner-border spinner-border-sm"></div> Загрузка...';

    try {
        const res = await fetch(`${API}?action=get_schedule&hall_id=${hallId}&date=${date}`);
        const data = await res.json();

        if (!data.success) throw new Error(data.message);

        let html = '';
        for (let hour = 9; hour <= 22; hour++) {
            const timeStr = hour.toString().padStart(2, '0') + ':00';
            const isBooked = data.booked_hours.includes(hour);
            
            const badgeClass = isBooked ? 'bg-danger text-white' : 'bg-success text-white';
            const cursor = isBooked ? 'not-allowed' : 'pointer';
            const opacity = isBooked ? '0.6' : '1';
            
            html += `
                <div class="badge ${badgeClass} p-2 slot-badge" 
                     style="cursor:${cursor}; opacity:${opacity}; width: 50px;"
                     data-time="${timeStr}" data-booked="${isBooked}">
                    ${timeStr}
                </div>
            `;
        }
        scheduleGrid.innerHTML = html;

        document.querySelectorAll('.slot-badge').forEach(slot => {
            if (slot.dataset.booked === 'false') {
                slot.addEventListener('click', () => {
                    timeInput.value = slot.dataset.time;
                    slotError.classList.add('d-none');
                    updateCalculator();
                });
            }
        });

    } catch (e) {
        scheduleGrid.innerHTML = `<div class="text-danger">Ошибка: ${e.message}</div>`;
    }
}

const bookingForm = document.getElementById('bookingForm');
if (bookingForm) {
    bookingForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const spinner = document.getElementById('bookSpinner');
        const errBox = document.getElementById('formError');
        
        spinner.classList.remove('d-none');
        errBox.classList.add('d-none');
        slotError.classList.add('d-none');

        const selectedServices = [];
        serviceCheckboxes.forEach(cb => {
            if (cb.checked) selectedServices.push(cb.value);
        });

        const fd = new FormData(bookingForm);

        fd.delete('options[]');
        selectedServices.forEach(id => fd.append('options[]', id));

        try {
            const res = await fetch(`${API}?action=create_booking`, { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                alert('Заявка успешно создана! Сумма: ' + formatPrice(data.total));
                location.href = 'cabinet.php';
            } else if (data.errors) {
                Object.entries(data.errors).forEach(([f, m]) => {
                    const box = document.querySelector(`[data-err="${f}"]`);
                    if (box) box.textContent = m;
                });
            } else {
                if (data.message && data.message.includes('занято')) {
                    slotError.classList.remove('d-none');
                } else {
                    errBox.textContent = data.message || 'Ошибка';
                    errBox.classList.remove('d-none');
                }
            }
        } catch (err) {
            errBox.textContent = 'Сетевая ошибка: ' + err.message;
            errBox.classList.remove('d-none');
        } finally {
            spinner.classList.add('d-none');
        }
    });
}
if (bookingForm) {
    hallSelect.addEventListener('change', () => { loadSchedule(); updateCalculator(); });
    dateInput.addEventListener('change', () => { loadSchedule(); updateCalculator(); });
    timeInput.addEventListener('change', updateCalculator);
    durationInput.addEventListener('change', updateCalculator);
    promocodeInput.addEventListener('input', updateCalculator);
    serviceCheckboxes.forEach(cb => cb.addEventListener('change', updateCalculator));

    loadSchedule();
    updateCalculator();
}