<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Monitoring Log Sistem</h1>
        <p>Riwayat aktivitas pengguna aplikasi.</p>
      </div>
      <router-link to="/admin" class="btn" style="background: #e5e7eb; color: #374151; text-decoration: none;">&larr; Kembali</router-link>
    </div>

    <div class="panel">
      <div class="panel-heading"><h3>Log Terbaru</h3></div>
      
      <div v-if="logs.length === 0" class="empty">Belum ada log aktivitas.</div>
      
      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Waktu</th>
              <th>User</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="log in logs" :key="log.id">
              <td>{{ log.waktu }}</td>
              <td><strong>{{ log.nama_user || 'User ID: ' + log.user_id }}</strong></td>
              <td>{{ log.aksi }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const logs = ref([])

const fetchLogs = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/logs.php')
    const data = await res.json()
    if (data.success) logs.value = data.data
  } catch (error) { console.error(error) }
}

onMounted(() => fetchLogs())
</script>