// ===== BASE URL API TIKET =====
const API_TIKET = "http://localhost/project_sim/api_tiket.php";

// Fungsi tampilkan pesan error
function showError(msg) {
    alert("❌ " + msg);
}

/* ======================================================
   1. TAMBAH KENDARAAN MASUK
   Dipakai di input_kendaraan.html
   ====================================================== */
async function tambahKendaraan() {
    const plat = document.getElementById("plat").value.trim();
    const jenis = document.getElementById("jenis").value;

    if (!plat) {
        showError("Plat nomor wajib diisi!");
        return;
    }

    try {
        const formData = new FormData();
        formData.append("plat", plat);
        formData.append("jenis", jenis);

        const res = await fetch(API_TIKET + "?action=create_ticket", {
            method: "POST",
            body: formData
        });

        const data = await res.json();
        if (data.ok) {
            alert("✅ Kendaraan berhasil ditambahkan!");
            document.getElementById("plat").value = "";
            loadActive(); // refresh list aktif
        } else {
            showError(data.error || "Gagal menambahkan kendaraan.");
        }
    } catch (err) {
        showError("Gagal terhubung ke server.");
    }
}

/* ======================================================
   2. LIST KENDARAAN AKTIF
   Dipakai di pegawai.html (beranda) & proses_keluar.html
   ====================================================== */
async function loadActive() {
    try {
        const res = await fetch(API_TIKET + "?action=list_active");
        const data = await res.json();

        const tbody = document.getElementById("aktif-body");
        if (!tbody) return;

        tbody.innerHTML = "";

        if (data.ok && data.data.length > 0) {
            data.data.forEach(item => {
                let row = `
                <tr>
                    <td>${item.tiket_id}</td>
                    <td>${item.plat_nomor}</td>
                    <td>${item.jenis}</td>
                    <td>${item.waktu_masuk}</td>
                    <td><span class="status-badge aktif">Aktif</span></td>
                    <td>
                        <button class="btn btn-success" onclick="selesaikan(${item.tiket_id})">✔ Selesaikan</button>
                    </td>
                </tr>`;
                tbody.innerHTML += row;
            });
        } else {
            tbody.innerHTML = `<tr><td colspan="6">Tidak ada kendaraan aktif.</td></tr>`;
        }
    } catch (err) {
        showError("Gagal memuat kendaraan aktif.");
    }
}

/* ======================================================
   3. SELESAIKAN / CLOSE TICKET
   Dipakai di proses_keluar.html
   ====================================================== */
async function selesaikan(tiket_id) {
    if (!confirm("Yakin kendaraan sudah keluar?")) return;

    try {
        const formData = new FormData();
        formData.append("tiket_id", tiket_id);

        const res = await fetch(API_TIKET + "?action=close_ticket", {
            method: "POST",
            body: formData
        });

        const data = await res.json();
        if (data.ok) {
            alert("✅ Kendaraan keluar. Biaya: " + data.biaya);
            loadActive(); // refresh list aktif
            loadCompleted(); // refresh histori
        } else {
            showError(data.error || "Gagal memproses keluar.");
        }
    } catch (err) {
        showError("Gagal terhubung ke server.");
    }
}

/* ======================================================
   4. LIST COMPLETED / HISTORI
   Dipakai di histori_keluar.html
   ====================================================== */
async function loadCompleted() {
    try {
        const res = await fetch(API_TIKET + "?action=list_completed");
        const data = await res.json();

        const tbody = document.getElementById("histori-body");
        if (!tbody) return;

        tbody.innerHTML = "";

        if (data.ok && data.data.length > 0) {
            data.data.forEach(item => {
                let row = `
                <tr>
                    <td>${item.tiket_id}</td>
                    <td>${item.plat_nomor}</td>
                    <td>${item.jenis}</td>
                    <td>${item.waktu_masuk}</td>
                    <td>${item.waktu_keluar}</td>
                    <td>Rp ${item.biaya}</td>
                    <td><span class="status-badge selesai">Selesai</span></td>
                </tr>`;
                tbody.innerHTML += row;
            });
        } else {
            tbody.innerHTML = `<tr><td colspan="7">Belum ada kendaraan keluar hari ini.</td></tr>`;
        }
    } catch (err) {
        showError("Gagal memuat histori keluar.");
    }
}
