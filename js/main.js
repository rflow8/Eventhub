// =============================================
//   EVENT MANAGEMENT SYSTEM - MAIN JS
// =============================================

document.addEventListener('DOMContentLoaded', function () {

    // ---- THEME (Cookie-based) ----
    const savedTheme = getCookie('theme') || 'light';
    applyTheme(savedTheme);

    // ---- HAMBURGER MENU ----
    const hamburger = document.querySelector('.hamburger');
    const navLinks  = document.querySelector('.nav-links');

    if (hamburger) {
        hamburger.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });
    }

    // ---- FLASH MESSAGE AUTO-HIDE ----
    const flash = document.querySelector('.flash-msg');
    if (flash) {
        setTimeout(() => {
            flash.style.opacity = '0';
            flash.style.transition = 'opacity 0.5s';
            setTimeout(() => flash.remove(), 500);
        }, 4000);
    }

    // ---- FORM VALIDATION ----
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            if (!validateForm(form)) e.preventDefault();
        });

        // Real-time validation
        form.querySelectorAll('[required]').forEach(field => {
            field.addEventListener('blur', () => validateField(field));
            field.addEventListener('input', () => clearError(field));
        });
    });

    // ---- MODAL ----
    document.querySelectorAll('[data-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-modal');
            const modal = document.getElementById(id);
            if (modal) modal.classList.add('active');
        });
    });

    document.querySelectorAll('.modal-close, .modal-overlay').forEach(el => {
        el.addEventListener('click', function (e) {
            if (e.target === this) {
                document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
            }
        });
    });

    // ---- SEARCH FILTER ----
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(filterEvents, 300));
    }

    const categoryFilter = document.getElementById('categoryFilter');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterEvents);
    }

    // ---- CONFIRM DELETE ----
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', function (e) {
            const msg = this.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // ---- IMAGE PREVIEW ----
    const fileInput = document.getElementById('eventImage');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = e => {
                    let preview = document.getElementById('imgPreview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.id = 'imgPreview';
                        preview.style.cssText = 'width:100%;max-height:200px;object-fit:cover;border-radius:8px;margin-top:0.5rem;';
                        fileInput.parentNode.appendChild(preview);
                    }
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
});

// =============================================
//   FORM VALIDATION
// =============================================

function validateForm(form) {
    let valid = true;
    form.querySelectorAll('[required]').forEach(field => {
        if (!validateField(field)) valid = false;
    });

    // Password match
    const pw1 = form.querySelector('[name="password"]');
    const pw2 = form.querySelector('[name="confirm_password"]');
    if (pw1 && pw2 && pw1.value !== pw2.value) {
        showError(pw2, 'Passwords do not match');
        valid = false;
    }

    return valid;
}

function validateField(field) {
    clearError(field);
    const val = field.value.trim();

    if (field.hasAttribute('required') && !val) {
        showError(field, 'This field is required');
        return false;
    }

    if (field.type === 'email' && val) {
        const emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailReg.test(val)) {
            showError(field, 'Please enter a valid email address');
            return false;
        }
    }

    if (field.name === 'password' && val) {
        if (val.length < 6) {
            showError(field, 'Password must be at least 6 characters');
            return false;
        }
    }

    if (field.type === 'tel' && val) {
        if (!/^\+?[\d\s\-()]{7,15}$/.test(val)) {
            showError(field, 'Please enter a valid phone number');
            return false;
        }
    }

    return true;
}

function showError(field, msg) {
    field.classList.add('error');
    let err = field.nextElementSibling;
    if (!err || !err.classList.contains('form-error')) {
        err = document.createElement('span');
        err.className = 'form-error';
        field.parentNode.insertBefore(err, field.nextSibling);
    }
    err.textContent = msg;
    err.classList.add('show');
}

function clearError(field) {
    field.classList.remove('error');
    const err = field.nextElementSibling;
    if (err && err.classList.contains('form-error')) err.classList.remove('show');
}

// =============================================
//   SEARCH & FILTER
// =============================================

function filterEvents() {
    const searchVal  = (document.getElementById('searchInput')?.value || '').toLowerCase();
    const catVal     = (document.getElementById('categoryFilter')?.value || '').toLowerCase();
    const cards      = document.querySelectorAll('.event-card');

    cards.forEach(card => {
        const title = (card.dataset.title || '').toLowerCase();
        const cat   = (card.dataset.category || '').toLowerCase();
        const matchSearch = !searchVal || title.includes(searchVal);
        const matchCat    = !catVal    || cat === catVal;
        card.style.display = (matchSearch && matchCat) ? '' : 'none';
    });

    const visible = [...cards].filter(c => c.style.display !== 'none');
    let noResult = document.getElementById('noResults');
    if (visible.length === 0) {
        if (!noResult) {
            noResult = document.createElement('p');
            noResult.id = 'noResults';
            noResult.style.cssText = 'text-align:center;color:#64748b;padding:2rem;width:100%;';
            noResult.textContent = 'No events found.';
            cards[0]?.parentNode.appendChild(noResult);
        }
        noResult.style.display = '';
    } else if (noResult) {
        noResult.style.display = 'none';
    }
}

// =============================================
//   COOKIE HELPERS
// =============================================

function setCookie(name, value, days = 30) {
    const expires = new Date(Date.now() + days * 864e5).toUTCString();
    document.cookie = `${name}=${encodeURIComponent(value)};expires=${expires};path=/;SameSite=Lax`;
}

function getCookie(name) {
    return document.cookie.split('; ').reduce((r, c) => {
        const [k, v] = c.split('=');
        return k === name ? decodeURIComponent(v) : r;
    }, '');
}

function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    const btn = document.getElementById('themeToggle');
    if (btn) btn.textContent = theme === 'dark' ? '☀️ Light' : '🌙 Dark';
}

function toggleTheme() {
    const current = getCookie('theme') || 'light';
    const next    = current === 'light' ? 'dark' : 'light';
    setCookie('theme', next);
    applyTheme(next);

    // Sync with server
    fetch('includes/set_preference.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `theme=${next}`
    });
}

// =============================================
//   UTILITIES
// =============================================

function debounce(fn, delay) {
    let timer;
    return function (...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), delay);
    };
}

function formatDate(dateStr) {
    return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric', month: 'long', day: 'numeric'
    });
}
