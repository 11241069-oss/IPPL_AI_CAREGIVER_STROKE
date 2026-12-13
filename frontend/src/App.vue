<template>
  <div>
    <Transition name="app-switch" mode="out-in">
      <!-- Halaman Login/Register -->
      <router-view
        v-if="!isLoggedIn"
        key="auth-view"
        @show-forgot="openForgotModal"
      ></router-view>

      <!-- Layout Utama -->
      <div
        v-else
        key="main-app-view"
        class="app-layout"
        :class="{ 'sidebar-hidden': !isSidebarVisible }"
      >
        <!-- Backdrop gelap otomatis untuk HP & Tablet -->
        <div
          v-if="isSidebarVisible"
          class="sidebar-backdrop"
          @click="isSidebarVisible = false"
        ></div>

        <Sidebar @logout="handleLogout" @click="handleSidebarClick" />

        <main class="main-area">
          <Navbar
            :caregiverName="caregiverName"
            @toggleSidebar="toggleSidebar"
          />

          <div class="content">
            <router-view v-slot="{ Component, route: currentRoute }">
              <Transition name="page-fade" mode="out-in">
                <KeepAlive :exclude="['ReportView', 'ConsultationView', 'PremiumView']" :max="6">
                  <component :is="Component" :key="currentRoute.path" />
                </KeepAlive>
              </Transition>
            </router-view>
          </div>

          <AppFooter />
        </main>
      </div>
    </Transition>

    <!-- MODAL RESET PASSWORD (LUPA PASSWORD) -->
    <div v-if="showForgotModal" class="modal-backdrop" @click.self="closeForgotModal">
      <div class="modal-card">
        <div class="modal-header">
          <div>
            <h3>Reset Kata Sandi</h3>
            <p>Pulihkan akses akun caregiver Anda</p>
          </div>
          <button type="button" class="modal-close" @click="closeForgotModal">✕</button>
        </div>

        <!-- Langkah 1: Cari Nama Akun -->
        <form v-if="forgotStep === 1" @submit.prevent="cekPertanyaanKeamanan">
          <div class="modal-group">
            <label for="forgotNama">Nama Caregiver</label>
            <input
              id="forgotNama"
              type="text"
              v-model="forgotForm.nama"
              placeholder="Masukkan nama akun yang terdaftar"
              required
            />
          </div>

          <div v-if="forgotError" class="modal-alert error">{{ forgotError }}</div>

          <div class="modal-actions">
            <button type="button" class="btn-modal-secondary" @click="closeForgotModal">Batal</button>
            <button type="submit" class="btn-modal-primary" :disabled="forgotLoading">
              {{ forgotLoading ? 'Mencari...' : 'Lanjut' }}
            </button>
          </div>
        </form>

        <!-- Langkah 2: Jawab Pertanyaan Keamanan & Buat Password Baru -->
        <form v-else @submit.prevent="prosesResetPassword">
          <div class="security-question-box">
            <span>Pertanyaan Keamanan:</span>
            <strong>{{ forgotForm.pertanyaan }}</strong>
          </div>

          <div class="modal-group">
            <label for="forgotJawaban">Jawaban Keamanan</label>
            <input
              id="forgotJawaban"
              type="text"
              v-model="forgotForm.jawaban"
              placeholder="Masukkan jawaban keamanan Anda"
              required
            />
          </div>

          <div class="modal-group">
            <label for="forgotNewPass">Kata Sandi Baru</label>
            <div class="password-input-wrap">
              <input
                id="forgotNewPass"
                :type="showForgotPass ? 'text' : 'password'"
                v-model="forgotForm.password_baru"
                placeholder="Masukkan kata sandi baru (min. 6 karakter)"
                required
              />
              <button
                type="button"
                class="toggle-eye-btn"
                @click="showForgotPass = !showForgotPass"
                :title="showForgotPass ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                :aria-label="showForgotPass ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
              >
                <img
                  :src="showForgotPass ? '/hide.png' : '/view.png'"
                  :alt="showForgotPass ? 'Sembunyikan' : 'Lihat'"
                />
              </button>
            </div>
          </div>

          <div v-if="forgotError" class="modal-alert error">{{ forgotError }}</div>
          <div v-if="forgotSuccess" class="modal-alert success">{{ forgotSuccess }}</div>

          <div class="modal-actions">
            <button type="button" class="btn-modal-secondary" @click="forgotStep = 1">Kembali</button>
            <button type="submit" class="btn-modal-primary" :disabled="forgotLoading">
              {{ forgotLoading ? 'Menyimpan...' : 'Ubah Kata Sandi' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, onUnmounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import Sidebar from '@/components/Sidebar.vue'
import Navbar from '@/components/Navbar.vue'
import AppFooter from '@/components/AppFooter.vue'

const router = useRouter()
const route = useRoute()

const isLoggedIn = ref(false)
const caregiverName = ref('Caregiver')

// Otomatis terbuka di Desktop (> 1024px) dan tertutup di HP/Tablet (<= 1024px)
const isSidebarVisible = ref(window.innerWidth > 1024)
let wasDesktop = window.innerWidth > 1024

const handleResize = () => {
  const isDesktop = window.innerWidth > 1024
  if (isDesktop !== wasDesktop) {
    isSidebarVisible.value = isDesktop
    wasDesktop = isDesktop
  }
}

// Tutup sidebar otomatis saat menu diklik di layar HP/Tablet
const handleSidebarClick = (e) => {
  if (window.innerWidth <= 1024 && e.target.closest('a, .logout-btn')) {
    isSidebarVisible.value = false
  }
}

// State Modal Lupa Password
const showForgotModal = ref(false)
const showForgotPass = ref(false)
const forgotStep = ref(1)
const forgotLoading = ref(false)
const forgotError = ref('')
const forgotSuccess = ref('')
const forgotForm = reactive({
  nama: '',
  pertanyaan: '',
  jawaban: '',
  password_baru: ''
})

// Mengecek status login
const checkLogin = () => {
  const loginStatus = localStorage.getItem('isLoggedIn')
  const name = localStorage.getItem('caregiverName')

  if (loginStatus === 'true' && name) {
    isLoggedIn.value = true
    caregiverName.value = name
  } else {
    isLoggedIn.value = false

    if (route.path !== '/' && route.path !== '/register') {
      router.push('/')
    }
  }
}

onMounted(() => {
  checkLogin()
  window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
})

watch(() => route.path, () => {
  checkLogin()
  if (window.innerWidth <= 1024) {
    isSidebarVisible.value = false
  }
})

// Logout
const handleLogout = () => {
  const currentName = localStorage.getItem('caregiverName')
  if (currentName) {
    localStorage.removeItem(`isVip_${currentName}`)
  }
  localStorage.removeItem('isLoggedIn')
  localStorage.removeItem('caregiverName')
  localStorage.removeItem('role')

  isLoggedIn.value = false
  caregiverName.value = 'Caregiver'
  router.push('/')
}

// Toggle Sidebar
const toggleSidebar = () => {
  isSidebarVisible.value = !isSidebarVisible.value
}

// Fungsi Modal Reset Password
const openForgotModal = () => {
  forgotStep.value = 1
  showForgotPass.value = false
  forgotError.value = ''
  forgotSuccess.value = ''
  forgotForm.nama = ''
  forgotForm.pertanyaan = ''
  forgotForm.jawaban = ''
  forgotForm.password_baru = ''
  showForgotModal.value = true
}

const closeForgotModal = () => {
  showForgotModal.value = false
}

const cekPertanyaanKeamanan = async () => {
  forgotError.value = ''
  if (!forgotForm.nama.trim()) {
    forgotError.value = 'Masukkan nama caregiver terlebih dahulu.'
    return
  }

  forgotLoading.value = true
  try {
    const res = await fetch('/api/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'check_question',
        nama: forgotForm.nama.trim()
      })
    })
    const data = await res.json()
    if (data.success) {
      forgotForm.pertanyaan = data.pertanyaan || 'Pertanyaan keamanan belum diatur.'
      forgotStep.value = 2
    } else {
      forgotError.value = data.message || 'Akun tidak ditemukan.'
    }
  } catch (err) {
    forgotError.value = 'Gagal terhubung ke server.'
  } finally {
    forgotLoading.value = false
  }
}

const prosesResetPassword = async () => {
  forgotError.value = ''
  forgotSuccess.value = ''

  if (forgotForm.password_baru.length < 6) {
    forgotError.value = 'Kata sandi baru minimal 6 karakter.'
    return
  }

  forgotLoading.value = true
  try {
    const res = await fetch('/api/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'reset_password',
        nama: forgotForm.nama.trim(),
        jawaban: forgotForm.jawaban,
        password_baru: forgotForm.password_baru
      })
    })
    const data = await res.json()
    if (data.success) {
      forgotSuccess.value = 'Kata sandi berhasil diperbarui! Silakan masuk kembali.'
      setTimeout(() => {
        closeForgotModal()
      }, 1500)
    } else {
      forgotError.value = data.message || 'Jawaban keamanan salah!'
    }
  } catch (err) {
    forgotError.value = 'Gagal terhubung ke server.'
  } finally {
    forgotLoading.value = false
  }
}
</script>

<style>
:root {
  /* Palet Warna Utama */
  --color-primary: #172554;    /* blue-950 */
  --color-secondary: #2563eb;  /* blue-600 */
  --color-accent: #38bdf8;     /* sky-400 */
  --color-accent-alt: #0ea5e9; /* sky-500 */
  --color-bg: #f8fafc;         /* slate-50 */
  --color-surface: #ffffff;    /* white */
  --color-success: #059669;    /* emerald-600 */
  --color-danger: #e11d48;     /* rose-600 */

  /* Penyelaras Variabel Lama agar Otomatis Jadi Biru */
  --purple: var(--color-secondary);
  --purple-light: #dbeafe;
  --purple-dark: var(--color-secondary);
  --red: var(--color-danger);
  --text: #0f172a;
  --muted: #64748b;
  --border: #e2e8f0;
  --shadow: 0 4px 16px rgba(23, 37, 84, 0.06);
}

html,
body {
  margin: 0;
  max-width: 100%;
  overflow-x: hidden;
  font-family: Arial, Helvetica, sans-serif;
  background: var(--color-bg);
  color: var(--text);
}

/* Transisi Halus antara Login/Register dan Dashboard */
.app-switch-enter-active,
.app-switch-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.app-switch-enter-from {
  opacity: 0;
  transform: translateY(6px);
}

.app-switch-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

/* Transisi Halus Perpindahan Antar-Fitur */
.page-fade-enter-active,
.page-fade-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
  will-change: opacity, transform;
}

.page-fade-enter-from {
  opacity: 0;
  transform: translateY(4px);
}

.page-fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

.app-layout {
  min-height: 100vh;
  display: flex;
  width: 100%;
  max-width: 100%;
  overflow-x: hidden;
}

.main-area {
  flex: 1;
  min-width: 0;
  max-width: 100%;
  overflow-x: hidden;
  display: flex;
  flex-direction: column;
}

.content {
  padding: 28px;
  max-width: 1500px;
  margin: 0 auto;
  width: 100%;
  flex: 1;
  box-sizing: border-box;
  overflow-x: hidden;
}

/* Override Warna Ungu & Kuning Notice ke Palet Biru */
.nav-button:hover {
  background: #eff6ff !important;
  color: var(--color-primary) !important;
}

.nav-button.active {
  background: #dbeafe !important;
  color: var(--color-secondary) !important;
}

.btn-small:not(.danger):not(.btn-danger):not(.delete) {
  background: #dbeafe !important;
  color: var(--color-secondary) !important;
  border-color: #bfdbfe !important;
}

.btn-small:not(.danger):not(.btn-danger):not(.delete):hover {
  background: #bfdbfe !important;
  color: var(--color-primary) !important;
}

.badge,
.pill,
.status-badge,
.tag {
  background: #dbeafe !important;
  color: var(--color-secondary) !important;
}

.notice:not(.success):not(.danger) {
  background: #eff6ff !important;
  color: var(--color-primary) !important;
  border-color: #bfdbfe !important;
}

/* Modal Reset Password */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  z-index: 999;
}

.modal-card {
  width: 100%;
  max-width: 420px;
  background: #ffffff;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 20px 40px rgba(23, 37, 84, 0.2);
  border: 1px solid #e2e8f0;
  box-sizing: border-box;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 18px;
}

.modal-header h3 {
  margin: 0;
  font-size: 18px;
  color: var(--color-primary, #172554);
}

.modal-header p {
  margin: 4px 0 0;
  font-size: 13px;
  color: #64748b;
}

.modal-close {
  border: none;
  background: #f1f5f9;
  color: #475569;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
}

.modal-close:hover {
  background: #e2e8f0;
  color: #0f172a;
}

.security-question-box {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 10px;
  padding: 12px 14px;
  margin-bottom: 14px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.security-question-box span {
  font-size: 11.5px;
  color: #475569;
}

.security-question-box strong {
  font-size: 13.5px;
  color: var(--color-primary, #172554);
}

.modal-group {
  margin-bottom: 14px;
}

.modal-group label {
  display: block;
  font-size: 13px;
  font-weight: 700;
  color: var(--color-primary, #172554);
  margin-bottom: 6px;
}

.modal-group input {
  width: 100%;
  padding: 10px 12px;
  border-radius: 9px;
  border: 1px solid #cbd5e1;
  font-size: 13.5px;
  box-sizing: border-box;
}

.modal-group input:focus {
  outline: none;
  border-color: var(--color-secondary, #2563eb);
}

.password-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.password-input-wrap input {
  padding-right: 42px;
}

.toggle-eye-btn {
  position: absolute;
  right: 8px;
  background: transparent;
  border: none;
  padding: 4px;
  width: 30px;
  height: 30px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background 0.15s ease;
}

.toggle-eye-btn:hover {
  background: #eff6ff;
}

.toggle-eye-btn img {
  width: 19px;
  height: 19px;
  object-fit: contain;
  display: block;
}

.modal-alert {
  padding: 10px 12px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 14px;
}

.modal-alert.error {
  background: #ffe4e6;
  color: var(--color-danger, #e11d48);
}

.modal-alert.success {
  background: #d1fae5;
  color: var(--color-success, #059669);
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 6px;
}

.btn-modal-primary {
  background: var(--color-secondary, #2563eb);
  color: #ffffff;
  border: none;
  padding: 10px 18px;
  border-radius: 9px;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
}

.btn-modal-primary:hover {
  background: var(--color-primary, #172554);
}

.btn-modal-secondary {
  background: #f1f5f9;
  color: #475569;
  border: 1px solid #e2e8f0;
  padding: 10px 16px;
  border-radius: 9px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
}

/* Backdrop disembunyikan di Desktop */
.sidebar-backdrop {
  display: none;
}

/* Transisi Sidebar Desktop */
.sidebar {
  transition: width 0.25s ease, min-width 0.25s ease, flex-basis 0.25s ease, padding 0.25s ease, transform 0.25s ease;
}

/* Sidebar Sticky & Toggle di Desktop */
@media (min-width: 1025px) {
  .sidebar {
    position: sticky;
    top: 0;
    height: 100vh;
    align-self: flex-start;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(56, 189, 248, 0.3) transparent;
  }

  .app-layout.sidebar-hidden > .sidebar {
    width: 0 !important;
    min-width: 0 !important;
    flex: 0 0 0 !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
    margin: 0 !important;
    border: 0 !important;
    overflow: hidden !important;
  }
}

/* Sidebar Mobile & Tablet */
@media (max-width: 1024px) {
  .sidebar-backdrop {
    display: block;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 90;
  }

  .sidebar {
    position: fixed;
    z-index: 100;
    top: 0;
    bottom: 0;
    left: 0;
    overflow-y: auto;
    transform: translateX(0);
    transition: transform 0.25s ease;
    box-shadow: var(--shadow);
  }

  .app-layout.sidebar-hidden > .sidebar {
    transform: translateX(-105%);
  }

  .mobile-menu {
    display: inline-block !important;
  }
}

/* Responsif Global Layar HP & Tablet (<= 768px) */
@media (max-width: 768px) {
  .content {
    padding: 14px 12px;
    width: 100%;
    max-width: 100vw;
    overflow-x: hidden;
  }

  .panel {
    padding: 16px 14px;
    max-width: 100%;
    box-sizing: border-box;
    overflow-x: hidden;
  }

  /* Mencegah flex/grid item & bubble chat meluber keluar layar HP */
  .content > div,
  .content section,
  .content article,
  .panel > div,
  .message,
  .bubble {
    min-width: 0 !important;
    max-width: 100% !important;
    box-sizing: border-box;
  }

  /* Semua tabel (termasuk tabel jawaban AI) otomatis bisa digeser ke samping */
  .content table {
    display: block;
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-collapse: collapse;
    font-size: 12.5px;
    margin: 10px 0;
  }

  .content th,
  .content td {
    padding: 8px 10px;
    min-width: 115px;
    word-break: break-word;
  }

  .content pre,
  .content code {
    white-space: pre-wrap;
    word-break: break-word;
    max-width: 100%;
  }

  /* Rapikan input & tombol di layar kecil agar tidak terpotong */
  .content input,
  .content select,
  .content textarea {
    min-width: 0 !important;
    max-width: 100%;
    font-size: 14px;
    box-sizing: border-box;
  }

  .content form button {
    white-space: nowrap;
    flex-shrink: 0;
  }
}
</style>