// logout.js - versi fix

const API_BASE_FALLBACK = (typeof API_BASE !== 'undefined') ? API_BASE : 'api.php';

async function handleLogout() {
    try {
        await fetch(API_BASE_FALLBACK + "?action=logout", {
            method: "POST",
            credentials: "include"
        });
    } catch (error) {
        console.warn("Logout API gagal:", error);
    }
    localStorage.clear();
    window.location.href = "login.html";
}

async function checkAuth(requiredRole) {
    try {
        const response = await fetch(API_BASE_FALLBACK + "?action=status", {
            credentials: "include"
        });
        const result = await response.json();
        if (!result.ok || !result.user || (requiredRole && result.user.role !== requiredRole)) {
            handleLogout();
            return false;
        }
        return true;
    } catch (error) {
        handleLogout();
        return false;
    }
}
