<template>
  <div class="page">
    <div class="page-heading compact-heading">
      <div>
        <h1>Interpretasi &amp; Rekomendasi AI</h1>
        <p>Tanyakan seputar penanganan pasien stroke.</p>
      </div>
    </div>

    <div class="panel chat-panel">
      <!-- Area Chat -->
      <div ref="chatContainer" class="chat-messages">
        <!-- Balon Chat AI (Sambutan) -->
        <div class="chat-bubble chat-bubble-ai">
          <div class="ai-label">Caregiver AI</div>
          <p class="welcome-text">Halo, saya Caregiver AI. Ada yang bisa saya bantu terkait perawatan pasien stroke?</p>
        </div>

        <!-- Looping Riwayat Chat -->
        <div
          v-for="(msg, index) in chatHistory"
          :key="index"
          class="chat-bubble"
          :class="msg.role === 'user' ? 'chat-bubble-user' : 'chat-bubble-ai'"
        >
          <template v-if="msg.role === 'user'">
            <div class="user-text">{{ msg.content }}</div>
          </template>
          <template v-else>
            <div class="ai-label">Caregiver AI</div>
            <div v-html="marked.parse(msg.content)" class="markdown-body"></div>
          </template>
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
          <span class="voice-icon">{{ isListening ? '⏹️' : '🎙️' }}</span>
          <span class="voice-text">{{ isListening ? 'Stop' : 'Voice' }}</span>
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
import { ref, nextTick, onMounted } from 'vue'
import { marked } from 'marked'

const userInput = ref('')
const isLoading = ref(false)
const chatHistory = ref([])
const chatContainer = ref(null)
const isVip = ref(false)
const userName = ref(localStorage.getItem('caregiverName') || '')

// State buat Voice
const isListening = ref(false)
let recognition = null

const scrollToBottom = async () => {
  await nextTick()
  if (chatContainer.value) {
    chatContainer.value.scrollTop = chatContainer.value.scrollHeight
  }
}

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
  await scrollToBottom()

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
    await scrollToBottom()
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
  height: 580px;
  width: 100%;
  max-width: 100%;
  overflow: hidden;
  box-sizing: border-box;
  border-radius: 14px;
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
  align-items: flex-start;
  gap: 14px;
}

/* flex-shrink: 0 wajib agar tinggi balon chat tidak pernah terjepit saat isi panjang */
.chat-bubble {
  flex-shrink: 0;
  height: auto;
  padding: 14px 16px;
  border-radius: 14px;
  box-sizing: border-box;
  word-wrap: break-word;
  overflow-wrap: break-word;
}

.chat-bubble-ai {
  align-self: flex-start;
  text-align: left;
  background: #ffffff;
  color: var(--text, #0f172a);
  border: 1px solid var(--border, #e2e8f0);
  width: fit-content;
  max-width: 88%;
}

.chat-bubble-user {
  align-self: flex-end;
  text-align: left;
  background: var(--color-secondary, #2563eb);
  color: #ffffff;
  width: fit-content;
  max-width: 80%;
  border-bottom-right-radius: 4px;
}

.ai-label {
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--color-secondary, #2563eb);
  margin-bottom: 6px;
}

.welcome-text {
  margin: 0;
  line-height: 1.55;
}

.user-text {
  margin: 0;
  line-height: 1.5;
  white-space: pre-wrap;
}

.markdown-body {
  margin: 0;
  line-height: 1.65;
  width: 100%;
  max-width: 100%;
}

.markdown-body :deep(h1),
.markdown-body :deep(h2),
.markdown-body :deep(h3),
.markdown-body :deep(h4) {
  margin: 12px 0 8px;
  font-size: 15.5px;
  line-height: 1.4;
}

.markdown-body :deep(p) {
  margin: 0 0 10px;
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

.markdown-body :deep(li) {
  margin-bottom: 4px;
}

/* Tampilan Tabel di Desktop */
.markdown-body :deep(table) {
  display: block;
  width: 100%;
  max-width: 100%;
  overflow-x: auto;
  border-collapse: collapse;
  margin: 12px 0;
  font-size: 13.5px;
}

.markdown-body :deep(th),
.markdown-body :deep(td) {
  border: 1px solid #cbd5e1;
  padding: 9px 12px;
  text-align: left;
  vertical-align: top;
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
  flex-shrink: 0;
  align-self: flex-start;
  text-align: left;
  color: var(--muted, #64748b);
  font-style: italic;
  font-size: 13.5px;
}

/* Area Input Bawah */
.chat-input-area {
  flex-shrink: 0;
  padding: 12px 14px;
  background: #ffffff;
  border-top: 1px solid var(--border, #e2e8f0);
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.chat-input {
  flex: 1;
  min-width: 0;
  margin: 0;
  padding: 10px 13px;
  border: 1px solid var(--border, #cbd5e1);
  border-radius: 10px;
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
  border-radius: 10px;
  font-weight: 600;
  white-space: nowrap;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  cursor: pointer;
}

.btn-voice.listening {
  background: var(--color-danger, #e11d48);
  color: #ffffff;
  border-color: var(--color-danger, #e11d48);
}

.btn-send {
  padding: 10px 18px;
  border-radius: 10px;
  font-weight: 600;
  white-space: nowrap;
  flex-shrink: 0;
  cursor: pointer;
}

/* Penyesuaian Khusus Layar HP (<= 640px) */
@media (max-width: 640px) {
  .compact-heading {
    margin-bottom: 12px;
  }

  .compact-heading h1 {
    font-size: 21px;
    line-height: 1.25;
  }

  .compact-heading p {
    font-size: 13px;
    margin-top: 4px;
  }

  .chat-panel {
    height: calc(100dvh - 195px);
    min-height: 450px;
    border-radius: 12px;
  }

  .chat-messages {
    padding: 12px;
    gap: 12px;
  }

  .chat-bubble-ai {
    width: 100%;
    max-width: 100%;
    padding: 13px 14px;
    font-size: 13.5px;
  }

  .chat-bubble-user {
    max-width: 85%;
    padding: 10px 14px;
    font-size: 13.5px;
  }

  /* Ubah tabel jawaban AI menjadi kartu vertikal yang rapi di HP */
  .markdown-body :deep(table),
  .markdown-body :deep(thead),
  .markdown-body :deep(tbody),
  .markdown-body :deep(tr),
  .markdown-body :deep(th),
  .markdown-body :deep(td) {
    display: block;
    width: 100%;
    min-width: 0 !important;
    max-width: 100% !important;
    box-sizing: border-box;
  }

  .markdown-body :deep(thead) {
    display: none;
  }

  .markdown-body :deep(tr) {
    border: 1px solid rgba(148, 163, 184, 0.45);
    border-radius: 10px;
    padding: 11px 12px;
    margin-bottom: 10px;
    background: rgba(148, 163, 184, 0.08);
  }

  .markdown-body :deep(td) {
    border: none;
    padding: 3px 0;
    text-align: left;
  }

  .markdown-body :deep(td:first-child) {
    font-weight: 700;
    font-size: 14px;
    color: var(--color-secondary, #2563eb);
    padding-bottom: 6px;
    margin-bottom: 6px;
    border-bottom: 1px dashed rgba(148, 163, 184, 0.45);
  }

  .markdown-body :deep(td:nth-child(n+3):last-child) {
    margin-top: 7px;
    padding: 8px 10px;
    background: rgba(37, 99, 235, 0.08);
    border-radius: 8px;
    font-size: 12.5px;
  }

  .chat-input-area {
    padding: 10px;
    gap: 6px;
  }

  .chat-input {
    padding: 9px 11px;
    font-size: 13.5px;
  }

  .voice-text {
    display: none;
  }

  .btn-voice {
    padding: 9px 11px;
  }

  .btn-send {
    padding: 9px 14px;
    font-size: 13.5px;
  }
}
</style>