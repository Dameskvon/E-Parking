// === register.js - versi stabil & koneksi database fix ===

// Fungsi menampilkan pesan hasil register
function displayRegisterMessage(message, isSuccess = false) {
    const alertDiv = document.getElementById("register-alert");
    alertDiv.textContent = message;
    alertDiv.style.display = "block";
    alertDiv.style.backgroundColor = isSuccess ? "#e6ffe6" : "#fce8e6";
    alertDiv.style.color = isSuccess ? "#006400" : "#c5221f";
    alertDiv.style.border = `1px solid ${isSuccess ? "#006400" : "#c5221f"}`;
}

// Tangani event submit form
document.getElementById("registerForm").addEventListener("submit", async function (e) {
    e.preventDefault();

    const nama = document.getElementById("reg-nama").value.trim();
    const username = document.getElementById("reg-username").value.trim();
    const password = document.getElementById("reg-password").value.trim();
    const role = document.getElementById("reg-role").value;

    // Validasi input
    if (!nama || !username || !password || !role) {
        displayRegisterMessage("⚠️ Semua field wajib diisi.");
        return;
    }

    // Kirim data ke server
    const formData = new FormData();
    formData.append("action", "register");
    formData.append("nama_lengkap", nama);
    formData.append("username", username);
    formData.append("password", password);
    formData.append("role", role);

    try {
        // Pastikan URL sesuai dengan lokasi file api.php kamu
        const response = await fetch("http://localhost/sim/api.php?action=register", {
            method: "POST",
            body: formData,
        });

        if (!response.ok) {
            displayRegisterMessage("❌ Gagal koneksi ke server. Periksa XAMPP dan path file API.");
            return;
        }

        const result = await response.json();

        if (result.ok) {
            displayRegisterMessage("✅ " + (result.message || "User berhasil diregistrasi!"), true);
            document.getElementById("registerForm").reset();
        } else {
            displayRegisterMessage("⚠️ " + (result.error || "Registrasi gagal."));
        }
    } catch (error) {
        console.error("Error:", error);
        displayRegisterMessage("🚫 Tidak bisa terhubung ke server (cek Apache/MySQL aktif dan path file).");
    }
});
