<script setup>
import { ref, onMounted } from 'vue'

const observations = ref([])
const patients = ref([])
const editId = ref(null)
const showForm = ref(false) // State buat nampilin form

const form = ref({
    patient_id: '',
    tanggal: new Date().toISOString().split('T')[0],
    tekanan_darah: '',
    gula_darah: '',
    gejala_klinis: '',
    tingkat_perhatian: 'Stabil',
    catatan: ''
})
const isLoading = ref(false)

const fetchPatients = async () => {
    const res = await fetch('http://localhost/IPPL_STROKE/api/pasien.php')
    const result = await res.json()
    if (result.success) patients.value = result.data
}

const fetchObservations = async () => {
    const res = await fetch('http://localhost/IPPL_STROKE/api/observasi.php')
    const result = await res.json()
    if (result.success) observations.value = result.data
}

const simpanObservasi = async () => {
    if (!form.value.patient_id || !form.value.tekanan_darah || !form.value.gula_darah) {
        return alert("Pasien, Tekanan Darah, dan Gula Darah wajib diisi!");
    }
    
    isLoading.value = true
    try {
        const payload = { ...form.value, id: editId.value }
        const res = await fetch('http://localhost/IPPL_STROKE/api/observasi.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
        })
        const result = await res.json()
        
        if (result.success) {
            alert(result.message)
            resetForm()
            fetchObservations()
        } else { alert("Gagal: " + result.message) }
    } catch (error) { alert("Error: " + error.message) } 
    finally { isLoading.value = false }
}

const editObservasi = (o) => {
    editId.value = o.id
    form.value.patient_id = o.patient_id
    form.value.tanggal = o.tanggal
    form.value.tekanan_darah = o.tekanan_darah
    form.value.gula_darah = o.gula_darah
    form.value.gejala_klinis = o.gejala_klinis
    form.value.tingkat_perhatian = o.tingkat_perhatian
    form.value.catatan = o.catatan
    showForm.value = true
}

const tambahBaru = () => {
    resetForm()
    showForm.value = true
}

const resetForm = () => {
    editId.value = null
    form.value = { patient_id: '', tanggal: new Date().toISOString().split('T')[0], tekanan_darah: '', gula_darah: '', gejala_klinis: '', tingkat_perhatian: 'Stabil', catatan: '' }
    showForm.value = false
}

const hapusObservasi = async (id) => {
    if (!confirm("Yakin hapus observasi ini?")) return
    try {
        const res = await fetch('http://localhost/IPPL_STROKE/api/observasi.php', {
            method: 'DELETE', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
        })
        const result = await res.json()
        if (result.success) { alert("Observasi dihapus!"); fetchObservations() }
    } catch (error) { console.error(error) }
}

onMounted(() => {
    fetchPatients()
    fetchObservations()
})
</script>

<template>
  <div class="page">
      <div class="page-heading">
          <div>
              <h1>Observasi Pasien</h1>
              <p>Catat tanda vital dan gejala klinis pasien.</p>
          </div>
          <button v-if="!showForm" class="btn btn-primary" @click="tambahBaru">+ Tambah Observasi</button>
      </div>
      
      <div class="notice warning">
          Interpretasi aplikasi hanya berupa bantuan pencatatan. Hasilnya bukan diagnosis medis.
      </div>

      <div v-if="showForm" class="panel">
          <div class="panel-heading"><h3>{{ editId ? 'Edit Observasi' : 'Tambah Observasi' }}</h3></div>
          <form @submit.prevent="simpanObservasi">
              <div class="form-grid">
                  <div>
                      <label>Pilih pasien</label>
                      <select v-model="form.patient_id" required>
                          <option value="">Pilih pasien</option>
                          <option v-for="p in patients" :key="p.id" :value="p.id">{{ p.nama }}</option>
                      </select>
                  </div>
                  <div>
                      <label>Tanggal observasi</label>
                      <input type="date" v-model="form.tanggal" required>
                  </div>
                  <div>
                      <label>Tekanan Darah (mmHg)</label>
                      <input type="text" v-model="form.tekanan_darah" placeholder="Contoh: 120/80" required>
                  </div>
                  <div>
                      <label>Gula Darah (mg/dL)</label>
                      <input type="number" v-model="form.gula_darah" placeholder="Contoh: 140" required>
                  </div>
                  <div>
                      <label>Gejala Klinis</label>
                      <select v-model="form.gejala_klinis">
                          <option value="">Pilih gejala...</option>
                          <option value="Senyum Tidak Simetris (Mencong)">Senyum Tidak Simetris</option>
                          <option value="Gerak Separuh Anggota Tubuh Melemah">Gerak Melemah</option>
                          <option value="Bicara Pelo / Tidak Jelas">Bicara Pelo</option>
                          <option value="Kebas / Baal / Kesemutan Separuh Tubuh">Kebas/Baal</option>
                          <option value="Rabun / Pandangan Kabur Mendadak">Pandangan Kabur</option>
                          <option value="Sakit Kepala Hebat / Pusing Berputar">Sakit Kepala Hebat</option>
                          <option value="Gangguan Menelan (Disfagia)">Gangguan Menelan</option>
                      </select>
                  </div>
                  <div>
                      <label>Tingkat perhatian</label>
                      <select v-model="form.tingkat_perhatian" required>
                          <option>Stabil</option>
                          <option>Perlu perhatian</option>
                          <option>Perlu evaluasi medis</option>
                      </select>
                  </div>
                  <div class="full-width">
                      <label>Catatan observasi</label>
                      <textarea v-model="form.catatan" placeholder="Tuliskan hal yang diamati..."></textarea>
                  </div>
              </div>
              <div style="display: flex; gap: 10px; margin-top: 15px;">
                  <button class="btn btn-primary" type="submit" :disabled="isLoading">
                      {{ isLoading ? 'Menyimpan...' : (editId ? 'Update Observasi' : 'Simpan Observasi') }}
                  </button>
                  <button class="btn" type="button" @click="resetForm" style="background: #e5e7eb; color: #374151;">Batal</button>
              </div>
          </form>
      </div>

      <div class="panel">
          <div class="panel-heading"><h3>Riwayat Observasi</h3></div>
          <div class="table-wrap">
              <table>
                  <thead>
                      <tr><th>Tanggal</th><th>Pasien</th><th>Tanda Vital (TD / GDS)</th><th>Gejala</th><th>Tingkat</th><th>Aksi</th></tr>
                  </thead>
                  <tbody>
                      <tr v-if="observations.length === 0">
                          <td colspan="6" class="empty">Belum ada observasi.</td>
                      </tr>
                      <tr v-for="o in observations" :key="o.id">
                          <td>{{ o.tanggal }}</td>
                          <td><strong>{{ o.nama_pasien }}</strong></td>
                          <td>{{ o.tekanan_darah }} mmHg / {{ o.gula_darah }} mg/dL</td>
                          <td>{{ o.gejala_klinis }}</td>
                          <td><span class="badge">{{ o.tingkat_perhatian }}</span></td>
                          <td style="display: flex; gap: 8px;">
                             <button class="btn btn-small" @click="editObservasi(o)" style="background: #e0f2fe; color: #0369a1;">Edit</button>
                             <button class="btn btn-small btn-danger" @click="hapusObservasi(o.id)">Hapus</button>
                          </td>
                      </tr>
                  </tbody>
              </table>
          </div>
      </div>
  </div>
</template>