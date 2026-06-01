<?php 
if (!isset($active_page)) $active_page = '';
?>

<style>
footer {
    background-color: #f7f7f7;
    padding: 50px 5% 20px 5%;
    color: #333;
}

.footer-content {
    display: flex;
    justify-content: space-between;
    margin-bottom: 40px;
    gap: 40px;
}

.contact-info {
    width: 45%;
}

.suggestion-form {
    width: 45%;
}

.contact-info p {
    margin-bottom: 20px;
}

.contact-info strong {
    display: block;
    margin-top: 10px;
}

.contact-details div {
    margin-bottom: 5px;
}

.suggestion-form h3 {
    font-size: 1.5em;
    margin-bottom: 20px;
}

.suggestion-form input[type="email"],
.suggestion-form textarea {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-family: inherit;
}

.suggestion-form textarea {
    resize: vertical;
    min-height: 100px;
}

.form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    gap: 10px;
}

.upload-image-btn {
    background-color: #eee;
    border: 1px solid #ccc;
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.9em;
    transition: background-color 0.3s;
}

.upload-image-btn:hover {
    background-color: #e0e0e0;
}

.send-btn {
    background-color: #471407;
    color: white;
    border: none;
    padding: 10px 25px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
    transition: background-color 0.3s;
}

.send-btn:hover {
    background-color: #7b230d;
}

.social-icons {
    text-align: center;
    padding-top: 20px;
    border-top: 1px solid #e0e0e0;
}

.social-icons a {
    display: inline-block;
    margin: 0 10px;
}

.social-logo {
    width: 30px;
    height: 30px;
    vertical-align: middle;
    transition: opacity 0.3s;
}

.social-logo:hover {
    opacity: 0.7;
}

#image-preview {
    margin-top: 8px;
    display: none;
    align-items: center;
    gap: 8px;
    font-size: 0.85em;
    color: #555;
    padding: 8px;
    background-color: #f0f0f0;
    border-radius: 5px;
}

/* Responsive Footer */
@media (max-width: 1024px) {
    .footer-content {
        flex-direction: column;
        gap: 40px;
    }
    .contact-info, .suggestion-form {
        width: 100%;
    }
}

@media (max-width: 600px) {
    .footer-content {
        gap: 30px;
    }
    .form-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .upload-image-btn, .send-btn {
        width: 100%;
        margin-bottom: 10px;
    }
}
</style>

<footer id="hubungi">
    <div class="footer-content">
        <div class="contact-info">
            <p>Setiap panggilan adalah langkah nyata untuk melindungi kekayaan alam Indonesia yang luar biasa. Mari berkolaborasi menjaga kelestarian flora dan fauna endemik kita. Hubungi kami sekarang.</p>
            <div class="contact-details">
                <p><strong>Email:</strong></p>
                <div>sichsan05@gmail.com</div>
                <div>bagasachmad2407@gmail.com</div>
                <p><strong>Telepon:</strong></p>
                <div>+62 877-6374-3577</div>
                <div>+62 857-3017-1931</div>
            </div>
        </div>

        <div class="suggestion-form">
            <h3>Berikan Saran</h3>
            <form id="suggestion-form" enctype="multipart/form-data">
                <input type="email" id="saran-email" placeholder="Email Anda" required>
                <textarea id="saran-pesan" placeholder="Ketik sesuatu" required></textarea>
                <input type="file" id="saran-gambar" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
                <div class="form-actions">
                    <button type="button" class="upload-image-btn" onclick="document.getElementById('saran-gambar').click()">Tambahkan gambar 📷</button>
                    <button type="submit" class="send-btn">Kirim</button>
                </div>
                <div style="margin-bottom: 10px;">
                    <input type="checkbox" id="agree-comment" name="agree" required>
                    <label for="agree-comment" style="font-size:0.9em;"><span style="color:red;">*</span> Saya menyetujui komentar saya direkam</label>
                </div>
                <div id="image-preview">
                    <span>📎</span>
                    <span id="preview-img"></span>
                    <button type="button" onclick="removeImage()" style="background:#dc3545;color:white;border:none;border-radius:3px;padding:2px 8px;cursor:pointer;">✕ Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <div class="social-icons">
        <a href="https://www.instagram.com/m4dnesstita/" target="_blank"><img src="img/x.png" alt="Logo X" class="social-logo"></a>
        <a href="https://www.instagram.com/m4dnesstita/" target="_blank"><img src="img/ig.png" alt="Logo Instagram" class="social-logo"></a>
        <a href="https://www.instagram.com/m4dnesstita/" target="_blank"><img src="img/fb.png" alt="Logo Facebook" class="social-logo"></a>
    </div>
</footer>

<script>
// =============================================
// FORM SARAN - KIRIM SARAN
// =============================================

function showToastMessage(msg) {
    const toast = document.getElementById('toast');
    if (toast) {
        toast.textContent = msg;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3000);
    }
}

function previewImage(file) {
    const preview = document.getElementById('image-preview');
    const namaSpan = document.getElementById('preview-img');
    if (preview) {
        if (file) {
            namaSpan.textContent = file.name;
            preview.style.display = 'flex';
        } else {
            preview.style.display = 'none';
            if (namaSpan) namaSpan.textContent = '';
        }
    }
}

function removeImage() {
    const gambarInput = document.getElementById('saran-gambar');
    if (gambarInput) gambarInput.value = '';
    previewImage(null);
}

// Listener input gambar
const gambarInput = document.getElementById('saran-gambar');
if (gambarInput) {
    gambarInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            previewImage(this.files[0]);
        }
    });
}

// Submit saran
const suggestionForm = document.getElementById('suggestion-form');
if (suggestionForm) {
    suggestionForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Cek login lewat session PHP (tidak pakai API call biar gak konflik)
        const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
        
        if (!isLoggedIn) {
            showToastMessage('Silakan login terlebih dahulu untuk mengirim saran');
            const loginOverlay = document.getElementById('login-modal-overlay');
            if (loginOverlay) {
                loginOverlay.style.display = 'flex';
                setTimeout(() => loginOverlay.classList.add('active'), 10);
            }
            return;
        }
        
        const agreeCheckbox = document.getElementById('agree-comment');
        if (!agreeCheckbox.checked) {
            showToastMessage('Anda harus menyetujui komentar direkam');
            return;
        }
        
        const btn = this.querySelector('.send-btn');
        const origText = btn ? btn.textContent : 'Kirim';
        if (btn) {
            btn.textContent = 'Mengirim...';
            btn.disabled = true;
        }
        
        const fd = new FormData();
        fd.append('email', document.getElementById('saran-email').value);
        fd.append('pesan', document.getElementById('saran-pesan').value);
        fd.append('agree', '1');
        
        const gambar = document.getElementById('saran-gambar').files[0];
        if (gambar) fd.append('gambar', gambar);
        
        try {
            const res = await fetch('/flona/api/saran/kirim_saran.php', { 
                method: 'POST', 
                credentials: 'include', 
                body: fd 
            });
            const data = await res.json();
            if (data.status === 'success') {
                showToastMessage(data.message);
                this.reset();
                removeImage();
                agreeCheckbox.checked = false;
            } else {
                showToastMessage(data.message);
            }
        } catch(err) {
            showToastMessage('Gagal terhubung ke server');
        }
        
        if (btn) {
            btn.textContent = origText;
            btn.disabled = false;
        }
    });
}

// =============================================
// HAMBURGER MENU (kalau ada)
// =============================================
const hamburgerFooter = document.getElementById('hamburger-icon');
const navMenuFooter = document.getElementById('nav-menu');
if (hamburgerFooter && navMenuFooter) {
    hamburgerFooter.addEventListener('click', () => {
        hamburgerFooter.classList.toggle('active');
        navMenuFooter.classList.toggle('active');
    });
}
</script>
</body>
</html>