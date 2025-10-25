// Fungsi untuk menampilkan pesan login
function displayMessage(message, isSuccess = false) {
  const alertDiv = document.getElementById("login-alert");
  alertDiv.textContent = message;
  alertDiv.style.display = "block";

  alertDiv.style.backgroundColor = isSuccess ? "#e6ffe6" : "#fce8e6";
  alertDiv.style.color = isSuccess ? "#008000" : "#c5221f";
  alertDiv.style.borderColor = isSuccess ? "#008000" : "#c5221f";
}

document.getElementById("loginForm").addEventListener("submit", async function (e) {
  e.preventDefault();

  const username = document.getElementById("username-input").value.trim();
  const password = document.getElementById("password-input").value.trim();

  if (!username || !password) {
    displayMessage("Username dan password wajib diisi.");
    return;
  }

  const formData = new FormData();
  formData.append("username", username);
  formData.append("password", password);

  try {
    const response = await fetch("api.php?action=login", {
      method: "POST",
      body: formData,
      credentials: "include",
    });

    if (!response.ok) {
      displayMessage("Login gagal: Terjadi kesalahan server.");
      return;
    }

    const result = await response.json();

    if (result.ok && result.user) {
      displayMessage("Login berhasil! Mengalihkan...", true);

      // Simpan role di localStorage
      localStorage.setItem("role", result.user.role);

      setTimeout(() => {
        if (result.user.role === "admin") {
          window.location.href = "admin.html";
        } else if (result.user.role === "manager") {
          window.location.href = "manager.html";
        } else if (result.user.role === "pegawai") {
          window.location.href = "pegawai.html";
        } else {
          // 🚫 tidak balik ke login.html, cukup tampilkan error
          displayMessage("Role tidak dikenali. Hubungi admin.");
        }
      }, 700);
    } else {
      displayMessage("Login gagal: " + (result.error || "Periksa username/password"));
    }
  } catch (error) {
    displayMessage("Terjadi error koneksi: " + error.message);
  }
});
