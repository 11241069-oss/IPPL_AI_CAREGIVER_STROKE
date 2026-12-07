<template>
  <aside id="sidebar" class="sidebar">
    <div class="brand">
      <div class="brand-icon">
        <img src="/logo aplikasi.png" alt="Logo" style="width: 100%; height: 100%; object-fit: contain;">
      </div>
      <div class="brand-text">AI Caregiver<br><span>Assistant</span></div>
    </div>

    <!-- MENU UNTUK ADMIN -->
    <template v-if="isAdmin">
      <div class="nav-label">MENU ADMIN</div>
      
      <router-link to="/admin" class="nav-button" active-class="active">
        <img class="nav-icon" src="/dashboard.png" alt="Dashboard" width="20" height="20">
        Dashboard Admin
      </router-link>
      <router-link to="/admin/caregivers" class="nav-button" active-class="active">
        <img class="nav-icon" src="/kelola_akun_caregiver.png" alt="Kelola Caregiver" width="20" height="20">
        Kelola Caregiver
      </router-link>
      <router-link to="/admin/logs" class="nav-button" active-class="active">
        <img class="nav-icon" src="/log_sistem.png" alt="Log Sistem" width="20" height="20">
        Log Sistem
      </router-link>
      <router-link to="/admin/master" class="nav-button" active-class="active">
        <img class="nav-icon" src="/data_master.png" alt="Data Master" width="20" height="20">
        Data Master
      </router-link>
      <router-link to="/admin/ai" class="nav-button" active-class="active">
        <img class="nav-icon" src="/batasan_ai.png" alt="Konfigurasi AI" width="20" height="20">
        Konfigurasi AI
      </router-link>
    </template>

    <!-- MENU UNTUK CAREGIVER -->
    <template v-else>
      <div class="nav-label">MENU UTAMA</div>
      
      <router-link to="/dashboard" class="nav-button" active-class="active">
        <img class="nav-icon" src="/dashboard.png" alt="Dashboard" width="20" height="20"> Dashboard
      </router-link>
      <router-link to="/patients" class="nav-button" active-class="active">
        <img class="nav-icon" src="/total_pasien.png" alt="Data Pasien" width="20" height="20"> Data Pasien
      </router-link>
      <router-link to="/observations" class="nav-button" active-class="active">
        <img class="nav-icon" src="/observasi.png" alt="Observasi" width="20" height="20"> Observasi
      </router-link>
      <router-link to="/recommendations" class="nav-button" active-class="active">
        <img class="nav-icon" src="/rekomendasi.png" alt="Rekomendasi" width="20" height="20"> Interpretasi &amp; Rekomendasi
      </router-link>
      <router-link to="/journals" class="nav-button" active-class="active">
        <img class="nav-icon" src="/journal.png" alt="Jurnal" width="20" height="20"> Jurnal Harian
      </router-link>
      <router-link to="/progress" class="nav-button" active-class="active">
        <img class="nav-icon" src="/progress.png" alt="Progres" width="20" height="20"> Progres Pemulihan
      </router-link>
      
      <!-- TAMBAHAN MENU KONSULTASI -->
      <router-link to="/consultation" class="nav-button" active-class="active">
        <img class="nav-icon" src="/priority.png" alt="Prioritas Konsultasi" width="20" height="20"> Prioritas Konsultasi
      </router-link>
      
      <!-- TAMBAHAN MENU LAPORAN PDF -->
      <router-link to="/report" class="nav-button" active-class="active">
        <img class="nav-icon" src="/pdf.png" alt="Laporan PDF" width="20" height="20"> Laporan PDF
      </router-link>
      
      <!-- MENU VIP -->
      <router-link to="/premium" class="nav-button nav-vip" active-class="active">
        <img class="nav-icon" src="/vip.png" alt="Upgrade VIP" width="20" height="20"> Upgrade VIP
      </router-link>
    </template>

    <!-- MENU AKUN -->
    <div class="nav-label">AKUN</div>
    <button @click="$emit('logout')" class="nav-button logout-btn" type="button">
      <svg class="nav-icon-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
      </svg>
      Keluar
    </button>
  </aside>
</template>

<script setup>
import { ref, onMounted } from 'vue'

defineEmits(['logout'])

const isAdmin = ref(false)

onMounted(() => {
  isAdmin.value = localStorage.getItem('role') === 'admin'
})
</script>

<style scoped>
.sidebar {
  width: 260px;
  min-width: 260px;
  background: var(--color-bg, #f8fafc);
  color: #334155;
  padding: 22px 16px;
  box-sizing: border-box;
  border-right: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
}

@media (min-width: 1025px) {
  .sidebar {
    position: sticky;
    top: 0;
    height: 100vh;
    align-self: flex-start;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 transparent;
  }
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 4px 8px 20px;
  margin-bottom: 12px;
  border-bottom: 1px solid #e2e8f0;
}

.brand-icon {
  width: 40px;
  height: 40px;
  padding: 5px;
  border-radius: 10px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  flex-shrink: 0;
  box-sizing: border-box;
}

.brand-text {
  color: var(--color-primary, #172554);
  font-size: 16px;
  font-weight: 700;
  line-height: 1.25;
}

.brand-text span {
  color: var(--color-secondary, #2563eb);
}

.nav-label {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1px;
  color: #64748b;
  padding: 14px 12px 6px;
}

.nav-button {
  display: flex;
  align-items: center;
  gap: 11px;
  width: 100%;
  padding: 11px 13px;
  margin-bottom: 4px;
  border-radius: 10px;
  border: none;
  background: transparent;
  color: #334155;
  font-size: 13.5px;
  font-weight: 500;
  text-decoration: none;
  text-align: left;
  cursor: pointer;
  box-sizing: border-box;
  transition: background 0.2s ease, color 0.2s ease;
}

.nav-icon {
  opacity: 0.85;
  flex-shrink: 0;
}

.nav-icon-svg {
  color: #475569;
  flex-shrink: 0;
}

.nav-button:hover {
  background: #eff6ff !important;
  color: var(--color-primary, #172554) !important;
}

.nav-button:hover .nav-icon,
.nav-button.active .nav-icon {
  opacity: 1;
}

.nav-button.active {
  background: #dbeafe !important;
  color: var(--color-secondary, #2563eb) !important;
  font-weight: 600;
  border-left: 3px solid var(--color-secondary, #2563eb);
}

.nav-vip {
  color: #d97706 !important;
  font-weight: 700;
  margin-top: 8px;
}

.logout-btn:hover {
  background: #ffe4e6 !important;
  color: var(--color-danger, #e11d48) !important;
}

.logout-btn:hover .nav-icon-svg {
  color: var(--color-danger, #e11d48);
}
</style>