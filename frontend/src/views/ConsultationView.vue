<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Prioritas Konsultasi Dokter</h1>
        <p>Fitur eksklusif VIP. Jadwalkan konsultasi dengan dokter spesialis (simulasi).</p>
      </div>
    </div>

    <!-- Loading saat memeriksa status VIP -->
    <div v-if="isCheckingVip" class="panel" style="text-align: center; padding: 40px;">
      <p style="color: var(--muted);">Memeriksa status akses VIP...</p>
    </div>

    <!-- Notice Khusus VIP -->
    <div v-else-if="!isVip" class="notice warning" style="text-align: center;">
      <strong>Akses Terbatas!</strong> Halaman ini hanya untuk member VIP. <router-link to="/premium">Upgrade sekarang</router-link>.
    </div>

    <div v-else>
      <!-- Form Booking -->
      <div v-if="!showForm" class="panel" style="text-align: center; padding: 20px;">
        <h3>Butuh Konsultasi?</h3>
        <p style="color: var(--muted); margin-bottom: 15px;">Jadwalkan konsultasi dengan dokter spesialis.</p>
        <button class="btn btn-primary" @click="showForm = true">+ Booking Konsultasi</button>
      </div>

      <div v-if="showForm" class="panel">
        <div class="panel-heading"><h3>Formulir Booking Konsultasi</h3></div>
        <form @submit.prevent="simpanBooking">
          <div class="form-grid">
            <div>
              <label>Nama Pasien</label>
              <input type="text" v-model="form.patient_name" placeholder="Nama lengkap pasien" required>
            </div>
            <div>
              <label>Tanggal Konsultasi</label>
              <input type="date" v-model="form.tanggal" required>
            </div>
            <div>
              <label>Jam Konsultasi</label>
              <input type="time" v-model="form.jam" required>
            </div>
            <div class="full-width">
              <label>Keluhan / Gejala</label>
              <textarea v-model="form.keluhan" placeholder="Jelaskan keluhan pasien..." required></textarea>
            </div>
          </div>
          <div style="display: flex; gap: 10px; margin-top: 15px;">
            <button class="btn btn-primary" type="submit" :disabled="isLoading">{{ isLoading ? 'Memproses...' : 'Booking Sekarang' }}</button>
            <button class="btn" type="button" @click="showForm = false" style="background: #e5e7eb;">Batal</button>
          </div>
        </form>
      </div>

      <!-- Tabel Riwayat -->
      <div class="panel">
        <div class="panel-heading"><h3>Riwayat Konsultasi</h3></div>
        <div v-if="consultations.length === 0" class="empty">Belum ada riwayat konsultasi.</div>
        <div v-else class="table-wrap">
          <table>
            <thead>
              <tr><th>Tanggal</th><th>Jam</th><th>Pasien</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <tr v-for="c in consultations" :key="c.id">
                <td>{{ c.tanggal }}</td>
                <td>{{ c.jam }}</td>
                <td><strong>{{ c.patient_name }}</strong></td>
                <td>{{ c.keluhan }}</td>
                <td>
                  <span class="badge" :style="c.status === 'Selesai' ? 'background: #E4F6ED; color: #20744F;' : 'background: #fff2e0; color: #885515;'">
                    {{ c.status }}
                  </span>
                </td>
                <td>
                  <!-- TOMBOL SELESAI (KALAU STATUS BELUM SELESAI) -->
                  <button v-if="c.status !== 'Selesai'" class="btn btn-small btn-primary" @click="selesaikanKonsultasi(c.id)">Selesai</button>
                  
                  <!-- IKON CHECK (KALAU UDAH SELESAI) -->
                  <span v-else style="font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 5px;">
                    <img src="/check.png" alt="Selesai" width="16" height="16"> Tuntas
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'

const userName = localStorage.getItem('caregiverName') || ''
const vipCacheKey = `isVip_${userName}`

const isVip = ref(localStorage.getItem(vipCacheKey) === 'true')
const isCheckingVip = ref(!isVip.value)
const isLoading = ref(false)
const showForm = ref(false)
const consultations = ref([])

const form = reactive({ patient_name: '', tanggal: '', jam: '', keluhan: '' })

const checkVip = async () => {
  try {
    const res = await fetch('/api/vip.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'check', nama: userName })
    })
    const data = await res.json()
    if (data.success) {
      const status = data.is_premium === 1 || data.is_premium === '1'
      isVip.value = status
      localStorage.setItem(vipCacheKey, String(status))
      if (status && consultations.value.length === 0) {
        fetchConsultations()
      }
    }
  } catch (error) {
    console.error(error)
  } finally {
    isCheckingVip.value = false
  }
}

const fetchConsultations = async () => {
  try {
    const res = await fetch(`/api/consultation.php?user_name=${encodeURIComponent(userName)}`)
    const data = await res.json()
    if (data.success) consultations.value = data.data
  } catch (error) {
    console.error(error)
  }
}

const simpanBooking = async () => {
  isLoading.value = true
  try {
    const res = await fetch('/api/consultation.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...form, user_name: userName })
    })
    const data = await res.json()
    if (data.success) {
      alert(data.message)
      showForm.value = false
      form.patient_name = ''; form.tanggal = ''; form.jam = ''; form.keluhan = ''
      fetchConsultations()
    } else {
      alert("Gagal: " + data.message)
    }
  } catch (error) {
    console.error(error)
  } finally {
    isLoading.value = false
  }
}

const selesaikanKonsultasi = async (id) => {
  if (!confirm("Tandai konsultasi ini sebagai Selesai?")) return
  try {
    const res = await fetch('/api/consultation.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id })
    })
    const data = await res.json()
    if (data.success) {
      alert(data.message)
      fetchConsultations()
    } else {
      alert("Gagal: " + data.message)
    }
  } catch (error) {
    console.error(error)
  }
}

onMounted(() => {
  if (isVip.value) fetchConsultations()
  checkVip()
})
</script>