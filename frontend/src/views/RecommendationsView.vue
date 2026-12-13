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
          <div class="ai-header">
            <span class="ai-label">Caregiver AI</span>
          </div>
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
            <div class="ai-header">
              <span class="ai-label">Caregiver AI</span>
              <button
                v-if="isVip"
                type="button"
                class="btn-speak"
                @click="bacakanTeks(msg.content, index)"
                :title="speakingIndex === index ? 'Hentikan suara' : 'Dengarkan jawaban AI'"
              >
                {{ speakingIndex === index ? '⏹️ Stop Suara' : '🔊 Dengarkan' }}
              </button>
            </div>
            <div v-html="marked.parse(msg.content)" class="markdown-body"></div>
          </template>
        </div>

        <!-- Loading Indicator -->
        <div v-if="isLoading" class="typing-indicator">
          Caregiver AI sedang mengetik...
        </div>
      </div>

      <!-- Notifikasi Error / Info Mikrofon & Audio -->
      <div v-if="voiceNotice" class="voice-notice">
        <span>{{ voiceNotice }}</span>
        <button type="button" class="voice-notice-close" @click="voiceNotice = ''">✕</button>
      </div>

      <!-- MODE 1: Bar Rekaman Ala Voice Note WhatsApp -->
      <div v-if="isRecording" class="vn-recording-bar">
        <button
          type="button"
          class="vn-btn-cancel"
          @click="batalRekamVN"
          title="Batalkan rekaman"
        >
          🗑️ <span class="hide-xs">Batal</span>
        </button>

        <div class="vn-status-box">
          <div class="vn-timer-row">
            <span class="vn-red-dot"></span>
            <span class="vn-timer">{{ formattedDuration }}</span>
            <span class="vn-wave">Merekam suara...</span>
          </div>
          <div class="vn-live-preview">
            {{ liveSpeechText || 'Silakan berbicara, lalu tekan Kirim saat selesai...' }}
          </div>
        </div>

        <button
          type="button"
          class="vn-btn-edit"
          @click="selesaiDanEditVN"
          title="Selesai rekam & edit teks dulu"
        >
          ✏️
        </button>

        <button
          type="button"
          class="vn-btn-send"
          @click="kirimVN"
          title="Kirim Voice Note"
        >
          Kirim ➤
        </button>
      </div>

      <!-- MODE 2: Bar Input Chat Normal -->
      <div v-else class="chat-input-area">
        <input
          ref="inputRef"
          type="text"
          class="chat-input"
          v-model="userInput"
          @keyup.enter="kirimPesan()"
          placeholder="Ketik pertanyaan medis di sini..."
        />

        <!-- Tombol Rekam VN (Hanya untuk VIP) -->
        <button
          v-if="isVip"
          type="button"
          class="btn btn-voice"
          @click="mulaiRekamVN"
          :disabled="isLoading"
          title="Rekam Voice Note (VIP)"
        >
          <span class="voice-icon">🎙️</span>
          <span class="voice-text">VN</span>
        </button>

        <button
          type="button"
          class="btn btn-primary btn-send"
          @click="kirimPesan()"
          :disabled="isLoading || !userInput.trim()"
        >
          {{ isLoading ? '...' : 'Kirim' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, onBeforeUnmount } from 'vue'
import { marked } from 'marked'

const userInput = ref('')
const isLoading = ref(false)
const chatHistory = ref([])
const chatContainer = ref(null)
const inputRef = ref(null)
const isVip = ref(false)
const userName = ref(localStorage.getItem('caregiverName') || '')

// State Voice Note (VN) ala WhatsApp & Text-to-Speech
const isRecording = ref(false)
const finalTranscript = ref('')
const interimTranscript = ref('')
const recordingSeconds = ref(0)
const voiceNotice = ref('')
const speakingIndex = ref(null)
const availableVoices = ref([])

let recognition = null
let timerInterval = null
let manualStop = false
let speechSessionId = 0

const liveSpeechText = computed(() => {
  return `${finalTranscript.value} ${interimTranscript.value}`.trim()
})

const formattedDuration = computed(() => {
  const mins = Math.floor(recordingSeconds.value / 60)
  const secs = recordingSeconds.value % 60
  return `${mins}:${secs < 10 ? '0' : ''}${secs}`
})

const scrollToBottom = async () => {
  await nextTick()
  if (chatContainer.value) {
    chatContainer.value.scrollTop = chatContainer.value.scrollHeight
  }
}

const startTimer = () => {
  stopTimer()
  recordingSeconds.value = 0
  timerInterval = setInterval(() => {
    recordingSeconds.value += 1
  }, 1000)
}

const stopTimer = () => {
  if (timerInterval) {
    clearInterval(timerInterval)
    timerInterval = null
  }
}

const muatDaftarSuara = () => {
  if ('speechSynthesis' in window) {
    availableVoices.value = window.speechSynthesis.getVoices()
  }
}

onMounted(async () => {
  // Muat daftar suara TTS browser/Windows
  if ('speechSynthesis' in window) {
    muatDaftarSuara()
    window.speechSynthesis.onvoiceschanged = muatDaftarSuara
  }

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

  // Setup Web Speech API dengan continuous = true agar tidak putus saat jeda bicara
  if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition
    recognition = new SpeechRecognition()
    recognition.lang = 'id-ID'
    recognition.continuous = true
    recognition.interimResults = true

    recognition.onresult = (event) => {
      let interim = ''
      for (let i = event.resultIndex; i < event.results.length; i++) {
        const piece = event.results[i][0].transcript
        if (event.results[i].isFinal) {
          finalTranscript.value = `${finalTranscript.value} ${piece}`.trim()
        } else {
          interim += piece
        }
      }
      interimTranscript.value = interim.trim()
    }

    recognition.onerror = (event) => {
      console.error('Speech recognition error:', event.error)
      if (event.error === 'not-allowed') {
        manualStop = true
        isRecording.value = false
        stopTimer()
        voiceNotice.value = 'Izin mikrofon ditolak browser. Aktifkan izin mikrofon di ikon gembok address bar.'
      }
    }

    recognition.onend = () => {
      if (interimTranscript.value) {
        finalTranscript.value = `${finalTranscript.value} ${interimTranscript.value}`.trim()
        interimTranscript.value = ''
      }

      if (isRecording.value && !manualStop) {
        try {
          recognition.start()
        } catch (_) {}
      }
    }
  }
})

onBeforeUnmount(() => {
  manualStop = true
  speechSessionId += 1
  stopTimer()
  if (recognition && isRecording.value) {
    try {
      recognition.stop()
    } catch (_) {}
  }
  if ('speechSynthesis' in window) {
    window.speechSynthesis.cancel()
  }
})

// 1. Mulai Rekam VN
const mulaiRekamVN = () => {
  if (!recognition) {
    voiceNotice.value = 'Browser ini belum mendukung fitur Voice Note. Gunakan Google Chrome atau Microsoft Edge.'
    return
  }

  voiceNotice.value = ''
  finalTranscript.value = ''
  interimTranscript.value = ''
  manualStop = false
  isRecording.value = true
  startTimer()

  try {
    recognition.start()
  } catch (err) {
    console.error(err)
  }
}

// 2. Batal Rekam VN
const batalRekamVN = () => {
  manualStop = true
  isRecording.value = false
  stopTimer()
  finalTranscript.value = ''
  interimTranscript.value = ''
  if (recognition) {
    try {
      recognition.stop()
    } catch (_) {}
  }
}

// 3. Selesai Rekam & Pindahkan ke Kolom Ketik
const selesaiDanEditVN = () => {
  const hasilTeks = liveSpeechText.value
  manualStop = true
  isRecording.value = false
  stopTimer()
  if (recognition) {
    try {
      recognition.stop()
    } catch (_) {}
  }

  if (hasilTeks) {
    userInput.value = userInput.value ? `${userInput.value} ${hasilTeks}` : hasilTeks
    nextTick(() => inputRef.value?.focus())
  } else {
    voiceNotice.value = 'Tidak ada suara yang tertangkap. Coba bicara lebih dekat ke mikrofon.'
  }

  finalTranscript.value = ''
  interimTranscript.value = ''
}

// 4. Langsung Kirim VN
const kirimVN = async () => {
  const hasilTeks = liveSpeechText.value
  manualStop = true
  isRecording.value = false
  stopTimer()
  finalTranscript.value = ''
  interimTranscript.value = ''

  if (recognition) {
    try {
      recognition.stop()
    } catch (_) {}
  }

  if (!hasilTeks) {
    voiceNotice.value = 'Suara belum terdeteksi. Klik VN dan ucapkan pertanyaan sebelum menekan Kirim.'
    return
  }

  await kirimPesan(hasilTeks)
}

// Pilih suara Indonesia jika tersedia, atau fallback ke suara default sistem agar tetap bersuara
const pilihSuaraTTS = () => {
  const voices = availableVoices.value.length
    ? availableVoices.value
    : window.speechSynthesis.getVoices()

  if (!voices.length) return null

  const indoVoice = voices.find(
    (v) =>
      v.lang.toLowerCase().startsWith('id') ||
      v.name.toLowerCase().includes('indonesia')
  )
  if (indoVoice) return indoVoice

  return voices.find((v) => v.default) || voices[0]
}

// Pecah teks panjang menjadi potongan kalimat pendek agar Chrome tidak macet
const pecahTeksJadiKalimat = (plainText) => {
  const rawParts = plainText.match(/[^.!?\n]+[.!?\n]*/g) || [plainText]
  const chunks = []
  let buffer = ''

  for (const part of rawParts) {
    const cleanPart = part.trim()
    if (!cleanPart) continue

    if ((buffer + ' ' + cleanPart).trim().length <= 170) {
      buffer = (buffer + ' ' + cleanPart).trim()
    } else {
      if (buffer) chunks.push(buffer)
      buffer = cleanPart
    }
  }
  if (buffer) chunks.push(buffer)
  return chunks
}

// Text-to-Speech untuk membacakan jawaban AI
const bacakanTeks = (markdownText, index) => {
  if (!('speechSynthesis' in window)) {
    voiceNotice.value = 'Browser tidak mendukung pemutaran suara.'
    return
  }

  speechSessionId += 1
  const currentSession = speechSessionId
  window.speechSynthesis.cancel()

  if (speakingIndex.value === index) {
    speakingIndex.value = null
    return
  }

  voiceNotice.value = ''

  const plainText = markdownText
    .replace(/\[([^\]]+)\]\([^)]+\)/g, '$1')
    .replace(/[#*`>|_-]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

  if (!plainText) return

  const chunks = pecahTeksJadiKalimat(plainText)
  const selectedVoice = pilihSuaraTTS()
  speakingIndex.value = index

  const putarPotongan = (chunkIdx) => {
    if (currentSession !== speechSessionId) return

    if (chunkIdx >= chunks.length) {
      speakingIndex.value = null
      return
    }

    const utterance = new SpeechSynthesisUtterance(chunks[chunkIdx])
    if (selectedVoice) {
      utterance.voice = selectedVoice
      utterance.lang = selectedVoice.lang
    } else {
      utterance.lang = 'id-ID'
    }
    utterance.rate = 1.0
    utterance.volume = 1.0

    utterance.onend = () => {
      putarPotongan(chunkIdx + 1)
    }

    utterance.onerror = (event) => {
      if (event.error === 'interrupted' || event.error === 'canceled') return
      console.error('TTS Error:', event.error)
      if (currentSession === speechSessionId) {
        speakingIndex.value = null
        voiceNotice.value = 'Suara tidak dapat diputar. Pastikan volume browser/Windows aktif dan tidak di-mute.'
      }
    }

    window.speechSynthesis.speak(utterance)
    window.speechSynthesis.resume()
  }

  putarPotongan(0)
}

const formatErrorAi = (rawMsg) => {
  if (!rawMsg) return 'Terjadi kesalahan saat memproses respons AI.'
  if (rawMsg.toLowerCase().includes('rate limit')) {
    return '⚠️ **Server AI sedang padat** (batas kuota pesan per menit tercapai). Tunggu sekitar **5 detik**, lalu kirim ulang pertanyaan Anda.'
  }
  return rawMsg
}

const kirimPesan = async (teksOpsional = null) => {
  const pesanUser = (typeof teksOpsional === 'string' ? teksOpsional : userInput.value).trim()
  if (!pesanUser || isLoading.value) return

  chatHistory.value.push({ role: 'user', content: pesanUser })
  if (typeof teksOpsional !== 'string') {
    userInput.value = ''
  }
  voiceNotice.value = ''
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
        content: formatErrorAi(data.message || data.error)
      })
    }
  } catch (error) {
    console.error(error)
    chatHistory.value.push({ role: 'ai', content: 'Gagal terhubung ke server AI. Periksa koneksi internet Anda.' })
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

.ai-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 6px;
}

.ai-label {
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--color-secondary, #2563eb);
}

.btn-speak {
  background: #eff6ff;
  color: var(--color-secondary, #2563eb);
  border: 1px solid #bfdbfe;
  border-radius: 6px;
  padding: 3px 8px;
  font-size: 11.5px;
  font-weight: 600;
  cursor: pointer;
}

.btn-speak:hover {
  background: #dbeafe;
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

/* Banner Notice Mikrofon & Audio */
.voice-notice {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 8px 14px;
  background: #fff1f2;
  border-top: 1px solid #fecdd3;
  color: #be123c;
  font-size: 12.5px;
  font-weight: 600;
}

.voice-notice-close {
  background: transparent;
  border: none;
  color: inherit;
  cursor: pointer;
  font-weight: 700;
  padding: 2px 6px;
}

/* Bar Rekaman Voice Note WhatsApp */
.vn-recording-bar {
  flex-shrink: 0;
  padding: 10px 14px;
  background: #eff6ff;
  border-top: 1px solid #bfdbfe;
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  box-sizing: border-box;
}

.vn-btn-cancel {
  background: #ffe4e6;
  color: #e11d48;
  border: 1px solid #fecdd3;
  padding: 9px 12px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
}

.vn-btn-cancel:hover {
  background: #fecdd3;
}

.vn-status-box {
  flex: 1;
  min-width: 0;
  background: #ffffff;
  border: 1px solid #bfdbfe;
  border-radius: 10px;
  padding: 7px 12px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.vn-timer-row {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 12.5px;
  font-weight: 700;
  color: #e11d48;
}

.vn-red-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: #e11d48;
  animation: pulseDot 1s infinite;
}

@keyframes pulseDot {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.35; transform: scale(0.8); }
}

.vn-timer {
  font-variant-numeric: tabular-nums;
}

.vn-wave {
  color: #2563eb;
  font-weight: 600;
}

.vn-live-preview {
  font-size: 13px;
  color: #334155;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.vn-btn-edit {
  background: #ffffff;
  color: #2563eb;
  border: 1px solid #bfdbfe;
  padding: 9px 11px;
  border-radius: 10px;
  font-size: 14px;
  cursor: pointer;
  flex-shrink: 0;
}

.vn-btn-edit:hover {
  background: #dbeafe;
}

.vn-btn-send {
  background: #059669;
  color: #ffffff;
  border: none;
  padding: 10px 16px;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
}

.vn-btn-send:hover {
  background: #047857;
}

/* Area Input Bawah Normal */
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
  font-weight: 700;
  white-space: nowrap;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  cursor: pointer;
}

.btn-voice:hover {
  background: #bfdbfe;
}

.btn-send {
  padding: 10px 18px;
  border-radius: 10px;
  font-weight: 600;
  white-space: nowrap;
  flex-shrink: 0;
  cursor: pointer;
}

.btn-send:disabled {
  opacity: 0.6;
  cursor: not-allowed;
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

  .chat-input-area,
  .vn-recording-bar {
    padding: 10px;
    gap: 6px;
  }

  .chat-input {
    padding: 9px 11px;
    font-size: 13.5px;
  }

  .voice-text,
  .hide-xs {
    display: none;
  }

  .btn-voice {
    padding: 9px 11px;
  }

  .btn-send,
  .vn-btn-send {
    padding: 9px 13px;
    font-size: 13px;
  }

  .vn-btn-cancel,
  .vn-btn-edit {
    padding: 9px 10px;
  }
}
</style>