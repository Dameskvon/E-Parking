// app.js - versi fix pakai API_BASE dari config.js

const API_BASE_FALLBACK = (typeof API_BASE !== 'undefined') ? API_BASE : 'api.php';

async function checkSession(requiredRole = null) {
    try {
        const res = await fetch(API_BASE_FALLBACK + "?action=status", {
            credentials: "include"
        });
        const data = await res.json();

        if (!data.ok || !data.user) {
            window.location.href = "login.html";
            return false;
        }

        if (requiredRole && data.user.role !== requiredRole) {
            alert("Akses ditolak. Role yang dibutuhkan: " + requiredRole);
            window.location.href = "login.html";
            return false;
        }

        const userSpan = document.getElementById("user-info");
        if (userSpan) {
            userSpan.textContent = `${data.user.nama_lengkap} (${data.user.role})`;
        }

        return true;
    } catch (e) {
        console.error("Cek session gagal:", e);
        window.location.href = "login.html";
        return false;
    }
}

async function handleLogout() {
    try {
        await fetch(API_BASE_FALLBACK + "?action=logout", {
            method: "POST",
            credentials: "include"
        });
    } catch (e) {
        console.warn("Logout gagal:", e);
    }
    localStorage.clear();
    window.location.href = "login.html";
}
