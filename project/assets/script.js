function switchTab(event, tab) {
    // Remove active class from all tabs and contents
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    
    // Add active class to clicked tab and corresponding content
    event.target.classList.add('active');
    document.getElementById(tab + '-tab').classList.add('active');
    
    // Clear forms when switching tabs
    document.getElementById('studentForm').reset();
    document.getElementById('guestForm').reset();
}

function showWelcome(nama, details) {
    document.getElementById('welcomeName').textContent = nama;
    document.getElementById('welcomeDetails').textContent = details;
    document.getElementById('welcomeScreen').style.display = 'flex';
    
    // Text-to-speech
    if ('speechSynthesis' in window) {
        const utterance = new SpeechSynthesisUtterance(`Selamat datang ${nama}`);
        utterance.lang = 'id-ID';
        utterance.rate = 0.8;
        utterance.pitch = 1;
        speechSynthesis.speak(utterance);
    }
    
    // Hide welcome screen after 3 seconds and reset forms
    setTimeout(() => {
        document.getElementById('welcomeScreen').style.display = 'none';
        // Reset forms
        document.getElementById('studentForm').reset();
        document.getElementById('guestForm').reset();
        // Focus on first input
        if (document.querySelector('.tab-content.active input')) {
            document.querySelector('.tab-content.active input').focus();
        }
    }, 3000);
}

function submitStudentForm(event) {
    event.preventDefault();
    const formData = new FormData(event.target);
    const submitBtn = event.target.querySelector('button[type="submit"]');
    
    // Disable button to prevent double submission
    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';
    
    fetch('process_visit.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const details = `${data.kelas} - ${data.jurusan} | ${data.activity}`;
            showWelcome(data.nama, details);
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan sistem. Silakan coba lagi.');
    })
    .finally(() => {
        // Re-enable button
        submitBtn.disabled = false;
        submitBtn.textContent = 'Masuk Perpustakaan';
    });
}

function submitGuestForm(event) {
    event.preventDefault();
    const formData = new FormData(event.target);
    formData.append('type', 'guest');
    formData.append('activity', 'berkunjung');
    
    const submitBtn = event.target.querySelector('button[type="submit"]');
    
    // Disable button to prevent double submission
    submitBtn.disabled = true;
    submitBtn.textContent = 'Memproses...';
    
    fetch('process_visit.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const details = 'Berkunjung';
            showWelcome(data.nama, details);
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan sistem. Silakan coba lagi.');
    })
    .finally(() => {
        // Re-enable button
        submitBtn.disabled = false;
        submitBtn.textContent = 'Masuk Perpustakaan';
    });
}

// Auto-focus on first input when page loads
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[data-delete-name]').forEach(button => {
        button.addEventListener('click', event => {
            if (!confirmDelete(button.value, button.dataset.deleteName)) event.preventDefault();
        });
    });
    const firstInput = document.querySelector('.tab-content.active input');
    if (firstInput) {
        firstInput.focus();
    }
    
    // Add enter key support for forms
    document.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
            const form = e.target.closest('form');
            if (form) {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.click();
                }
            }
        }
    });
});

// Admin functions
function confirmDelete(id, name) {
    if (confirm(`Apakah Anda yakin ingin menghapus data "${name}"?`)) {
        return true;
    }
    return false;
}

function exportData(type) {
    window.location.href = `export.php?type=${type}`;
}

// Chart functions (for reports)
function createChart(canvasId, data, options) {
    const ctx = document.getElementById(canvasId);
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'line',
            data: data,
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: options.title
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}
