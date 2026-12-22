let submitting = false;
let welcomeTimer;

function switchTab(tab) {
    if (submitting) return;
    document.querySelectorAll('[role="tab"]').forEach(button => {
        const active = button.id === `${tab}-choice`;
        button.classList.toggle('active', active);
        button.setAttribute('aria-selected', String(active));
        button.tabIndex = active ? 0 : -1;
    });
    document.querySelectorAll('.tab-content').forEach(panel => {
        const active = panel.id === `${tab}-tab`;
        panel.classList.toggle('active', active);
        panel.hidden = !active;
    });
    const feedback = document.getElementById('formFeedback');
    if (feedback) feedback.hidden = true;
}

function feedbackMessage(error) {
    if (error.name === 'AbortError') {
        return 'Koneksi memerlukan waktu lebih lama. Periksa ke petugas apakah kunjungan sudah tercatat sebelum mencoba lagi.';
    }
    if (error instanceof TypeError || error instanceof SyntaxError) {
        return 'Tidak dapat terhubung ke layanan. Coba lagi atau hubungi petugas; isianmu tetap tersimpan.';
    }
    return error.message;
}

function showWelcome(nama, details) {
    document.getElementById('welcomeName').textContent = nama;
    document.getElementById('welcomeDetails').textContent = details;
    document.getElementById('welcomeScreen').style.display = 'flex';
    if ('speechSynthesis' in window) {
        speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(`Selamat datang ${nama}`);
        utterance.lang = 'id-ID';
        utterance.rate = 0.9;
        speechSynthesis.speak(utterance);
    }
    clearTimeout(welcomeTimer);
    welcomeTimer = setTimeout(() => {
        document.getElementById('welcomeScreen').style.display = 'none';
        document.getElementById('studentForm').reset();
        document.getElementById('guestForm').reset();
        document.querySelector('.tab-content.active input:not([type="hidden"])')?.focus({ preventScroll: true });
    }, 3000);
}

async function submitVisit(event, type) {
    event.preventDefault();
    if (submitting) return;
    submitting = true;
    const form = event.target;
    const button = form.querySelector('button[type="submit"]');
    const originalContent = Array.from(button.childNodes, node => node.cloneNode(true));
    const feedback = document.getElementById('formFeedback');
    const data = new FormData(form);
    data.set('type', type);
    feedback.hidden = true;
    button.disabled = true;
    button.textContent = 'Mencatat kunjungan…';
    form.setAttribute('aria-busy', 'true');
    document.querySelectorAll('[role="tab"]').forEach(tab => { tab.disabled = true; });
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 15000);
    try {
        const response = await fetch('process_visit.php', {
            method: 'POST', body: data, signal: controller.signal,
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Kunjungan belum tercatat. Silakan coba lagi.');
        }
        const details = type === 'student'
            ? `${result.kelas} · ${result.jurusan} · ${result.activity}`
            : 'Tamu · Berkunjung';
        showWelcome(result.nama, details);
    } catch (error) {
        feedback.textContent = feedbackMessage(error);
        feedback.hidden = false;
    } finally {
        clearTimeout(timeout);
        submitting = false;
        button.disabled = false;
        button.replaceChildren(...originalContent);
        form.removeAttribute('aria-busy');
        document.querySelectorAll('[role="tab"]').forEach(tab => { tab.disabled = false; });
    }
}

function submitStudentForm(event) { return submitVisit(event, 'student'); }
function submitGuestForm(event) { return submitVisit(event, 'guest'); }

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-delete-name]').forEach(button => {
        button.addEventListener('click', event => {
            if (!confirmDelete(button.value, button.dataset.deleteName)) event.preventDefault();
        });
    });
    document.querySelectorAll('[role="tab"]').forEach(button => {
        button.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key) || submitting) return;
            event.preventDefault();
            let tab = button.id === 'student-choice' ? 'guest' : 'student';
            if (event.key === 'Home') tab = 'student';
            if (event.key === 'End') tab = 'guest';
            switchTab(tab);
            document.getElementById(`${tab}-choice`).focus();
        });
    });
});

function confirmDelete(id, name) {
    return confirm(`Hapus data "${name}"? Penghapusan ini tidak dapat dibatalkan.`);
}
