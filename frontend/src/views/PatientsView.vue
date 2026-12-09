<script setup>
import { ref, onMounted, onUnmounted, onActivated, computed } from 'vue'

const caregiverName = ref(localStorage.getItem('caregiverName') || 'Caregiver')
const isLoading = ref(true)
const stats = ref({ patients: 0, observations: 0, journals: 0, progress: 0 })
const recentPatients = ref([])

const totalData = computed(() => {
  return stats.value.patients + stats.value.observations + stats.value.journals + stats.value.progress
})

const syncCaregiverName = () => {
  caregiverName.value = localStorage.getItem('caregiverName') || 'Caregiver'
}

const safeFetchJson = async (url) => {
  try {
    const res = await fetch(url)
    if (!res.ok) return null
    return await res.json()
  } catch (err) {
    console.error(`Gagal memuat ${url}:`, err)
    return null
  }
}

const fetchStats = async (showSkeleton = true) => {
  if (showSkeleton) isLoading.value = true

  try {
    const [resPasien, resObs, resJurnal, resProgres] = await Promise.all([
      safeFetchJson('/api/pasien.php'),
      safeFetchJson('/api/observasi.php'),
      safeFetchJson('/api/jurnal.php'),
      safeFetchJson('/api/progres.php')
    ])

    const pasienList = Array.isArray(resPasien?.data) ? resPasien.data : []
    const obsList = Array.isArray(resObs?.data) ? resObs.data : []
    const jurnalList = Array.isArray(resJurnal?.data) ? resJurnal.data : []
    const progresList = Array.isArray(resProgres?.data) ? resProgres.data : []

    stats.value.patients = pasienList.length
    recentPatients.value = pasienList.slice(0, 5)
    stats.value.observations = obsList.length
    stats.value.journals = jurnalList.length
    stats.value.progress = progresList.length
  } catch (error) {
    console.error('Gagal mengambil data:', error)
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  syncCaregiverName()
  window.addEventListener('profile-updated', syncCaregiverName)
  fetchStats(true)
})

onUnmounted(() => {
  window.removeEventListener('profile-updated', syncCaregiverName)
})

onActivated(() => {
  syncCaregiverName()
  fetchStats(false)
})
</script>

<template>
  <div>
    <!-- Sapaan Personal dengan Nama User -->
    <div class="page-heading">
      <div>
        <h1 style="display: flex; align-items: center; gap: 10px;">
          <span>Halo, <span>{{ caregiverName }}</span>!</span>
          <img
            src="/wave.png"
            alt="Wave"
            style="width: 30px; height: 30px; object-fit: contain; display: inline-block;"
          />
        </h1>
        <p>Mari pantau perkembangan dan kondisi harian pasien hari ini.</p>
      </div>
    </div>

    <!-- KARTU STATISTIK (Skeleton saat Loading) -->
    <div v-if="isLoading" class="stats-grid">
      <div v-for="n in 4" :key="n" class="stat-card">
        <div class="skeleton skel-icon"></div>
        <div class="skeleton skel-label"></div>
        <div class="skeleton skel-number"></div>
      </div>
    </div>

    <div v-else class="stats-grid fade-in-content">
      <div class="stat-card">
        <img src="/total_pasien.png" alt="Total Pasien" width="32" height="32" style="margin-bottom: 8px;" />
        <div class="stat-label">Total Pasien</div>
        <div class="stat-number">{{ stats.patients }}</div>
      </div>
      <div class="stat-card">
        <img src="/observasi.png" alt="Total Observasi" width="32" height="32" style="margin-bottom: 8px;" />
        <div class="stat-label">Total Observasi</div>
        <div class="stat-number">{{ stats.observations }}</div>
      </div>
      <div class="stat-card">
        <img src="/journal.png" alt="Jurnal Harian" width="32" height="32" style="margin-bottom: 8px;" />
        <div class="stat-label">Jurnal Harian</div>
        <div class="stat-number">{{ stats.journals }}</div>
      </div>
      <div class="stat-card">
        <img src="/progress.png" alt="Catatan Progres" width="32" height="32" style="margin-bottom: 8px;" />
        <div class="stat-label">Catatan Progres</div>
        <div class="stat-number">{{ stats.progress }}</div>
      </div>
    </div>

    <!-- PANEL BAWAH (Skeleton saat Loading) -->
    <div v-if="isLoading" class="dashboard-grid">
      <div class="panel">
        <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center;">
          <div class="skeleton skel-title"></div>
          <div class="skeleton skel-btn"></div>
        </div>
        <div v-for="n in 3" :key="n" class="skel-row-card">
          <div class="skeleton skel-row-title"></div>
          <div class="skeleton skel-row-sub"></div>
        </div>
      </div>

      <div class="panel" style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
        <div class="skeleton skel-title" style="align-self: flex-start; margin-bottom: 22px;"></div>
        <div class="skeleton skel-donut"></div>
        <div style="display: flex; flex-direction: column; gap: 12px; width: 100%;">
          <div v-for="n in 4" :key="n" style="display: flex; justify-content: space-between;">
            <div class="skeleton skel-line-sm"></div>
            <div class="skeleton skel-line-xs"></div>
          </div>
        </div>
      </div>
    </div>

    <div v-else class="dashboard-grid fade-in-content" :style="{ '--total-data': totalData }">
      <div class="panel">
        <div class="panel-heading" style="display:flex; justify-content:space-between;">
          <h3>Pasien Terdaftar</h3>
          <router-link to="/patients" class="btn btn-small">Lihat semua</router-link>
        </div>
        <div v-if="recentPatients.length === 0" class="empty" style="text-align:center; color:var(--muted);">
          Belum ada pasien terdaftar.
        </div>
        <div v-else>
          <div
            v-for="p in recentPatients"
            :key="p.id"
            class="record-item"
            style="padding:13px; border:1px solid var(--border); border-radius:11px; margin-bottom:10px;"
          >
            <strong>{{ p.nama }}</strong><br />
            <small style="color:var(--muted);">{{ p.usia }} tahun · {{ p.kondisi }}</small>
          </div>
        </div>
      </div>

      <div class="panel" style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
        <h3 style="margin-bottom: 20px; align-self: flex-start;">Ringkasan Data</h3>

        <div
          style="position: relative; width: 150px; height: 150px; border-radius: 50%; background: conic-gradient(var(--purple) 0% calc(var(--total-data) * 5%), #e5e7eb 0%); display: flex; align-items: center; justify-content: center; margin-bottom: 20px;"
        >
          <div
            style="width: 110px; height: 110px; background: white; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center;"
          >
            <span style="font-size: 24px; font-weight: bold; color: var(--text);">{{ totalData }}</span>
            <span style="font-size: 11px; color: var(--muted);">Total Data</span>
          </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 10px; width: 100%;">
          <div style="display: flex; justify-content: space-between; font-size: 13px;">
            <span style="color: var(--muted);">Total Pasien</span>
            <strong>{{ stats.patients }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 13px;">
            <span style="color: var(--muted);">Total Observasi</span>
            <strong>{{ stats.observations }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 13px;">
            <span style="color: var(--muted);">Jurnal Harian</span>
            <strong>{{ stats.journals }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 13px;">
            <span style="color: var(--muted);">Catatan Progres</span>
            <strong>{{ stats.progress }}</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Animasi Shimmer Skeleton Loading */
.skeleton {
  background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
  background-size: 200% 100%;
  animation: shimmer 1.4s infinite linear;
  border-radius: 8px;
}

.skel-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  margin-bottom: 10px;
}

.skel-label {
  width: 55%;
  height: 13px;
  margin-bottom: 10px;
}

.skel-number {
  width: 36%;
  height: 28px;
}

.skel-title {
  width: 140px;
  height: 20px;
}

.skel-btn {
  width: 82px;
  height: 28px;
  border-radius: 8px;
}

.skel-row-card {
  padding: 13px;
  border: 1px solid var(--border, #e2e8f0);
  border-radius: 11px;
  margin-bottom: 10px;
}

.skel-row-title {
  width: 48%;
  height: 15px;
  margin-bottom: 8px;
}

.skel-row-sub {
  width: 72%;
  height: 12px;
}

.skel-donut {
  width: 150px;
  height: 150px;
  border-radius: 50%;
  margin-bottom: 22px;
}

.skel-line-sm {
  width: 42%;
  height: 13px;
}

.skel-line-xs {
  width: 24px;
  height: 13px;
}

.fade-in-content {
  animation: fadeIn 0.28s ease-out;
}

@keyframes shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(4px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>