<script setup>
import { ref, onMounted } from 'vue'

const journals = ref([]); const patients = ref([]); const editId = ref(null); const showForm = ref(false);
const form = ref({ patient_id: '', tanggal: new Date().toISOString().split('T')[0], aktivitas: '', catatan: '' });
const isLoading = ref(false)

const fetchPatients = async () => { const res = await fetch('http://localhost/IPPL_STROKE/api/pasien.php'); const result = await res.json(); if (result.success) patients.value = result.data; }
const fetchJournals = async () => { const res = await fetch('http://localhost/IPPL_STROKE/api/jurnal.php'); const result = await res.json(); if (result.success) journals.value = result.data; }

const simpanJurnal = async () => {
    if (!form.value.patient_id || !form.value.aktivitas) return alert("Wajib diisi!");
    isLoading.value = true
    try {
        const payload = { ...form.value, id: editId.value }
        const res = await fetch('http://localhost/IPPL_STROKE/api/jurnal.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
        const result = await res.json()
        if (result.success) { alert(result.message); resetForm(); fetchJournals(); } else { alert(result.message) }
    } catch (error) { alert(error.message) } finally { isLoading.value = false }
}
const editJurnal = (j) => { editId.value = j.id; form.value.patient_id = j.patient_id; form.value.tanggal = j.tanggal; form.value.aktivitas = j.aktivitas; form.value.catatan = j.catatan; showForm.value = true; }
const tambahBaru = () => { resetForm(); showForm.value = true; }
const resetForm = () => { editId.value = null; form.value = { patient_id: '', tanggal: new Date().toISOString().split('T')[0], aktivitas: '', catatan: '' }; showForm.value = false; }
const hapusJurnal = async (id) => { if (!confirm("Hapus?")) return; const res = await fetch('http://localhost/IPPL_STROKE/api/jurnal.php', { method: 'DELETE', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) }); const result = await res.json(); if (result.success) { alert("Dihapus"); fetchJournals(); } }

onMounted(() => { fetchPatients(); fetchJournals(); })
</script>

<template>
  <div class="page">
      <div class="page-heading"><div><h1>Jurnal Harian</h1><p>Dokumentasikan aktivitas.</p></div><button v-if="!showForm" class="btn btn-primary" @click="tambahBaru">+ Tambah Jurnal</button></div>
      <div v-if="showForm" class="panel">
          <div class="panel-heading"><h3>{{ editId ? 'Edit Jurnal' : 'Tambah Jurnal' }}</h3></div>
          <form @submit.prevent="simpanJurnal">
              <div class="form-grid">
                  <div><label>Pasien</label><select v-model="form.patient_id" required><option value="">Pilih</option><option v-for="p in patients" :key="p.id" :value="p.id">{{ p.nama }}</option></select></div>
                  <div><label>Tanggal</label><input type="date" v-model="form.tanggal" required></div>
                  <div class="full-width"><label>Aktivitas</label><input type="text" v-model="form.aktivitas" required></div>
                  <div class="full-width"><label>Catatan</label><textarea v-model="form.catatan"></textarea></div>
              </div>
              <div style="display: flex; gap: 10px; margin-top: 15px;">
                  <button class="btn btn-primary" type="submit" :disabled="isLoading">{{ isLoading ? '...' : (editId ? 'Update' : 'Simpan') }}</button>
                  <button class="btn" type="button" @click="resetForm" style="background: #e5e7eb;">Batal</button>
              </div>
          </form>
      </div>
      <div class="panel">
          <div class="panel-heading"><h3>Riwayat Jurnal</h3></div>
          <div class="table-wrap">
              <table>
                  <thead><tr><th>Tanggal</th><th>Pasien</th><th>Aktivitas</th><th>Catatan</th><th>Aksi</th></tr></thead>
                  <tbody>
                      <tr v-if="journals.length === 0"><td colspan="5" class="empty">Belum ada.</td></tr>
                      <tr v-for="j in journals" :key="j.id"><td>{{ j.tanggal }}</td><td><strong>{{ j.nama_pasien }}</strong></td><td>{{ j.aktivitas }}</td><td>{{ j.catatan }}</td>
                          <td style="display: flex; gap: 8px;"><button class="btn btn-small" @click="editJurnal(j)" style="background: #e0f2fe;">Edit</button><button class="btn btn-small btn-danger" @click="hapusJurnal(j.id)">Hapus</button></td>
                      </tr>
                  </tbody>
              </table>
          </div>
      </div>
  </div>
</template>