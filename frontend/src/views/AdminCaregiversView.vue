<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Kelola Akun Caregiver</h1>
        <p>Daftar caregiver yang terdaftar di aplikasi.</p>
      </div>
      <router-link to="/admin" class="btn" style="background: #e2e8f0; color: #0f172a; text-decoration: none;">&larr; Kembali</router-link>
    </div>

    <div class="panel">
      <div class="panel-heading"><h3>Daftar Pengguna</h3></div>
      <div v-if="users.length === 0" class="empty">Belum ada pengguna.</div>
      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr><th>Nama</th><th>Role</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <tr v-for="u in users" :key="u.id">
              <td><strong>{{ u.nama }}</strong></td>
              <td>
                <span class="badge" :style="u.role === 'admin' ? 'background:#dbeafe; color:#2563eb;' : 'background:#e2e8f0; color:#334155;'">{{ u.role }}</span>
              </td>
              <td>
                <button v-if="u.role !== 'admin'" class="btn btn-small btn-danger" @click="hapusUser(u.id)">Hapus</button>
                <span v-else style="font-size: 12px; color: #64748b;">(Admin)</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const users = ref([])

const fetchUsers = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/admin.php')
    const data = await res.json()
    if (data.success) users.value = data.data
  } catch (error) { console.error(error) }
}

const hapusUser = async (id) => {
  const userToDelete = users.value.find(u => u.id === id)
  if (userToDelete && userToDelete.role === 'admin') {
    alert("Akses Ditolak! Anda tidak bisa menghapus sesama Admin."); return
  }
  if (!confirm("Yakin hapus akun ini?")) return
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/admin.php', {
      method: 'DELETE', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id })
    })
    const result = await res.json()
    if (result.success) { alert("User dihapus!"); fetchUsers() }
  } catch (error) { console.error(error) }
}

onMounted(() => fetchUsers())
</script>