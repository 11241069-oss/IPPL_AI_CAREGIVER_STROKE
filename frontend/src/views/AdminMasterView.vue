<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Data Master</h1>
        <p>Kelola data referensi aplikasi (gejala, terapi, dll).</p>
      </div>
      <router-link to="/admin" class="btn" style="background: #e5e7eb; color: #374151; text-decoration: none;">&larr; Kembali</router-link>
    </div>

    <!-- Form Tambah Data -->
    <div class="panel">
      <div class="panel-heading"><h3>Tambah Data Baru</h3></div>
      <form @submit.prevent="simpanData">
        <div class="form-grid">
          <div>
            <label>Kategori</label>
            <select v-model="form.kategori" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
              <option value="">Pilih Kategori...</option>
              <option value="Gejala">Gejala</option>
              <option value="Terapi">Terapi</option>
              <option value="Obat">Obat</option>
            </select>
          </div>
          <div>
            <label>Nama Data</label>
            <input type="text" v-model="form.nama" placeholder="Contoh: Nyeri Kepala" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
          </div>
          <div style="grid-column: 1 / -1;">
            <label>Deskripsi</label>
            <textarea v-model="form.deskripsi" placeholder="Penjelasan singkat..." rows="2" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ccc;"></textarea>
          </div>
        </div>
        <button class="btn btn-primary" type="submit" style="margin-top: 10px;">Simpan Data</button>
      </form>
    </div>

    <!-- Tabel Data Master -->
    <div class="panel">
      <div class="panel-heading"><h3>Daftar Data Master</h3></div>
      <div v-if="masterData.length === 0" class="empty">Belum ada data master.</div>
      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr><th>Kategori</th><th>Nama</th><th>Deskripsi</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <tr v-for="item in masterData" :key="item.id">
              <td><span class="badge" style="background:#e5e7eb; color:#374151;">{{ item.kategori }}</span></td>
              <td><strong>{{ item.nama }}</strong></td>
              <td>{{ item.deskripsi }}</td>
              <td>
                <button class="btn btn-small btn-danger" @click="hapusData(item.id)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'

const masterData = ref([])
const form = reactive({ kategori: '', nama: '', deskripsi: '' })

// Ambil data dari API
const fetchMasterData = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/master.php')
    const data = await res.json()
    if (data.success) masterData.value = data.data
  } catch (error) { console.error(error) }
}

// Simpan data baru
const simpanData = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/master.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(form)
    })
    const result = await res.json()
    if (result.success) {
      alert("Data berhasil disimpan!")
      form.kategori = ''; form.nama = ''; form.deskripsi = ''
      fetchMasterData()
    } else { alert("Gagal: " + result.message) }
  } catch (error) { console.error(error) }
}

// Hapus data
const hapusData = async (id) => {
  if (!confirm("Yakin hapus data ini?")) return
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/master.php', {
      method: 'DELETE', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
    })
    const result = await res.json()
    if (result.success) { alert("Data dihapus!"); fetchMasterData() }
  } catch (error) { console.error(error) }
}

onMounted(() => fetchMasterData())
</script>