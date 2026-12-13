<script setup>
import { ref, computed, onMounted } from 'vue'

const patients = ref([])
const isLoading = ref(true)
const errorMessage = ref('')
const searchQuery = ref('')

// Daftar gejala standar (sama seperti dropdown di Observasi)
const defaultGejalaList = [
  'Senyum Tidak Simetris',
  'Gerak Melemah',
  'Bicara Pelo',
  'Kebas/Baal',
  'Pandangan Kabur',
  'Sakit Kepala Hebat',
  'Gangguan Menelan'
]
const gejalaList = ref([...defaultGejalaList])

// State Form Tambah / Edit
const showForm = ref(false)
const isEditing = ref(false)
const isSubmitting = ref(false)
const form = ref({
  id: null,
  nama: '',
  usia: '',
  kondisi: '',
  status: 'Dalam Pemulihan'
})

// Pastikan data pasien lama tetap tampil di dropdown saat mode Edit
const availableGejala = computed(() => {
  const list = [...gejalaList.value]
  if (form.value.kondisi && !list.includes(form.value.kondisi)) {
    list.unshift(form.value.kondisi)
  }
  return list
})

const filteredPatients = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return patients.value
  return patients.value.filter(
    (p) =>
      (p.nama && p.nama.toLowerCase().includes(q)) ||
      (p.kondisi && p.kondisi.toLowerCase().includes(q)) ||
      (p.status && p.status.toLowerCase().includes(q))
  )
})

const fetchMasterGejala = async () => {
  try {
    const res = await fetch('/api/master.php')
    const data = await res.json()
    const items = Array.isArray(data?.data) ? data.data : Array.isArray(data?.gejala) ? data.gejala : []
    const mapped = items
      .map((item) => (typeof item === 'string' ? item : item.nama_gejala || item.gejala || item.nama))
      .filter(Boolean)
    if (mapped.length > 0) {
      gejalaList.value = mapped
    }
  } catch {
    // Tetap gunakan defaultGejalaList jika master.php tidak dipakai
  }
}

const fetchPatients = async () => {
  isLoading.value = true
  errorMessage.value = ''
  try {
    const res = await fetch('/api/pasien.php')
    const text = await res.text()
    let data
    try {
      data = JSON.parse(text)
    } catch {
      throw new Error('Server belum mengembalikan data JSON. Silakan muat ulang halaman.')
    }

    if (data.success && Array.isArray(data.data)) {
      patients.value = data.data
    } else {
      throw new Error(data.message || 'Gagal memuat daftar pasien.')
    }
  } catch (err) {
    console.error('Error fetchPatients:', err)
    errorMessage.value = err.message || 'Gagal terhubung ke server.'
  } finally {
    isLoading.value = false
  }
}

const openAddForm = () => {
  isEditing.value = false
  form.value = {
    id: null,
    nama: '',
    usia: '',
    kondisi: '',
    status: 'Dalam Pemulihan'
  }
  showForm.value = true
}

const openEditForm = (patient) => {
  isEditing.value = true
  form.value = {
    id: patient.id,
    nama: patient.nama,
    usia: patient.usia,
    kondisi: patient.kondisi || '',
    status: patient.status || 'Dalam Pemulihan'
  }
  showForm.value = true
}

const closeForm = () => {
  showForm.value = false
  isEditing.value = false
}

const savePatient = async () => {
  if (!form.value.nama.trim() || !form.value.usia || !form.value.kondisi) {
    alert('Nama, usia, dan gejala utama pasien wajib diisi.')
    return
  }

  isSubmitting.value = true
  try {
    const res = await fetch('/api/pasien.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id: form.value.id,
        nama: form.value.nama.trim(),
        usia: Number(form.value.usia),
        kondisi: form.value.kondisi,
        status: form.value.status
      })
    })
    const result = await res.json()
    if (result.success) {
      closeForm()
      await fetchPatients()
    } else {
      alert(result.message || 'Gagal menyimpan data pasien.')
    }
  } catch (err) {
    console.error('Error savePatient:', err)
    alert('Terjadi kesalahan jaringan saat menyimpan pasien.')
  } finally {
    isSubmitting.value = false
  }
}

const deletePatient = async (patient) => {
  if (!confirm(`Yakin ingin menghapus data pasien "${patient.nama}"?`)) return

  try {
    const res = await fetch('/api/pasien.php', {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: patient.id })
    })
    const result = await res.json()
    if (result.success) {
      await fetchPatients()
    } else {
      alert(result.message || 'Gagal menghapus pasien.')
    }
  } catch (err) {
    console.error('Error deletePatient:', err)
    alert('Terjadi kesalahan jaringan saat menghapus pasien.')
  }
}

onMounted(() => {
  fetchMasterGejala()
  fetchPatients()
})
</script>

<template>
  <div>
    <!-- Header Halaman -->
    <div class="page-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
      <div>
        <h1>Data Pasien</h1>
        <p>Kelola daftar pasien stroke yang sedang dalam pemantauan harian.</p>
      </div>
      <button class="btn btn-primary" @click="openAddForm">
        + Tambah Pasien
      </button>
    </div>

    <!-- Form Tambah / Edit Pasien -->
    <div v-if="showForm" class="panel fade-in-content" style="margin-bottom: 20px;">
      <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h3>{{ isEditing ? 'Edit Data Pasien' : 'Tambah Pasien Baru' }}</h3>
        <button type="button" class="btn-icon-close" @click="closeForm" title="Tutup">✕</button>
      </div>

      <form @submit.prevent="savePatient" class="patient-form">
        <div class="form-grid">
          <div class="form-group">
            <label for="namaPasien">Nama Lengkap Pasien *</label>
            <input
              id="namaPasien"
              v-model="form.nama"
              type="text"
              placeholder="Contoh: Supriyanto"
              required
            />
          </div>

          <div class="form-group">
            <label for="usiaPasien">Usia (Tahun) *</label>
            <input
              id="usiaPasien"
              v-model="form.usia"
              type="number"
              min="1"
              max="130"
              placeholder="Contoh: 70"
              required
            />
          </div>

          <div class="form-group">
            <label for="kondisiPasien">Kondisi / Gejala Utama *</label>
            <select id="kondisiPasien" v-model="form.kondisi" required>
              <option value="" disabled>Pilih gejala...</option>
              <option v-for="gejala in availableGejala" :key="gejala" :value="gejala">
                {{ gejala }}
              </option>
            </select>
          </div>

          <div class="form-group">
            <label for="statusPasien">Status Perawatan</label>
            <select id="statusPasien" v-model="form.status">
              <option value="Dalam Pemulihan">Dalam Pemulihan</option>
              <option value="Rawat Jalan">Rawat Jalan</option>
              <option value="Stabil">Stabil</option>
              <option value="Perlu Perhatian">Perlu Perhatian</option>
            </select>
          </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px;">
          <button type="button" class="btn btn-secondary" @click="closeForm" :disabled="isSubmitting">
            Batal
          </button>
          <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
            {{ isSubmitting ? 'Menyimpan...' : (isEditing ? 'Simpan Perubahan' : 'Simpan Pasien') }}
          </button>
        </div>
      </form>
    </div>

    <!-- Panel Daftar Pasien -->
    <div class="panel">
      <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <h3>Daftar Pasien ({{ patients.length }})</h3>
        <input
          v-model="searchQuery"
          type="text"
          class="search-input"
          placeholder="Cari nama atau gejala..."
        />
      </div>

      <!-- Loading -->
      <div v-if="isLoading" style="text-align: center; padding: 30px; color: var(--muted);">
        Memuat data pasien...
      </div>

      <!-- Error -->
      <div v-else-if="errorMessage" style="text-align: center; padding: 24px; color: #dc2626;">
        <p style="margin-bottom: 12px;">{{ errorMessage }}</p>
        <button class="btn btn-small" @click="fetchPatients">Coba Lagi</button>
      </div>

      <!-- Kosong -->
      <div v-else-if="filteredPatients.length === 0" class="empty" style="text-align: center; padding: 36px 16px; color: var(--muted);">
        <p style="margin-bottom: 12px;">
          {{ searchQuery ? 'Tidak ada pasien yang cocok dengan pencarian.' : 'Belum ada pasien terdaftar.' }}
        </p>
        <button v-if="!searchQuery" class="btn btn-primary" @click="openAddForm">
          + Tambah Pasien Pertama
        </button>
      </div>

      <!-- List Pasien -->
      <div v-else class="patient-list fade-in-content">
        <div
          v-for="p in filteredPatients"
          :key="p.id"
          class="record-item patient-card"
        >
          <div class="patient-info">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
              <strong style="font-size: 16px; color: var(--text);">{{ p.nama }}</strong>
              <span class="status-badge">{{ p.status || 'Dalam Pemulihan' }}</span>
            </div>
            <p style="margin: 4px 0 0; font-size: 13.5px; color: var(--muted);">
              {{ p.usia }} tahun · {{ p.kondisi }}
            </p>
          </div>

          <div class="patient-actions">
            <button class="btn btn-small btn-edit" @click="openEditForm(p)">Edit</button>
            <button class="btn btn-small btn-delete" @click="deletePatient(p)">Hapus</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.btn-primary {
  background: var(--purple, #2563eb);
  color: #ffffff;
  border: none;
  padding: 10px 18px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
}

.btn-primary:hover {
  opacity: 0.92;
}

.btn-secondary {
  background: #f1f5f9;
  color: var(--text, #1e293b);
  border: 1px solid var(--border, #e2e8f0);
  padding: 10px 18px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
}

.btn-icon-close {
  background: transparent;
  border: none;
  font-size: 18px;
  cursor: pointer;
  color: var(--muted, #64748b);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-group label {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--text, #0f172a);
}

.form-group input,
.form-group select,
.search-input {
  width: 100%;
  box-sizing: border-box;
  padding: 11px 14px;
  border: 1.5px solid #cbd5e1;
  border-radius: 10px;
  font-size: 14.5px;
  color: #0f172a;
  outline: none;
  background-color: #ffffff;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.form-group input:focus,
.form-group select:focus,
.search-input:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.search-input {
  width: auto;
  min-width: 240px;
}

.patient-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.patient-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  padding: 14px 16px;
  border: 1px solid var(--border, #e2e8f0);
  border-radius: 12px;
  background: #ffffff;
}

.status-badge {
  font-size: 12px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 999px;
  background: #eff6ff;
  color: var(--purple, #2563eb);
}

.patient-actions {
  display: flex;
  gap: 8px;
}

.btn-edit {
  background: #f1f5f9;
  color: #1e293b;
  border: 1px solid #cbd5e1;
  padding: 6px 12px;
  border-radius: 8px;
  cursor: pointer;
}

.btn-delete {
  background: #fef2f2;
  color: #dc2626;
  border: 1px solid #fecaca;
  padding: 6px 12px;
  border-radius: 8px;
  cursor: pointer;
}

.fade-in-content {
  animation: fadeIn 0.25s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(4px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>