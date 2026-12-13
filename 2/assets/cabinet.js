const API = 'api.php';
async function loadNotifications() {
    try {
        const res = await fetch(`${API}?action=get_notifications`);
        const data = await res.json();
        if (!data.success) return;

        const count = data.unread_count;
        const badge = document.getElementById('notifCount');
        if (count > 0) {
            badge.textContent = count;
            badge.classList.remove('d-none');
        } else {
            badge.classList.add('d-none');
        }

        const list = document.getElementById('notifList');
        if (data.notifications.length === 0) {
            list.innerHTML = '<div class="text-center text-secondary py-3">Нет уведомлений</div>';
        } else {
            list.innerHTML = data.notifications.map(n => `
                <div class="border-bottom pb-2 mb-2 ${n.is_read == 0 ? 'fw-bold' : ''}">
                    <div class="small text-secondary">${new Date(n.created_at).toLocaleString('ru-RU')}</div>
                    <div>${n.message}</div>
                </div>
            `).join('');
            fetch(`${API}?action=read_notifications`, { method: 'POST' });
        }
    } catch(e) { console.error(e); }
}

const profileForm = document.getElementById('profileForm');
if (profileForm) {
    profileForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(profileForm);
        profileForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        
        const res = await fetch(`${API}?action=update_profile`, { method: 'POST', body: fd });
        const data = await res.json();
        
        if (data.success) {
            alert('Данные сохранены');
        } else if (data.errors) {
            Object.entries(data.errors).forEach(([f, m]) => {
                const input = profileForm.querySelector(`[name="${f}"]`);
                const box = profileForm.querySelector(`[data-err="${f}"]`);
                if (input) input.classList.add('is-invalid');
                if (box) box.textContent = m;
            });
        }
    });
}

const passwordForm = document.getElementById('passwordForm');
if (passwordForm) {
    passwordForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(passwordForm);
        passwordForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        
        const res = await fetch(`${API}?action=change_password`, { method: 'POST', body: fd });
        const data = await res.json();
        
        if (data.success) {
            alert('Пароль изменен');
            passwordForm.reset();
        } else if (data.errors) {
            Object.entries(data.errors).forEach(([f, m]) => {
                const input = passwordForm.querySelector(`[name="${f}"]`);
                const box = passwordForm.querySelector(`[data-err="${f}"]`);
                if (input) input.classList.add('is-invalid');
                if (box) box.textContent = m;
            });
        }
    });
}

document.querySelectorAll('.cancel-booking-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        if (!confirm('Вы уверены, что хотите отменить заявку?')) return;
        const fd = new FormData();
        fd.append('booking_id', btn.dataset.id);
        const res = await fetch(`${API}?action=cancel_booking`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) location.reload();
        else alert(data.message);
    });
});

const editBookingModalEl = document.getElementById('editBookingModal');
if (editBookingModalEl) {
    const editModal = new bootstrap.Modal(editBookingModalEl);
    const editForm = document.getElementById('editBookingForm');
    
    document.querySelectorAll('.edit-booking-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            editForm.reset();
            editForm.querySelector('[name="booking_id"]').value = btn.dataset.id;
            editForm.querySelector('[name="new_date"]').value = btn.dataset.date;
            editForm.querySelector('[name="new_time"]').value = btn.dataset.time;
            editForm.querySelector('[name="new_duration"]').value = btn.dataset.duration;
            document.getElementById('editBookingError').classList.add('d-none');
            editModal.show();
        });
    });

    editForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(editForm);
        const errBox = document.getElementById('editBookingError');
        errBox.classList.add('d-none');
        
        const res = await fetch(`${API}?action=reschedule_booking`, { method: 'POST', body: fd });
        const data = await res.json();
        
        if (data.success) location.reload();
        else { errBox.textContent = data.message; errBox.classList.remove('d-none'); }
    });
}

const reviewModalEl = document.getElementById('reviewModal');
if (reviewModalEl) {
    const reviewModal = new bootstrap.Modal(reviewModalEl);
    const reviewForm = document.getElementById('reviewForm');

    document.querySelectorAll('.review-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            reviewForm.reset();
            reviewForm.querySelector('[name="booking_id"]').value = btn.dataset.id;
            reviewModal.show();
        });
    });

    reviewForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(reviewForm);
        const res = await fetch(`${API}?action=add_review`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            alert('Спасибо за отзыв! Он появится на главной странице после проверки администратором.');
            location.reload();
        } else {
            alert(data.message || 'Ошибка');
        }
    });
}
const editReviewModalEl = document.getElementById('editReviewModal');
if (editReviewModalEl) {
    const editReviewModal = new bootstrap.Modal(editReviewModalEl);
    const editReviewForm = document.getElementById('editReviewForm');
    
    document.querySelectorAll('.edit-review-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            editReviewForm.querySelector('[name="booking_id"]').value = btn.dataset.bid;
            editReviewForm.querySelector('[name="rating"]').value = btn.dataset.rating;
            editReviewForm.querySelector('[name="comment"]').value = btn.dataset.comment;
            editReviewModal.show();
        });
    });

    editReviewForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(editReviewForm);
        const res = await fetch(`${API}?action=update_review`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) location.reload();
        else alert(data.message);
    });
}

document.querySelectorAll('.delete-review-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        if (!confirm('Удалить отзыв?')) return;
        const fd = new FormData();
        fd.append('booking_id', btn.dataset.bid);
        const res = await fetch(`${API}?action=delete_review`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) location.reload();
        else alert(data.message);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    loadNotifications();
});