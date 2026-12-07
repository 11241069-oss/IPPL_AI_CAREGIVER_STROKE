<script setup>
import { ref, onMounted } from 'vue'

const patients = ref([])
const editId = ref(null)
const showForm = ref(false)
const form = ref({ nama: '', usia: '', kondisi: '', status: 'Sedang didampingi' })
const isLoading = ref(false)

const fetchPatients = async () => {
    try {
        const response = await fetch('http://localhost/IPPL_STROKE/api/pasien.php')
        const result = await response.json()
        if (result.success) patients.value = result.data
    } catch (error) { console.error(error) }
}

const simpanPasien = async () => {
    if (!form.value.nama || !form.value.usia || !form.value.kondisi) {
        return alert("Nama, Usia, dan Gejala Klinis wajib diisi!");
    }
    isLoading.value = true
    try {
        const payload = { ...form.value, id: editId.value } 
        const response = await fetch('http://localhost/IPPL_STROKE/api/pasien.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
        })
        const result = await response.json()
        if (result.success) {
            alert(result.message)
            resetForm()
            fetchPatients()
        } else { alert("Gagal: " + result.message) }
    } catch (error) { alert("Error: " + error.message) } 
    finally { isLoading.value = false }
}

const editPasien = (p) => {
    editId.value = p.id
    form.value.nama = p.nama
    form.value.usia = p.usia
    form.value.kondisi = p.kondisi
    form.value.status = p.status
    showForm.value = true
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

const tambahBaru = () => {
    resetForm()
    showForm.value = true
}

const resetForm = () => {
    editId.value = null
    form.value = { nama: '', usia: '', kondisi: '', status: 'Sedang didampingi' }
    showForm.value = false
}

const hapusPasien = async (id) => {
    if (!confirm("Yakin hapus pasien ini?")) return
    try {
        const response = await fetch('http://localhost/IPPL_STROKE/api/pasien.php', {
            method: 'DELETE', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
        })
        const result = await response.json()
        if (result.success) { alert("Pasien dihapus!"); fetchPatients() }
    } catch (error) { console.error(error) }
}

onMounted(() => fetchPatients())
</script>

<template>
  <div class="page">
      <div class="page-heading">
          <div>
              <h1>Data Pasien</h1>
              <p>Kelola informasi pasien yang didampingi.</p>
          </div>
          <button v-if="!showForm" class="btn btn-primary" @click="tambahBaru">+ Tambah Pasien</button>
      </div>

      <div v-if="showForm" class="panel">
          <div class="panel-heading"><h3>{{ editId ? 'Edit Pasien' : 'Tambah Pasien' }}</h3></div>
          <form @submit.prevent="simpanPasien">
              <div class="form-grid">
                  <div>
                      <label>Nama pasien</label>
                      <input type="text" v-model="form.nama" placeholder="Nama lengkap">
                  </div>
                  <div>
                      <label>Usia</label>
                      <input type="number" v-model="form.usia" placeholder="Usia">
                  </div>
                  <div>
                      <label>Gejala Klinis (SeGeRa Ke RS)</label>
                      <select v-model="form.kondisi">
                          <option value="">Pilih gejala klinis...</option>
                          <optgroup label="Deteksi Dini Stroke (Kemenkes RI)">
                              <option value="Senyum Tidak Simetris (Mencong)">Senyum Tidak Simetris (Mencong)</option>
                              <option value="Gerak Separuh Anggota Tubuh Melemah">Gerak Separuh Anggota Tubuh Melemah</option>
                              <option value="Bicara Pelo / Tidak Jelas">Bicara Pelo / Tidak Jelas</option>
                              <option value="Kebas / Baal / Kesemutan Separuh Tubuh">Kebas / Baal / Kesemutan Separuh Tubuh</option>
                              <option value="Rabun / Pandangan Kabur Mendadak">Rabun / Pandangan Kabur Mendadak</option>
                              <option value="Sakit Kepala Hebat / Pusing Berputar">Sakit Kepala Hebat / Pusing Berputar</option>
                          </optgroup>
                          <optgroup label="Kondisi Fungsional (Dampak Lanjutan)">
                              <option value="Gangguan Menelan (Disfagia)">Gangguan Menelan (Disfagia)</option>
                              <option value="Penurunan Kesadaran">Penurunan Kesadaran</option>
                              <option value="Ketergantungan Total (ADL)">Ketergantungan Total (ADL)</option>
                          </optgroup>
                      </select>
                  </div>
                  <div>
                      <label>Status pendampingan</label>
                      <select v-model="form.status">
                          <option value="Sedang didampingi">Sedang didampingi</option>
                          <option value="Selesai didampingi">Selesai didampingi</option>
                      </select>
                  </div>
              </div>
              <div style="display: flex; gap: 10px; margin-top: 15px;">
                  <button class="btn btn-primary" type="submit" :disabled="isLoading">
                      {{ isLoading ? 'Menyimpan...' : (editId ? 'Update Pasien' : 'Simpan Pasien') }}
                  </button>
                  <button class="btn" type="button" @click="resetForm" style="background: #e5e7eb; color: #374151;">Batal</button>
              </div>
          </form>
      </div>

      <div class="panel">
          <div class="panel-heading"><h3>Daftar Pasien</h3></div>
          <div class="table-wrap">
              <table>
                  <thead>
                      <tr><th>Nama</th><th>Usia</th><th>Gejala Klinis</th><th>Status</th><th>Aksi</th></tr>
                  </thead>
                  <tbody>
                      <tr v-if="patients.length === 0"><td colspan="5" class="empty">Belum ada pasien.</td></tr>
                      <tr v-for="p in patients" :key="p.id">
                          <td><strong>{{ p.nama }}</strong></td>
                          <td>{{ p.usia }} tahun</td>
                          <td><span class="badge">{{ p.kondisi }}</span></td>
                          <td><span class="badge">{{ p.status }}</span></td>
                          <td style="display: flex; gap: 8px;">
                             <button class="btn btn-small" @click="editPasien(p)" style="background: #e0f2fe; color: #0369a1;">Edit</button>
                             <button class="btn btn-small btn-danger" @click="hapusPasien(p.id)">Hapus</button>
                          </td>
                      </tr>
                  </tbody>
              </table>
          </div>
      </div>
  </div>
</template>