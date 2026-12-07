<template>
  <header class="topbar">
    <div class="header-left">
      <button
        class="sidebar-toggle"
        @click="$emit('toggleSidebar')"
        type="button"
        aria-label="Tampilkan atau sembunyikan sidebar"
        title="Tampilkan/Sembunyikan Sidebar"
      >
        ☰
      </button>

      <div>
        <strong>AI Caregiver <span>Assistant</span></strong>
        <p>AI Caregiver Assistant for Stroke Patients</p>
      </div>
    </div>

    <!-- Bagian Kanan: Avatar + Nama (Klik menuju Halaman Profil) -->
    <router-link to="/profile" class="user-pill" title="Lihat & Edit Profil">
      <svg width="28" height="28" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="50" cy="50" r="50" fill="#172554"/>
        <path d="M20 90 C20 70, 35 65, 50 65 C65 65, 80 70, 80 90" fill="#93c5fd"/>
        <path d="M35 65 L50 80 L65 65" fill="#60a5fa"/>
        <rect x="40" y="50" width="20" height="20" fill="#fcd5b4"/>
        <ellipse cx="50" cy="40" rx="22" ry="25" fill="#fcd5b4"/>
        <circle cx="28" cy="40" r="4" fill="#fcd5b4"/>
        <circle cx="72" cy="40" r="4" fill="#fcd5b4"/>
        <path d="M28 30 C28 15, 72 15, 72 30 C75 35, 70 25, 50 25 C30 25, 25 35, 28 30 Z" fill="#5c3a21"/>
      </svg>

      <span>{{ displayName }}</span>
    </router-link>
  </header>
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  caregiverName: { type: String, default: 'Caregiver' }
})

defineEmits(['toggleSidebar'])

const displayName = ref(props.caregiverName)

watch(() => props.caregiverName, (val) => {
  displayName.value = val
})

const syncProfileName = () => {
  const saved = localStorage.getItem('caregiverName')
  if (saved) displayName.value = saved
}

onMounted(() => {
  window.addEventListener('profile-updated', syncProfileName)
})

onUnmounted(() => {
  window.removeEventListener('profile-updated', syncProfileName)
})
</script>

<style scoped>
.topbar {
  background-color: var(--color-bg, #f8fafc);
  padding: 15px 28px;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: sticky;
  top: 0;
  z-index: 110;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 14px;
}

.sidebar-toggle {
  width: 40px;
  height: 40px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #ffffff;
  color: var(--color-primary, #172554);
  font-size: 20px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.sidebar-toggle:hover {
  background: #dbeafe;
  border-color: #93c5fd;
  color: var(--color-secondary, #2563eb);
}

.topbar strong {
  color: var(--color-primary, #172554);
  font-size: 16px;
}

.topbar strong span {
  color: var(--color-secondary, #2563eb);
}

.topbar p {
  font-size: 12px;
  color: #64748b;
  margin: 2px 0 0 0;
}

.user-pill {
  background-color: #dbeafe;
  border: 1px solid #bfdbfe;
  padding: 6px 15px 6px 8px;
  border-radius: 999px;
  color: var(--color-secondary, #2563eb);
  font-weight: 600;
  font-size: 13.5px;
  display: flex;
  align-items: center;
  gap: 9px;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
}

.user-pill:hover {
  background-color: #bfdbfe;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
}

@media (max-width: 600px) {
  .topbar {
    padding: 12px 16px;
  }

  .topbar p {
    display: none;
  }

  .user-pill {
    padding: 5px 10px 5px 6px;
    font-size: 12px;
  }
}
</style>