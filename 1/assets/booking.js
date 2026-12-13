const API = 'api.php';

const bookingForm = document.getElementById('bookingForm');
if (bookingForm) {
  bookingForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    bookingForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    bookingForm.querySelectorAll('[data-err]').forEach(el => el.textContent = '');
    const fe = document.getElementById('formError');
    fe.classList.add('d-none');

    const spinner = document.getElementById('bookSpinner');
    spinner.classList.remove('d-none');

    const fd = new FormData(bookingForm);
    try {
      const res = await fetch(`${API}?action=create_booking`, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        alert('Заявка отправлена!');
        location.href = 'cabinet.php';
      } else if (data.errors) {
        Object.entries(data.errors).forEach(([f, m]) => {
          const input = bookingForm.querySelector(`[name="${f}"]`);
          const box = bookingForm.querySelector(`[data-err="${f}"]`);
          if (input) input.classList.add('is-invalid');
          if (box) box.textContent = m;
        });
      } else {
        fe.textContent = data.message || 'Ошибка';
        fe.classList.remove('d-none');
      }
    } catch (err) {
      fe.textContent = 'Сетевая ошибка: ' + err.message;
      fe.classList.remove('d-none');
    } finally {
      spinner.classList.add('d-none');
    }
  });
}

const reviewModalEl = document.getElementById('reviewModal');
if (reviewModalEl) {
  const modal = new bootstrap.Modal(reviewModalEl);
  const reviewForm = document.getElementById('reviewForm');

  document.querySelectorAll('.review-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      reviewForm.reset();
      reviewForm.querySelector('[name="booking_id"]').value = btn.dataset.id;
      document.getElementById('reviewError').classList.add('d-none');
      modal.show();
    });
  });

  reviewForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(reviewForm);
    const err = document.getElementById('reviewError');
    err.classList.add('d-none');
    try {
      const res = await fetch(`${API}?action=add_review`, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) { location.reload(); }
      else { err.textContent = data.message || 'Ошибка'; err.classList.remove('d-none'); }
    } catch (e2) {
      err.textContent = 'Сетевая ошибка: ' + e2.message;
      err.classList.remove('d-none');
    }
  });
}