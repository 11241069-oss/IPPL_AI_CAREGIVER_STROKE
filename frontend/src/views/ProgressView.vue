<script setup>
import { ref, onMounted, computed } from 'vue'

const progressList = ref([])
const patients = ref([])
const editId = ref(null)
const showForm = ref(false)
const form = ref({
    patient_id: '',
    tanggal: new Date().toISOString().split('T')[0],
    skor: '',
    catatan: ''
})
const isLoading = ref(false)

const fetchPatients = async () => {
    const res = await fetch('http://localhost/IPPL_STROKE/api/pasien.php')
    const result = await res.json()
    if (result.success) patients.value = result.data
}

const fetchProgress = async () => {
    const res = await fetch('http://localhost/IPPL_STROKE/api/progres.php')
    const result = await res.json()
    if (result.success) progressList.value = result.data
}

const simpanProgress = async () => {
    if (!form.value.patient_id || form.value.skor === '') {
        return alert("Pasien dan Skor wajib diisi!");
    }
    
    isLoading.value = true
    try {
        const payload = { ...form.value, id: editId.value }
        const res = await fetch('http://localhost/IPPL_STROKE/api/progres.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        const result = await res.json()
        
        if (result.success) {
            alert(result.message)
            resetForm()
            fetchProgress()
        } else {
            alert("Gagal: " + result.message)
        }
    } catch (error) {
        alert("Error: " + error.message)
    } finally {
        isLoading.value = false
    }
}

const editProgress = (p) => {
    editId.value = p.id
    form.value.patient_id = p.patient_id
    form.value.tanggal = p.tanggal
    form.value.skor = p.skor
    form.value.catatan = p.catatan
    showForm.value = true
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

const tambahBaru = () => {
    resetForm()
    showForm.value = true
}

const resetForm = () => {
    editId.value = null
    form.value = { patient_id: '', tanggal: new Date().toISOString().split('T')[0], skor: '', catatan: '' }
    showForm.value = false
}

const hapusProgress = async (id) => {
    if (!confirm("Yakin hapus catatan progres ini?")) return
    try {
        const res = await fetch('http://localhost/IPPL_STROKE/api/progres.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        })
        const result = await res.json()
        if (result.success) {
            alert("Progres dihapus!")
            fetchProgress()
        }
    } catch (error) { console.error(error) }
}

// MENGHITUNG RATA-RATA SKOR UNTUK GRAFIK
const averageScore = computed(() => {
    if (progressList.value.length === 0) return 0;
    const total = progressList.value.reduce((sum, item) => sum + Number(item.skor), 0);
    return Math.round(total / progressList.value.length);
})

// WARNA GRAFIK MENYESUAIKAN SKOR
const chartColor = computed(() => {
    if (averageScore.value >= 75) return '#278765'; // Hijau (Stabil)
    if (averageScore.value >= 50) return '#F5B041'; // Kuning (Perlu perhatian)
    return '#C0392B'; // Merah (Evaluasi)
})

onMounted(() => {
    fetchPatients()
    fetchProgress()
})
</script>

<template>
  <div class="page">
      <div class="page-heading">
          <div>
              <h1>Progres Pemulihan</h1>
              <p>Catat perkembangan pasien dari waktu ke waktu.</p>
          </div>
          <button v-if="!showForm" class="btn btn-primary" @click="tambahBaru">+ Tambah Progres</button>
      </div>
      
      <div class="notice">
          Skor progres adalah catatan subjektif untuk keperluan prototipe, bukan ukuran klinis.
      </div>

      <!-- LAYOUT UTAMA: FORM (KIRI) & GRAFIK (KANAN) -->
      <div class="dashboard-grid" style="margin-bottom: 24px;">
          
          <!-- FORM INPUT -->
          <div v-if="showForm" class="panel">
              <div class="panel-heading"><h3>{{ editId ? 'Edit Progres' : 'Tambah Progres' }}</h3></div>
              <form @submit.prevent="simpanProgress">
                  <div class="form-grid">
                      <div class="full-width">
                          <label>Pilih pasien</label>
                          <select v-model="form.patient_id" required>
                              <option value="">Pilih pasien</option>
                              <option v-for="p in patients" :key="p.id" :value="p.id">{{ p.nama }}</option>
                          </select>
                      </div>
                      <div>
                          <label>Tanggal</label>
                          <input type="date" v-model="form.tanggal" required>
                      </div>
                      <div>
                          <label>Skor progres (0–100)</label>
                          <input type="number" min="0" max="100" v-model="form.skor" placeholder="Contoh: 60" required>
                      </div>
                      <div class="full-width">
                          <label>Catatan perkembangan</label>
                          <textarea v-model="form.catatan" placeholder="Tuliskan perubahan yang diamati..."></textarea>
                      </div>
                  </div>
                  <div style="display: flex; gap: 10px; margin-top: 15px;">
                      <button class="btn btn-primary" type="submit" :disabled="isLoading">
                          {{ isLoading ? 'Menyimpan...' : (editId ? 'Update' : 'Simpan') }}
                      </button>
                      <button class="btn" type="button" @click="resetForm" style="background: #e5e7eb;">Batal</button>
                  </div>
              </form>
          </div>

          <!-- GRAFIK LINGKARAN (MUNCUL TERUS) -->
          <div class="panel" style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
              <h3 style="margin-bottom: 20px; align-self: flex-start;">Rata-rata Progres</h3>
              
              <div class="donut-chart" :style="{ background: `conic-gradient(${chartColor} ${averageScore}%, #e5e7eb 0)` }">
                  <div class="donut-inner">
                      <span class="donut-value">{{ averageScore }}%</span>
                      <span class="donut-label">Rata-rata</span>
                  </div>
              </div>
              <p style="margin-top: 15px; text-align: center; color: var(--muted); font-size: 13px;">
                  Berdasarkan {{ progressList.length }} catatan terakhir.
              </p>
          </div>
      </div>

      <!-- TABEL RIWAYAT -->
      <div class="panel">
          <div class="panel-heading"><h3>Riwayat Progres</h3></div>
          <div class="table-wrap">
              <table>
                  <thead>
                      <tr><th>Tanggal</th><th>Pasien</th><th>Skor</th><th>Catatan</th><th>Aksi</th></tr>
                  </thead>
                  <tbody>
                      <tr v-if="progressList.length === 0">
                          <td colspan="5" class="empty">Belum ada progres.</td>
                      </tr>
                      <tr v-for="p in progressList" :key="p.id">
                          <td>{{ p.tanggal }}</td>
                          <td><strong>{{ p.nama_pasien }}</strong></td>
                          <td><strong>{{ p.skor }}/100</strong></td>
                          <td>{{ p.catatan }}</td>
                          <td style="display: flex; gap: 8px;">
                             <button class="btn btn-small" @click="editProgress(p)" style="background: #e0f2fe; color: #0369a1;">Edit</button>
                             <button class="btn btn-small btn-danger" @click="hapusProgress(p.id)">Hapus</button>
                          </td>
                      </tr>
                  </tbody>
              </table>
          </div>
      </div>
  </div>
</template>

<style scoped>
/* CSS GRAFIK DONAT */
.donut-chart {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.5s ease-in-out;
    flex-shrink: 0;
}
.donut-inner {
    width: 120px;
    height: 120px;
    background: white;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}
.donut-value {
    font-size: 28px;
    font-weight: 800;
    color: var(--navy);
}
.donut-label {
    font-size: 12px;
    color: var(--muted);
    font-weight: 600;
}
</style>