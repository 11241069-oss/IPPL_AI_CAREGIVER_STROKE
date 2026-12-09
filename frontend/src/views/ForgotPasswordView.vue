<template>
  <div class="modal-overlay">
    <div class="modal-card">
      <button class="modal-close" @click="$emit('close')">✖</button>
      <h2 style="margin-bottom:20px;">Reset Password</h2>
      
      <!-- Step 1: Cari Akun -->
      <div v-if="step === 1">
        <p style="font-size:13px; margin-bottom:15px;">Masukkan nama akunmu untuk mereset password.</p>
        <label>Nama Caregiver</label>
        <input
          type="text"
          v-model="name"
          placeholder="Nama akunmu"
          @keyup.enter="checkAccount"
        >
        <div class="error-message" :class="{ show: error1 }">{{ errorMsg }}</div>
        <button
          class="btn btn-primary btn-full"
          :disabled="isLoading"
          @click="checkAccount"
        >
          {{ isLoading ? 'Mencari akun...' : 'Lanjut' }}
        </button>
      </div>

      <!-- Step 2: Pertanyaan & Password Baru -->
      <div v-if="step === 2">
        <p style="font-weight:bold; color:var(--text); margin-bottom:15px; font-size:14px;">
          Pertanyaan: {{ question }}
        </p>
        
        <label>Jawaban Keamanan</label>
        <input type="text" v-model="answer" placeholder="Jawaban rahasia">
        
        <label>Password Baru</label>
        <div class="input-wrapper">
          <input
            :type="showPass ? 'text' : 'password'"
            v-model="newPassword"
            placeholder="Password baru (min. 8 karakter)"
            @keyup.enter="resetPassword"
          >
          <button
            type="button"
            class="toggle-pass"
            @click="showPass = !showPass"
            :title="showPass ? 'Sembunyikan password' : 'Lihat password'"
          >
            <svg v-if="!showPass" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg v-else width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
              <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
          </button>
        </div>
        
        <div class="error-message" :class="{ show: error2 }">{{ errorMsg2 }}</div>
        <button
          class="btn btn-primary btn-full"
          :disabled="isLoading"
          @click="resetPassword"
        >
          {{ isLoading ? 'Menyimpan...' : 'Simpan Password Baru' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const emit = defineEmits(['close'])
const step = ref(1)
const name = ref('')
const question = ref('')
const answer = ref('')
const newPassword = ref('')
const showPass = ref(false)
const isLoading = ref(false)

const error1 = ref(false)
const error2 = ref(false)
const errorMsg = ref('')
const errorMsg2 = ref('')

const checkAccount = async () => {
  error1.value = false
  errorMsg.value = ''

  if (!name.value.trim()) {
    error1.value = true
    errorMsg.value = 'Nama caregiver wajib diisi.'
    return
  }

  isLoading.value = true
  try {
    const res = await fetch('/api/auth.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'check_question', nama: name.value.trim() })
    })

    const rawText = await res.text()
    let result
    try {
      result = JSON.parse(rawText)
    } catch {
      error1.value = true
      errorMsg.value = 'Server sedang memverifikasi koneksi. Silakan refresh halaman lalu coba lagi.'
      return
    }
    
    if (result.success) {
      question.value = result.pertanyaan
      step.value = 2
    } else {
      error1.value = true
      errorMsg.value = result.message || 'Akun tidak ditemukan.'
    }
  } catch (err) {
    console.error(err)
    error1.value = true
    errorMsg.value = 'Koneksi ke server terputus. Periksa internet Anda lalu coba lagi.'
  } finally {
    isLoading.value = false
  }
}

const resetPassword = async () => {
  error2.value = false
  errorMsg2.value = ''

  if (!answer.value.trim()) {
    error2.value = true
    errorMsg2.value = 'Jawaban keamanan wajib diisi.'
    return
  }

  if (newPassword.value.length < 8) {
    error2.value = true
    errorMsg2.value = 'Password baru minimal 8 karakter.'
    return
  }

  isLoading.value = true
  try {
    const res = await fetch('/api/auth.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'reset_password',
        nama: name.value.trim(),
        jawaban: answer.value.trim(),
        password_baru: newPassword.value
      })
    })

    const rawText = await res.text()
    let result
    try {
      result = JSON.parse(rawText)
    } catch {
      error2.value = true
      errorMsg2.value = 'Server sedang memverifikasi koneksi. Silakan refresh halaman lalu coba lagi.'
      return
    }
    
    if (result.success) {
      alert(result.message)
      emit('close')
    } else {
      error2.value = true
      errorMsg2.value = result.message || 'Jawaban keamanan tidak sesuai.'
    }
  } catch (err) {
    console.error(err)
    error2.value = true
    errorMsg2.value = 'Koneksi ke server terputus. Periksa internet Anda lalu coba lagi.'
  } finally {
    isLoading.value = false
  }
}
</script>