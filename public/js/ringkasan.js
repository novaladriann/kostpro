// Halaman Dashboard (ringkasan). Membutuhkan kamar-api.js (dimuat lebih dulu).
let rooms = [];
const byNo = (a, b) => Number(a.no_kamar) - Number(b.no_kamar);

function showState(html) {
  $("state").hidden = false;
  $("state").innerHTML = html;
  set("stats", "");
  $("panels").hidden = true;
  $("note").hidden = true;
}

function renderLoadingSkeleton() {
  $("state").hidden = true;
  $("panels").hidden = false;
  $("note").hidden = true;

  set("stats", Array.from({ length: 4 }, () => `
    <div class="card stat" aria-busy="true">
      <div style="flex:1;display:grid;gap:10px">
        <span class="kp-skeleton kp-skeleton--text" style="width:55%"></span>
        <span class="kp-skeleton kp-skeleton--title" style="width:38%"></span>
        <span class="kp-skeleton kp-skeleton--text" style="width:70%"></span>
      </div>
    </div>`).join(""));

  const skelList = Array.from({ length: 3 }, () =>
    `<li><span class="kp-skeleton kp-skeleton--text" style="width:100%"></span></li>`).join("");
  set("list-tempo", skelList);
  set("list-kosong", skelList);
}

function renderLists() {
  const tempo = rooms.filter((r) => r.status === "terisi" && r.jatuh_tempo && r.jatuh_tempo !== "-")
    .sort((a, b) => Number(b.mendesak) - Number(a.mendesak) || byNo(a, b)).slice(0, 5);
  set("list-tempo", tempo.length
    ? tempo.map((r) => `<li><div><b>${esc(r.penghuni || "-")}</b><small>Kamar ${esc(fmtNo(r.no_kamar))}</small></div>
        <span class="end ${r.mendesak ? "late" : ""}">${esc(r.jatuh_tempo)}</span></li>`).join("")
    : `<li class="list-empty">Belum ada data jatuh tempo terdekat</li>`);

  const kosong = rooms.filter((r) => r.status !== "terisi").sort(byNo).slice(0, 5);
  set("list-kosong", kosong.length
    ? kosong.map((r) => `<li><div><b>Kamar ${esc(fmtNo(r.no_kamar))}</b><small>${esc([r.tipe_kamar, "Lt. " + r.lantai].filter(Boolean).join(" • "))}</small></div>
        <span class="end price">${rp(r.harga)}</span></li>`).join("")
    : `<li class="list-empty">Semua kamar saat ini terisi</li>`);
}

async function init() {
  renderLoadingSkeleton();
  const slowTimer = setTimeout(() => {
    $("state").hidden = false;
    $("state").innerHTML = `<p class="kp-slow-notice" role="status">Masih memuat data, mohon tunggu sebentar...</p>`;
  }, 4000);

  try {
    rooms = await loadRooms();
  } catch (e) {
    clearTimeout(slowTimer);
    const msg = e?.isTimeout || e?.name === "AbortError"
      ? "Server terlalu lama merespons. Periksa koneksi Anda lalu coba lagi."
      : "Periksa koneksi Anda lalu coba lagi.";
    showState(`<b>Data kamar gagal dimuat</b>${esc(msg)}<br><br><button type="button" class="btn-main" id="retry">Coba Lagi</button>`);
    $("retry").addEventListener("click", () => { $("panels").hidden = false; init(); });
    return;
  } finally {
    clearTimeout(slowTimer);
  }

  if (!rooms.length) {
    showState(`<b>Belum ada data kamar</b>Tambahkan kamar pertama melalui halaman Denah.<br><br><a class="btn-main" href="${esc($("btn-denah")?.href || "/denah")}">Tambah Kamar</a>`);
    return;
  }
  $("state").hidden = true;
  $("panels").hidden = false;
  $("note").hidden = false;
  $("note").textContent = "Ringkasan operasional KOSTPRO diperbarui langsung dari data kamar aktif.";
  renderStats(rooms);
  renderLists();
}

init();
