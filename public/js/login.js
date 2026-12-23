// Interaksi UI halaman login terpadu (Pemilik & Penghuni) & Integrasi Token ke LocalStorage.

const $ = (id) => document.getElementById(id);
const login = $("login");

// ---------- Tampilkan / sembunyikan kata sandi ----------
$("toggle-pw").addEventListener("click", () => {
  const input = $("password");
  const show = input.type === "password";
  input.type = show ? "text" : "password";
  $("toggle-pw").setAttribute("aria-label", show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
  $("toggle-pw").querySelector("use").setAttribute("href", show ? "#i-eyeoff" : "#i-eye");
});

// ---------- State login gagal ----------
function showLoginError({ email = true, password = true, message = "Kata sandi tidak cocok" } = {}) {
  $("field-email").classList.toggle("has-error", email);
  $("field-password").classList.toggle("has-error", password);
  $("login-error").querySelector("span").textContent = message;
  $("login-error").hidden = false;
  login.classList.add("is-error");
}

function clearLoginError() {
  ["field-email", "field-password"].forEach((id) => $(id).classList.remove("has-error"));
  $("login-error").hidden = true;
  login.classList.remove("is-error");
}

// Hapus tanda error begitu pengguna mengetik ulang
["email", "password"].forEach((id) => $(id).addEventListener("input", clearLoginError));

// Error dari server (Laravel)
if (login.dataset.error) {
  showLoginError({ message: login.dataset.error });
}

// Pratinjau tanpa backend: /login?state=error
if (new URLSearchParams(location.search).get("state") === "error") {
  $("email").value = "pemilik@gmail.com";
  $("password").value = "salah123";
  $("toggle-pw").click();
  showLoginError();
}

// ---------- UNIFIED LOGIN: simpan token API untuk pemilik, lalu tetap lanjutkan web session ----------
// Jika akun adalah penghuni (atau API 401), token dibersihkan lalu form tetap di-submit ke POST /login
// sehingga AuthController::login() memvalidasi & mengarahkan otomatis ke /dashboard atau /penghuni/dashboard.
const loginForm = $("login-form");
if (loginForm) {
  loginForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const btnSubmit = $("btn-submit");
    if (btnSubmit.disabled) return;
    btnSubmit.disabled = true;

    const fetcher = window.KostProUI?.fetchWithTimeout
      ? (url, opts) => window.KostProUI.fetchWithTimeout(url, opts, 8000)
      : fetch;

    try {
      const res = await fetcher("/api/login", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json"
        },
        body: JSON.stringify({ email: $("email").value, password: $("password").value })
      });

      const data = await res.json().catch(() => ({}));

      if (res.ok && data.data && data.data.token) {
        localStorage.setItem("token", data.data.token);
      } else {
        localStorage.removeItem("token");
      }

      // Lanjutkan autentikasi sesi web untuk kedua role (Pemilik & Penghuni).
      loginForm.submit();
    } catch (err) {
      // Jika jaringan tidak bisa menjangkau /api/login, tetap coba submit form web atau tampilkan galat.
      if (navigator.onLine === false) {
        btnSubmit.disabled = false;
        showLoginError({ message: "Koneksi terputus. Periksa jaringan Anda lalu coba lagi." });
        return;
      }
      localStorage.removeItem("token");
      loginForm.submit();
    }
  });
}

/* ---- Pesan "wajib diisi" (ganti gelembung bawaan browser) ---- */
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('btn-submit');
    var form = btn && btn.form;
    if (!form) return;

    form.noValidate = true;

    function labelOf(field) {
        var l = field.querySelector('label');
        return l ? l.textContent.replace('*', '').replace(/\s+/g, ' ').trim() : 'Kolom ini';
    }
    function clearError(field) {
        field.classList.remove('has-error');
        var m = field.querySelector('.field-msg');
        if (m) m.remove();
    }
    function showError(field) {
        clearError(field);
        field.classList.add('has-error');
        var msg = document.createElement('p');
        msg.className = 'field-msg';
        msg.setAttribute('role', 'alert');
        msg.textContent = labelOf(field) + ' wajib diisi.';
        field.appendChild(msg);
    }

    form.addEventListener('submit', function (e) {
        var firstEmpty = null;
        form.querySelectorAll('.field').forEach(function (field) {
            var input = field.querySelector('input[required]');
            if (!input) return;
            if (input.value.trim() === '') {
                showError(field);
                if (!firstEmpty) firstEmpty = input;
            } else {
                clearError(field);
            }
        });
        if (firstEmpty) {
            e.preventDefault();
            e.stopImmediatePropagation();
            firstEmpty.focus();
        }
    }, true);

    form.addEventListener('input', function (e) {
        var field = e.target.closest && e.target.closest('.field');
        if (field && e.target.value.trim() !== '') clearError(field);
    });
});
