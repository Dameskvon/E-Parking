document.addEventListener("DOMContentLoaded", () => {
  loadActiveVehicles();
});

async function loadActiveVehicles() {
  const res = await fetch("api.php?action=list_active");
  const data = await res.json();
  if (!data.ok) {
    document.getElementById("active-list").innerHTML = "<p>Gagal load data</p>";
    return;
  }

  let html = `<table>
    <thead><tr>
      <th>ID</th><th>Plat</th><th>Jenis</th><th>Masuk</th><th>Keluar</th><th>Status</th>
    </tr></thead><tbody>`;

  data.data.forEach(row => {
    html += `<tr>
      <td>${row.tiket_id}</td>
      <td>${row.plat_nomor}</td>
      <td>${row.jenis}</td>
      <td>${row.waktu_masuk}</td>
      <td>${row.waktu_keluar ? row.waktu_keluar : '-'}</td>
      <td><span class="status-badge ${row.status === 'Aktif' ? 'aktif':'selesai'}">${row.status}</span></td>
    </tr>`;
  });

  html += "</tbody></table>";
  document.getElementById("active-list").innerHTML = html;
}
