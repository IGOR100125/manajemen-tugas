const DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const TODAY_NAME = DAYS_ID[new Date().getDay()];

document.getElementById('today-label').textContent = new Date().toLocaleDateString('id-ID', {
  weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
});

let jadwalData = [];
let tugasData = [];
let materiData = [];

const esc = (str = '') =>
  String(str).replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));

function showToast(msg) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.classList.add('show');
  setTimeout(() => el.classList.remove('show'), 2800);
}

// Tab switching
document.querySelectorAll('.nav-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(`tab-${btn.dataset.tab}`).classList.add('active');
  });
});

function closeModal(id) {
  document.getElementById(id).classList.remove('open');
}

// Loaders
async function loadDashboard() {
  const res = await fetch('api/dashboard.php').then(r => r.json());
  if (res.status === 'success') {
    document.getElementById('stat-aktif').textContent = res.data.tugas_aktif;
    document.getElementById('stat-deadline').textContent = res.data.mendekati_deadline;
    document.getElementById('stat-materi').textContent = res.data.total_materi;
  }
}

async function loadJadwal() {
  const res = await fetch('api/jadwal.php').then(r => r.json());
  if (res.status !== 'success') return;
  jadwalData = res.data;

  const grid = document.getElementById('jadwal-grid');
  if (!jadwalData.length) {
    grid.innerHTML = `<div class="card glass"><p class="meta">Belum ada jadwal kuliah. Klik "+ Tambah Jadwal".</p></div>`;
    return;
  }

  grid.innerHTML = jadwalData.map(item => {
    const isToday = item.hari === TODAY_NAME;
    return `
      <div class="card glass ${isToday ? 'today-highlight' : ''}">
        <div class="card-top">
          <div>
            <h3>${esc(item.mata_kuliah)}</h3>
            <span class="meta">${esc(item.hari)} • ${esc(item.jam_mulai.slice(0,5))} - ${esc(item.jam_selesai.slice(0,5))}</span>
          </div>
          ${isToday ? '<span class="badge badge-cyan">Hari Ini</span>' : ''}
        </div>
        <p class="meta">Ruangan: ${esc(item.ruangan)}<br>Dosen: ${esc(item.dosen)}</p>
        <div class="card-actions">
          <button class="btn btn-ghost btn-sm" onclick="editJadwal(${item.id})">Edit</button>
          <button class="btn btn-danger btn-sm" onclick="deleteItem('api/jadwal.php', ${item.id}, loadJadwal)">Hapus</button>
        </div>
      </div>
    `;
  }).join('');
}

function getDeadlineBadge(deadlineStr, status) {
  if (status === 'Sudah Dikumpulkan') {
    return `<span class="badge badge-success">Selesai</span>`;
  }
  const diffHours = (new Date(deadlineStr.replace(' ', 'T')) - new Date()) / 3600000;
  if (diffHours < 0) return `<span class="badge badge-danger">Lewat Deadline</span>`;
  if (diffHours <= 72) return `<span class="badge badge-warning">Mendekati</span>`;
  return `<span class="badge badge-cyan">Aktif</span>`;
}

async function loadTugas() {
  const search = encodeURIComponent(document.getElementById('tugas-search').value.trim());
  const status = encodeURIComponent(document.getElementById('tugas-filter-status').value);
  const res = await fetch(`api/tugas.php?search=${search}&status=${status}`).then(r => r.json());
  if (res.status !== 'success') return;
  tugasData = res.data;

  const tbody = document.getElementById('tugas-tbody');
  if (!tugasData.length) {
    tbody.innerHTML = `<tr><td colspan="6" class="meta">Tidak ada tugas ditemukan.</td></tr>`;
    return;
  }

  tbody.innerHTML = tugasData.map(t => `
    <tr>
      <td>
        <strong>${esc(t.nama_tugas)}</strong>
        <div class="meta">${esc(t.deskripsi || '-')}</div>
      </td>
      <td>${esc(t.tgl_pengumpulan || '-')}</td>
      <td>${esc(t.deadline.replace('T', ' ').slice(0,16))}</td>
      <td>${getDeadlineBadge(t.deadline, t.status)}<div class="meta">${esc(t.status)}</div></td>
      <td>${t.file_path ? `<a class="btn btn-ghost btn-sm" href="${esc(t.file_path)}" target="_blank">Unduh</a>` : '<span class="meta">-</span>'}</td>
      <td>
        <div style="display:flex;gap:6px;">
          <button class="btn btn-ghost btn-sm" onclick="editTugas(${t.id})">Edit</button>
          <button class="btn btn-danger btn-sm" onclick="deleteItem('api/tugas.php', ${t.id}, () => { loadTugas(); loadDashboard(); })">Hapus</button>
        </div>
      </td>
    </tr>
  `).join('');
}

async function loadMateri() {
  const search = encodeURIComponent(document.getElementById('materi-search').value.trim());
  const matkul = encodeURIComponent(document.getElementById('materi-filter-matkul').value);
  const res = await fetch(`api/materi.php?search=${search}&mata_kuliah=${matkul}`).then(r => r.json());
  if (res.status !== 'success') return;
  materiData = res.data;

  // Isi opsi filter matkul secara dinamis
  const select = document.getElementById('materi-filter-matkul');
  const currentVal = select.value;
  const uniqueMatkul = [...new Set(materiData.map(m => m.mata_kuliah))];
  if (!currentVal) {
    select.innerHTML = `<option value="">Semua Mata Kuliah</option>` +
      uniqueMatkul.map(mk => `<option value="${esc(mk)}">${esc(mk)}</option>`).join('');
  }

  const grid = document.getElementById('materi-grid');
  if (!materiData.length) {
    grid.innerHTML = `<div class="card glass"><p class="meta">Belum ada materi tersimpan.</p></div>`;
    return;
  }

  grid.innerHTML = materiData.map(m => `
    <div class="card glass">
      <div class="card-top">
        <div>
          <h3>${esc(m.judul_materi)}</h3>
          <span class="badge badge-cyan">${esc(m.mata_kuliah)}</span>
        </div>
        <span class="meta">${esc(m.tgl_upload)}</span>
      </div>
      <p class="meta">${esc(m.deskripsi || 'Tidak ada deskripsi.')}</p>
      <div class="card-actions">
        ${m.file_path ? `<a class="btn btn-primary btn-sm" href="${esc(m.file_path)}" target="_blank">Download</a>` : ''}
        <button class="btn btn-ghost btn-sm" onclick="editMateri(${m.id})">Edit</button>
        <button class="btn btn-danger btn-sm" onclick="deleteItem('api/materi.php', ${m.id}, () => { loadMateri(); loadDashboard(); })">Hapus</button>
      </div>
    </div>
  `).join('');
}

// Modals & Edit handlers
function openJadwalModal() {
  document.getElementById('form-jadwal').reset();
  document.getElementById('jadwal-id').value = '';
  document.getElementById('modal-jadwal-title').textContent = 'Tambah Jadwal Kuliah';
  document.getElementById('modal-jadwal').classList.add('open');
}

function editJadwal(id) {
  const j = jadwalData.find(x => x.id == id);
  if (!j) return;
  document.getElementById('jadwal-id').value = j.id;
  document.getElementById('jadwal-matkul').value = j.mata_kuliah;
  document.getElementById('jadwal-hari').value = j.hari;
  document.getElementById('jadwal-ruangan').value = j.ruangan;
  document.getElementById('jadwal-mulai').value = j.jam_mulai.slice(0,5);
  document.getElementById('jadwal-selesai').value = j.jam_selesai.slice(0,5);
  document.getElementById('jadwal-dosen').value = j.dosen;
  document.getElementById('modal-jadwal-title').textContent = 'Edit Jadwal Kuliah';
  document.getElementById('modal-jadwal').classList.add('open');
}

function openTugasModal() {
  document.getElementById('form-tugas').reset();
  document.getElementById('tugas-id').value = '';
  document.getElementById('modal-tugas-title').textContent = 'Tambah Tugas';
  document.getElementById('modal-tugas').classList.add('open');
}

function editTugas(id) {
  const t = tugasData.find(x => x.id == id);
  if (!t) return;
  document.getElementById('tugas-id').value = t.id;
  document.getElementById('tugas-nama').value = t.nama_tugas;
  document.getElementById('tugas-deskripsi').value = t.deskripsi || '';
  document.getElementById('tugas-tgl').value = t.tgl_pengumpulan || '';
  document.getElementById('tugas-deadline').value = t.deadline.replace(' ', 'T').slice(0,16);
  document.getElementById('tugas-status').value = t.status;
  document.getElementById('tugas-file').value = '';
  document.getElementById('modal-tugas-title').textContent = 'Edit Tugas';
  document.getElementById('modal-tugas').classList.add('open');
}

function openMateriModal() {
  document.getElementById('form-materi').reset();
  document.getElementById('materi-id').value = '';
  document.getElementById('materi-tgl').value = new Date().toISOString().slice(0,10);
  document.getElementById('modal-materi-title').textContent = 'Tambah Materi';
  document.getElementById('modal-materi').classList.add('open');
}

function editMateri(id) {
  const m = materiData.find(x => x.id == id);
  if (!m) return;
  document.getElementById('materi-id').value = m.id;
  document.getElementById('materi-judul').value = m.judul_materi;
  document.getElementById('materi-matkul').value = m.mata_kuliah;
  document.getElementById('materi-tgl').value = m.tgl_upload;
  document.getElementById('materi-deskripsi').value = m.deskripsi || '';
  document.getElementById('materi-file').value = '';
  document.getElementById('modal-materi-title').textContent = 'Edit Materi';
  document.getElementById('modal-materi').classList.add('open');
}

// Form submits
document.getElementById('form-jadwal').addEventListener('submit', async e => {
  e.preventDefault();
  const res = await fetch('api/jadwal.php', { method: 'POST', body: new FormData(e.target) }).then(r => r.json());
  showToast(res.message);
  if (res.status === 'success') { closeModal('modal-jadwal'); loadJadwal(); }
});

document.getElementById('form-tugas').addEventListener('submit', async e => {
  e.preventDefault();
  const res = await fetch('api/tugas.php', { method: 'POST', body: new FormData(e.target) }).then(r => r.json());
  showToast(res.message);
  if (res.status === 'success') { closeModal('modal-tugas'); loadTugas(); loadDashboard(); }
});

document.getElementById('form-materi').addEventListener('submit', async e => {
  e.preventDefault();
  const res = await fetch('api/materi.php', { method: 'POST', body: new FormData(e.target) }).then(r => r.json());
  showToast(res.message);
  if (res.status === 'success') { closeModal('modal-materi'); loadMateri(); loadDashboard(); }
});

async function deleteItem(endpoint, id, onSuccess) {
  if (!confirm('Yakin ingin menghapus data ini?')) return;
  const res = await fetch(`${endpoint}?id=${id}`, { method: 'DELETE' }).then(r => r.json());
  showToast(res.message);
  if (res.status === 'success') onSuccess();
}

// Filters
document.getElementById('tugas-search').addEventListener('input', loadTugas);
document.getElementById('tugas-filter-status').addEventListener('change', loadTugas);
document.getElementById('materi-search').addEventListener('input', loadMateri);
document.getElementById('materi-filter-matkul').addEventListener('change', loadMateri);

// Init
loadDashboard();
loadJadwal();
loadTugas();
loadMateri();