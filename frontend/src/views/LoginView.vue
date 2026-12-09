<template>
  <section class="login-split-page">
    <!-- PANEL KIRI: Identitas Aplikasi & Sapaan Hangat -->
    <aside class="brand-panel">
      <div class="brand-bg-glow"></div>

      <div class="brand-top">
        <div class="brand-logo-box">
          <img src="/logo.png" alt="Logo AI Caregiver Assistant" />
        </div>
        <span class="brand-pill">AI Caregiver Assistant</span>
      </div>

      <div class="brand-body">
        <p class="brand-greeting">
          <span>Selamat datang kembali</span>
          <img src="/wave.png" alt="Wave" class="greeting-wave" />
        </p>
        <h2>Pendamping Cerdas Pemulihan Pasien Stroke</h2>
        <p class="brand-desc">
          Pantau kondisi harian, catatan observasi klinis, jadwal konsultasi, serta dapatkan panduan perawatan berbasis AI dalam satu tempat.
        </p>

        <div class="brand-highlights">
          <div class="highlight-item">
            <span class="highlight-dot"></span>
            <span>Catatan Observasi & Jurnal Harian Terpadu</span>
          </div>
          <div class="highlight-item">
            <span class="highlight-dot"></span>
            <span>Asisten AI Siaga 24 Jam untuk Caregiver</span>
          </div>
        </div>
      </div>

      <div class="brand-footer">
        <span>Terhubung ke Sistem Pemantauan Lokal</span>
      </div>
    </aside>

    <!-- PANEL KANAN: Form Login -->
    <main class="form-panel">
      <div class="form-container" :class="{ 'shake-form': isShaking }">
        <div class="form-header">
          <h1>Masuk ke Akun</h1>
          <p>Silakan masukkan nama caregiver dan kata sandi Anda untuk melanjutkan.</p>
        </div>

        <form @submit.prevent="handleLogin" novalidate>
          <!-- Input Nama Caregiver -->
          <div class="field-group">
            <label for="loginName">Nama Caregiver</label>
            <div class="input-box" :class="{ 'has-error': error.name }">
              <span class="input-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </span>
              <input
                ref="nameInputRef"
                type="text"
                id="loginName"
                v-model="name"
                placeholder="Masukkan nama akun Anda"
                autocomplete="username"
                @input="clearNameError"
              />
            </div>
            <p v-if="error.name" class="field-error">
              Nama caregiver minimal 3 karakter.
            </p>
          </div>

          <!-- Input Kata Sandi -->
          <div class="field-group">
            <div class="label-row">
              <label for="loginPassword">Kata Sandi</label>
              <button
                type="button"
                class="forgot-link"
                @click="$emit('show-forgot')"
              >
                Lupa password?
              </button>
            </div>

            <div class="input-box" :class="{ 'has-error': error.password }">
              <span class="input-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
              </span>
              <input
                ref="passwordInputRef"
                :type="showPass ? 'text' : 'password'"
                id="loginPassword"
                v-model="password"
                placeholder="Masukkan kata sandi"
                autocomplete="current-password"
                @input="clearPasswordError"
              />
              <button
                type="button"
                class="toggle-pass-btn"
                @click="showPass = !showPass"
                :title="showPass ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                :aria-label="showPass ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
              >
                <svg v-if="!showPass" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <svg v-else width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                  <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
              </button>
            </div>

            <p v-if="error.password" class="field-error">
              {{ error.passwordMsg }}
            </p>
          </div>

          <!-- Tombol Masuk dengan State Loading & Centang Sukses -->
          <button
            type="submit"
            class="submit-btn"
            :class="{
              'is-loading': loginState === 'loading',
              'is-success': loginState === 'success'
            }"
            :disabled="loginState !== 'idle'"
          >
            <template v-if="loginState === 'idle'">
              <span>Masuk</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </template>

            <template v-else-if="loginState === 'loading'">
              <span class="spinner"></span>
              <span>Memeriksa akun...</span>
            </template>

            <template v-else>
              <svg class="check-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
              <span>Berhasil Masuk!</span>
            </template>
          </button>
        </form>

        <div class="auth-footer">
          Belum punya akun caregiver?
          <router-link to="/register">Daftar di sini</router-link>
        </div>
      </div>
    </main>
  </section>
</template>

<script setup>
import { ref, reactive, nextTick } from 'vue'
import { useRouter } from 'vue-router'

defineEmits(['show-forgot'])

const router = useRouter()
const name = ref('')
const password = ref('')
const showPass = ref(false)
const loginState = ref('idle') // 'idle' | 'loading' | 'success'
const isShaking = ref(false)

const nameInputRef = ref(null)
const passwordInputRef = ref(null)

const error = reactive({
  name: false,
  password: false,
  passwordMsg: ''
})

const triggerShake = async (targetRef) => {
  isShaking.value = false
  await nextTick()
  isShaking.value = true
  if (targetRef?.value) {
    targetRef.value.focus()
  }
  setTimeout(() => {
    isShaking.value = false
  }, 450)
}

const clearNameError = () => {
  if (error.name && name.value.trim().length >= 3) {
    error.name = false
  }
}

const clearPasswordError = () => {
  if (error.password) {
    error.password = false
    error.passwordMsg = ''
  }
}

const handleLogin = async () => {
  error.name = false
  error.password = false
  error.passwordMsg = ''

  const trimmedName = name.value.trim()
  if (trimmedName.length < 3) {
    error.name = true
    triggerShake(nameInputRef)
    return
  }

  if (!password.value) {
    error.password = true
    error.passwordMsg = 'Kata sandi wajib diisi.'
    triggerShake(passwordInputRef)
    return
  }

  loginState.value = 'loading'

  try {
    const res = await fetch('/api/auth.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'login',
        nama: trimmedName,
        password: password.value
      })
    })

    const rawText = await res.text()
    let result
    try {
      result = JSON.parse(rawText)
    } catch {
      loginState.value = 'idle'
      error.password = true
      error.passwordMsg = 'Server sedang memverifikasi koneksi. Silakan muat ulang halaman lalu coba masuk lagi.'
      triggerShake(passwordInputRef)
      return
    }

    if (result.success) {
      loginState.value = 'success'

      localStorage.setItem('isLoggedIn', 'true')
      localStorage.setItem('caregiverName', result.nama)
      localStorage.setItem('role', result.role)

      setTimeout(() => {
        if (result.role === 'admin') {
          router.push('/admin')
        } else {
          router.push('/dashboard')
        }
      }, 650)
    } else {
      loginState.value = 'idle'
      error.password = true
      error.passwordMsg = result.message
        ? `${result.message} Silakan coba lagi atau gunakan Lupa password.`
        : 'Kata sandi belum cocok, silakan coba lagi.'
      triggerShake(passwordInputRef)
    }
  } catch (err) {
    loginState.value = 'idle'
    error.password = true
    error.passwordMsg = 'Gagal terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.'
    triggerShake(passwordInputRef)
  }
}
</script>

<style scoped>
.login-split-page {
  min-height: 100vh;
  display: flex;
  background: var(--color-bg, #f8fafc);
}

/* PANEL KIRI */
.brand-panel {
  position: relative;
  width: 44%;
  max-width: 540px;
  background: linear-gradient(155deg, var(--color-primary, #172554) 0%, #1e3a8a 58%, var(--color-secondary, #2563eb) 100%);
  color: #ffffff;
  padding: 44px 48px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  overflow: hidden;
  box-sizing: border-box;
}

.brand-bg-glow {
  position: absolute;
  width: 340px;
  height: 340px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.25) 0%, rgba(56, 189, 248, 0) 70%);
  bottom: -90px;
  right: -90px;
  pointer-events: none;
}

.brand-top {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  gap: 14px;
}

.brand-logo-box {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.96);
  padding: 7px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.22);
  flex-shrink: 0;
}

.brand-logo-box img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.brand-pill {
  font-size: 14px;
  font-weight: 700;
  letter-spacing: 0.2px;
  color: #e0f2fe;
}

.brand-body {
  position: relative;
  z-index: 1;
  margin: auto 0;
  padding: 28px 0;
}

.brand-greeting {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 14px;
  padding: 6px 14px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(255, 255, 255, 0.18);
  font-size: 13.5px;
  font-weight: 600;
  color: #e0f2fe;
}

.greeting-wave {
  width: 18px;
  height: 18px;
  object-fit: contain;
  display: block;
}

.brand-body h2 {
  margin: 0 0 16px;
  font-size: 30px;
  line-height: 1.28;
  font-weight: 800;
  color: #ffffff;
}

.brand-desc {
  margin: 0 0 28px;
  font-size: 15px;
  line-height: 1.65;
  color: #cbd5e1;
}

.brand-highlights {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.highlight-item {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13.5px;
  color: #e2e8f0;
}

.highlight-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--color-accent, #38bdf8);
  box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.2);
  flex-shrink: 0;
}

.brand-footer {
  position: relative;
  z-index: 1;
  font-size: 12.5px;
  color: #93c5fd;
}

/* PANEL KANAN */
.form-panel {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 36px 24px;
  box-sizing: border-box;
}

.form-container {
  width: 100%;
  max-width: 420px;
  background: #ffffff;
  border: 1px solid var(--border, #e2e8f0);
  border-radius: 20px;
  padding: 36px 34px;
  box-shadow: 0 14px 36px rgba(23, 37, 84, 0.06);
  box-sizing: border-box;
}

.form-header {
  margin-bottom: 26px;
}

.form-header h1 {
  margin: 0 0 8px;
  font-size: 24px;
  font-weight: 800;
  color: var(--color-primary, #172554);
}

.form-header p {
  margin: 0;
  font-size: 14px;
  line-height: 1.55;
  color: var(--muted, #64748b);
}

.field-group {
  margin-bottom: 18px;
}

.field-group label {
  display: block;
  font-size: 13.5px;
  font-weight: 700;
  color: var(--color-primary, #172554);
  margin-bottom: 7px;
}

.label-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 7px;
}

.label-row label {
  margin-bottom: 0;
}

.forgot-link {
  background: none;
  border: none;
  padding: 0;
  font-size: 13px;
  font-weight: 600;
  color: var(--color-secondary, #2563eb);
  cursor: pointer;
}

.forgot-link:hover {
  color: var(--color-primary, #172554);
  text-decoration: underline;
}

.input-box {
  position: relative;
  display: flex;
  align-items: center;
  border: 1.5px solid #cbd5e1;
  border-radius: 12px;
  background: #ffffff;
  overflow: hidden;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.input-box:focus-within {
  border-color: var(--color-secondary, #2563eb);
  box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
}

.input-box.has-error {
  border-color: var(--color-danger, #e11d48);
  background: #fff1f2;
}

.input-box.has-error:focus-within {
  box-shadow: 0 0 0 3.5px rgba(225, 29, 72, 0.14);
}

.input-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: #64748b;
  display: flex;
  align-items: center;
  pointer-events: none;
  z-index: 2;
}

.input-box input {
  width: 100% !important;
  height: 46px !important;
  margin: 0 !important;
  border: none !important;
  border-radius: 0 !important;
  background: transparent !important;
  padding: 0 14px 0 42px !important;
  font-size: 14px;
  color: var(--text, #0f172a);
  outline: none !important;
  box-shadow: none !important;
  box-sizing: border-box;
}

.input-box input#loginPassword {
  padding-right: 44px !important;
}

.input-box input:-webkit-autofill,
.input-box input:-webkit-autofill:hover,
.input-box input:-webkit-autofill:focus {
  -webkit-box-shadow: 0 0 0 1000px #eff6ff inset !important;
  -webkit-text-fill-color: #0f172a !important;
  transition: background-color 5000s ease-in-out 0s;
}

.input-box input::placeholder {
  color: #94a3b8;
}

.toggle-pass-btn {
  position: absolute;
  right: 6px;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  color: #64748b;
  padding: 6px 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 2;
  transition: color 0.15s ease;
}

.toggle-pass-btn:hover {
  color: var(--color-secondary, #2563eb);
}

.field-error {
  margin: 7px 0 0;
  font-size: 12.5px;
  font-weight: 600;
  color: var(--color-danger, #e11d48);
  line-height: 1.4;
}

/* TOMBOL MASUK */
.submit-btn {
  width: 100%;
  margin-top: 6px;
  padding: 13px 18px;
  border: none;
  border-radius: 12px;
  background: var(--color-secondary, #2563eb);
  color: #ffffff;
  font-size: 15px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
  box-shadow: 0 8px 20px rgba(37, 99, 235, 0.24);
}

.submit-btn:hover:not(:disabled) {
  background: var(--color-primary, #172554);
  transform: translateY(-1px);
}

.submit-btn:disabled {
  cursor: default;
}

.submit-btn.is-loading {
  background: #1d4ed8;
  opacity: 0.92;
}

.submit-btn.is-success {
  background: var(--color-success, #059669);
  box-shadow: 0 8px 20px rgba(5, 150, 105, 0.28);
}

.spinner {
  width: 17px;
  height: 17px;
  border: 2.5px solid rgba(255, 255, 255, 0.35);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.75s linear infinite;
}

.auth-footer {
  margin-top: 22px;
  padding-top: 18px;
  border-top: 1px solid #f1f5f9;
  text-align: center;
  font-size: 13.5px;
  color: var(--muted, #64748b);
}

.auth-footer a {
  color: var(--color-secondary, #2563eb);
  font-weight: 700;
  text-decoration: none;
  margin-left: 4px;
}

.auth-footer a:hover {
  text-decoration: underline;
}

/* ANIMASI GETAR SAAT SALAH INPUT */
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  20% { transform: translateX(-7px); }
  40% { transform: translateX(7px); }
  60% { transform: translateX(-5px); }
  80% { transform: translateX(5px); }
}

.shake-form {
  animation: shake 0.4s ease-in-out;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* RESPONSIF HP / TABLET KECIL */
@media (max-width: 900px) {
  .login-split-page {
    flex-direction: column;
  }

  .brand-panel {
    width: 100%;
    max-width: none;
    padding: 20px 22px;
    border-bottom-left-radius: 22px;
    border-bottom-right-radius: 22px;
  }

  .brand-body {
    padding: 14px 0 4px;
  }

  .brand-greeting {
    margin-bottom: 8px;
    font-size: 12px;
    padding: 4px 11px;
  }

  .greeting-wave {
    width: 15px;
    height: 15px;
  }

  .brand-body h2 {
    font-size: 20px;
    margin-bottom: 6px;
  }

  .brand-desc,
  .brand-highlights,
  .brand-footer {
    display: none;
  }

  .form-panel {
    padding: 24px 16px 36px;
    align-items: flex-start;
  }

  .form-container {
    padding: 26px 20px;
    border-radius: 16px;
  }
}
</style>