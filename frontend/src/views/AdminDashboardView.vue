<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1 style="display: flex; align-items: center; gap: 10px;">
          Halo, {{ adminName }}!
          <img src="/admin.png" alt="Icon Admin" style="width: 40px; height: 40px; object-fit: contain;" />
        </h1>
        <p>Selamat datang di Panel Kendali. Berikut ringkasan sistem hari ini.</p>
      </div>
      <button
        type="button"
        class="btn"
        style="background: #e2e8f0; color: #0f172a;"
        @click="fetchDashboardStats"
        :disabled="isLoading"
      >
        {{ isLoading ? 'Memuat...' : '↻ Refresh Data' }}
      </button>
    </div>

    <div v-if="errorMsg" class="error-banner">
      {{ errorMsg }}
    </div>

    <!-- Skeleton saat Loading -->
    <div v-if="isLoading" class="stats-grid" style="margin-bottom: 24px;">
      <div v-for="n in 3" :key="n" class="stat-card">
        <div class="skeleton skel-label"></div>
        <div class="skeleton skel-number"></div>
      </div>
    </div>

    <!-- Statistik Real-Time dari Database -->
    <div v-else class="stats-grid fade-in-content" style="margin-bottom: 24px;">
      <div class="stat-card">
        <div class="stat-label">Total Caregiver</div>
        <div class="stat-number">{{ totalCaregivers }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Pasien</div>
        <div class="stat-number">{{ totalPatients }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Log Hari Ini</div>
        <div class="stat-number">{{ totalLogs }}</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const adminName = ref(localStorage.getItem('caregiverName') || 'Admin')
const isLoading = ref(true)
const errorMsg = ref('')
const totalCaregivers = ref(0)
const totalPatients = ref(0)
const totalLogs = ref(0)

const fetchDashboardStats = async () => {
  isLoading.value = true
  errorMsg.value = ''
  try {
    const res = await fetch('/api/admin.php?action=stats')
    const data = await res.json()

    if (res.ok && data.success && data.stats) {
      totalCaregivers.value = Number(data.stats.total_caregivers) || 0
      totalPatients.value = Number(data.stats.total_patients) || 0
      totalLogs.value = Number(data.stats.logs_today) || 0
    } else {
      errorMsg.value = data.message || 'Gagal memuat ringkasan data dari database.'
    }
  } catch (error) {
    console.error(error)
    errorMsg.value = 'Tidak dapat terhubung ke server database.'
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  fetchDashboardStats()
})
</script>

<style scoped>
.error-banner {
  background: #fee2e2;
  color: #b91c1c;
  border: 1px solid #fecaca;
  padding: 12px 16px;
  border-radius: 10px;
  margin-bottom: 18px;
  font-size: 14px;
  font-weight: 500;
}

.skeleton {
  background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
  background-size: 200% 100%;
  animation: shimmer 1.4s infinite linear;
  border-radius: 8px;
}

.skel-label {
  width: 50%;
  height: 14px;
  margin-bottom: 10px;
}

.skel-number {
  width: 35%;
  height: 28px;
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