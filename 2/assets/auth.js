const API = 'api.php';

function setErr(form, field, msg) {
  const input = form.querySelector(`[name="${field}"]`);
  const box = form.querySelector(`[data-err="${field}"]`);
  if (input) input.classList.add('is-invalid');
  if (box) box.textContent = msg;
}
function clearErrs(form) {
  form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
  form.querySelectorAll('[data-err]').forEach(el => el.textContent = '');
  const fe = form.querySelector('#formError');
  if (fe) { fe.classList.add('d-none'); fe.textContent = ''; }
}

const regForm = document.getElementById('registerForm');
if (regForm) {
  regForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearErrs(regForm);
    const fd = new FormData(regForm);
    const spinner = document.getElementById('regSpinner');
    spinner.classList.remove('d-none');

    try {
      const res = await fetch(`${API}?action=register`, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        location.href = 'login.php';
      } else if (data.errors) {
        Object.entries(data.errors).forEach(([f, m]) => setErr(regForm, f, m));
      } else {
        const fe = document.getElementById('formError');
        fe.textContent = data.message || 'Ошибка';
        fe.classList.remove('d-none');
      }
    } catch (err) {
      const fe = document.getElementById('formError');
      fe.textContent = 'Сетевая ошибка: ' + err.message;
      fe.classList.remove('d-none');
    } finally {
      spinner.classList.add('d-none');
    }
  });
}

const loginForm = document.getElementById('loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearErrs(loginForm);
    const fd = new FormData(loginForm);
    const spinner = document.getElementById('loginSpinner');
    if (spinner) spinner.classList.remove('d-none');

    try {
      const res = await fetch(`${API}?action=login`, { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        location.href = data.role === 'admin' ? 'admin.php' : 'cabinet.php';
      } else {
        const fe = document.getElementById('formError');
        fe.textContent = data.message || 'Ошибка входа';
        fe.classList.remove('d-none');
        loginForm.querySelectorAll('input').forEach(i => i.classList.add('is-invalid'));
      }
    } catch (err) {
      const fe = document.getElementById('formError');
      fe.textContent = 'Сетевая ошибка: ' + err.message;
      fe.classList.remove('d-none');
    } finally {
      if (spinner) spinner.classList.add('d-none');
    }
  });
}