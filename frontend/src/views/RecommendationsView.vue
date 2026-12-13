<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Interpretasi &amp; Rekomendasi AI</h1>
        <p>Tanyakan seputar penanganan pasien stroke.</p>
      </div>
    </div>

    <div class="panel chat-panel">
      <!-- Area Chat -->
      <div class="chat-messages">
        <!-- Balon Chat AI (Sambutan) -->
        <div class="chat-bubble chat-bubble-ai">
          <p style="margin: 0;">Halo, saya Caregiver AI. Ada yang bisa saya bantu terkait perawatan pasien stroke?</p>
        </div>

        <!-- Looping Riwayat Chat -->
        <div
          v-for="(msg, index) in chatHistory"
          :key="index"
          class="chat-bubble"
          :class="msg.role === 'user' ? 'chat-bubble-user' : 'chat-bubble-ai'"
        >
          <div v-if="msg.role === 'user'" class="user-text">{{ msg.content }}</div>
          <div v-else v-html="marked.parse(msg.content)" class="markdown-body"></div>
        </div>

        <!-- Loading Indicator -->
        <div v-if="isLoading" class="typing-indicator">
          Caregiver AI sedang mengetik...
        </div>
      </div>

      <!-- Area Input -->
      <div class="chat-input-area">
        <input
          type="text"
          class="chat-input"
          v-model="userInput"
          @keyup.enter="kirimPesan"
          placeholder="Ketik pertanyaan medis di sini..."
        />

        <!-- Tombol Mikrofon (Hanya untuk VIP) -->
        <button
          v-if="isVip"
          type="button"
          class="btn btn-voice"
          :class="{ listening: isListening }"
          @click="toggleVoice"
          title="Voice Chat (VIP)"
        >
          {{ isListening ? '⏹️ Stop' : '🎙️ Voice' }}
        </button>

        <button
          type="button"
          class="btn btn-primary btn-send"
          @click="kirimPesan"
          :disabled="isLoading"
        >
          {{ isLoading ? '...' : 'Kirim' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { marked } from 'marked'

const userInput = ref('')
const isLoading = ref(false)
const chatHistory = ref([])
const isVip = ref(false)
const userName = ref(localStorage.getItem('caregiverName') || '')

// State buat Voice
const isListening = ref(false)
let recognition = null

// Cek status VIP pas halaman dibuka
onMounted(async () => {
  try {
    const res = await fetch('/api/vip.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'check', nama: userName.value })
    })
    const data = await res.json()
    if (data.success) {
      isVip.value = data.is_premium === 1 || data.is_premium === '1'
    }
  } catch (error) {
    console.error(error)
  }

  // Setup Web Speech API
  if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition
    recognition = new SpeechRecognition()
    recognition.lang = 'id-ID'
    recognition.continuous = false
    recognition.interimResults = false

    recognition.onresult = (event) => {
      const transcript = event.results[0][0].transcript
      userInput.value = transcript
      isListening.value = false
      kirimPesan()
    }

    recognition.onerror = (event) => {
      console.error('Speech recognition error:', event.error)
      isListening.value = false
      alert('Gagal mendengar suara. Pastikan mikrofon aktif.')
    }

    recognition.onend = () => {
      isListening.value = false
    }
  }
})

const toggleVoice = () => {
  if (!recognition) {
    alert('Browser kamu nggak mendukung fitur Voice Chat. Pakai Chrome atau Edge ya!')
    return
  }

  if (isListening.value) {
    recognition.stop()
    isListening.value = false
  } else {
    recognition.start()
    isListening.value = true
  }
}

const kirimPesan = async () => {
  if (!userInput.value.trim()) return

  const pesanUser = userInput.value
  chatHistory.value.push({ role: 'user', content: pesanUser })
  userInput.value = ''
  isLoading.value = true

  try {
    const res = await fetch('https://ippl-ai-caregiver-stroke-frontend-b.vercel.app/api/chat', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        message: pesanUser,
        nama: userName.value
      })
    })

    const data = await res.json()

    if (res.ok && data.success) {
      chatHistory.value.push({ role: 'ai', content: data.reply || data.message || '' })
    } else {
      chatHistory.value.push({
        role: 'ai',
        content: data.message || data.error || 'Terjadi kesalahan saat memproses respons AI.'
      })
    }
  } catch (error) {
    console.error(error)
    chatHistory.value.push({ role: 'ai', content: 'Gagal terhubung ke server AI.' })
  } finally {
    isLoading.value = false
  }
}
</script>

<style scoped>
.page {
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.chat-panel {
  padding: 0;
  display: flex;
  flex-direction: column;
  height: 540px;
  width: 100%;
  max-width: 100%;
  overflow: hidden;
  box-sizing: border-box;
}

.chat-messages {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  overflow-x: hidden;
  padding: 20px;
  background: var(--color-bg, #f8fafc);
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.chat-bubble {
  padding: 12px 15px;
  border-radius: 12px;
  max-width: 80%;
  width: fit-content;
  box-sizing: border-box;
  overflow: hidden;
  word-wrap: break-word;
  overflow-wrap: break-word;
}

.chat-bubble-ai {
  align-self: flex-start;
  text-align: left;
  background: #ffffff;
  color: var(--text, #0f172a);
  border: 1px solid var(--border, #e2e8f0);
}

.chat-bubble-user {
  align-self: flex-end;
  text-align: right;
  background: var(--color-secondary, #2563eb);
  color: #ffffff;
}

.user-text {
  margin: 0;
  line-height: 1.5;
  white-space: pre-wrap;
}

.markdown-body {
  margin: 0;
  line-height: 1.6;
  max-width: 100%;
  overflow: hidden;
}

.markdown-body :deep(p:first-child) {
  margin-top: 0;
}

.markdown-body :deep(p:last-child) {
  margin-bottom: 0;
}

.markdown-body :deep(ul),
.markdown-body :deep(ol) {
  padding-left: 20px;
  margin: 8px 0;
}

/* Tabel jawaban AI otomatis bisa di-scroll ke samping tanpa memotong bubble */
.markdown-body :deep(table) {
  display: block;
  width: 100%;
  max-width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  border-collapse: collapse;
  margin: 10px 0;
  font-size: 13px;
  background: #ffffff;
}

.markdown-body :deep(th),
.markdown-body :deep(td) {
  border: 1px solid #cbd5e1;
  padding: 8px 10px;
  text-align: left;
  vertical-align: top;
  min-width: 115px;
  word-break: break-word;
}

.markdown-body :deep(th) {
  background: #eff6ff;
  color: #172554;
  font-weight: 700;
}

.markdown-body :deep(pre),
.markdown-body :deep(code) {
  white-space: pre-wrap;
  word-break: break-word;
  max-width: 100%;
}

.typing-indicator {
  text-align: left;
  color: var(--muted, #64748b);
  font-style: italic;
  font-size: 13.5px;
}

/* Area Input Bawah */
.chat-input-area {
  padding: 14px 16px;
  background: #ffffff;
  border-top: 1px solid var(--border, #e2e8f0);
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.chat-input {
  flex: 1;
  min-width: 0;
  margin: 0;
  padding: 10px 12px;
  border: 1px solid var(--border, #cbd5e1);
  border-radius: 9px;
  font-size: 14px;
  outline: none;
  box-sizing: border-box;
}

.chat-input:focus {
  border-color: var(--color-secondary, #2563eb);
}

.btn-voice {
  background: #dbeafe;
  color: var(--color-secondary, #2563eb);
  border: 1px solid #bfdbfe;
  padding: 10px 14px;
  border-radius: 9px;
  font-weight: 600;
  white-space: nowrap;
  flex-shrink: 0;
  cursor: pointer;
}

.btn-voice.listening {
  background: var(--color-danger, #e11d48);
  color: #ffffff;
  border-color: var(--color-danger, #e11d48);
}

.btn-send {
  padding: 10px 20px;
  border-radius: 9px;
  white-space: nowrap;
  flex-shrink: 0;
  cursor: pointer;
}

/* Penyesuaian Layar HP (<= 768px) */
@media (max-width: 768px) {
  .chat-panel {
    height: calc(100vh - 205px);
    min-height: 440px;
  }

  .chat-messages {
    padding: 12px;
    gap: 10px;
  }

  .chat-bubble {
    max-width: 94%;
    padding: 10px 12px;
    font-size: 13.5px;
  }

  .chat-input-area {
    padding: 10px;
    gap: 6px;
  }

  .chat-input {
    padding: 9px 10px;
    font-size: 13.5px;
  }

  .btn-voice {
    padding: 9px 10px;
    font-size: 13px;
  }

  .btn-send {
    padding: 9px 14px;
    font-size: 13.5px;
  }
}
</style>