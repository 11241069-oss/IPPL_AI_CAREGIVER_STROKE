<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Interpretasi &amp; Rekomendasi AI</h1>
        <p>Tanyakan seputar penanganan pasien stroke.</p>
      </div>
    </div>

    <div class="panel" style="padding: 0; display: flex; flex-direction: column; height: 500px;">
      
      <!-- Area Chat -->
      <div class="chat-messages" style="flex: 1; overflow-y: auto; padding: 20px; background: var(--color-bg, #f8fafc);">
        
        <!-- Balon Chat AI (Sambutan) -->
        <div class="chat-bubble-ai" style="margin-bottom: 15px; text-align: left; background: white; padding: 12px; border-radius: 10px; border: 1px solid var(--border); width: fit-content; max-width: 80%;">
          <p>Halo, saya Caregiver AI. Ada yang bisa saya bantu terkait perawatan pasien stroke?</p>
        </div>
        
        <!-- Looping Riwayat Chat -->
        <div v-for="(msg, index) in chatHistory" :key="index" :class="msg.role === 'user' ? 'chat-bubble-user' : 'chat-bubble-ai'" 
             :style="msg.role === 'user' 
                ? 'margin-bottom: 15px; text-align: right; background: var(--color-secondary, #2563eb); color: white; padding: 12px; border-radius: 10px; width: fit-content; max-width: 80%; margin-left: auto;' 
                : 'margin-bottom: 15px; text-align: left; background: white; padding: 12px; border-radius: 10px; border: 1px solid var(--border); width: fit-content; max-width: 80%;'">
          
          <div v-if="msg.role === 'user'" style="margin: 0;">{{ msg.content }}</div>
          <div v-else v-html="marked.parse(msg.content)" style="margin: 0; line-height: 1.6;"></div>
        </div>
        
        <!-- Loading Indicator -->
        <div v-if="isLoading" style="text-align: left; color: var(--muted); font-style: italic; margin-bottom: 15px;">
          Caregiver AI sedang mengetik...
        </div>
      </div>

      <!-- Area Input -->
      <div class="chat-input-area" style="padding: 15px; background: white; border-top: 1px solid var(--border); display: flex; gap: 10px;">
        <input type="text" v-model="userInput" @keyup.enter="kirimPesan" placeholder="Ketik pertanyaan medis di sini..." style="flex: 1; margin: 0; padding: 10px; border: 1px solid var(--border); border-radius: 8px;">
        
        <!-- Tombol Mikrofon (Hanya untuk VIP) -->
        <button 
          v-if="isVip" 
          class="btn" 
          @click="toggleVoice" 
          :style="isListening ? 'background: var(--color-danger, #e11d48); color: white;' : 'background: #dbeafe; color: var(--color-secondary, #2563eb); border: 1px solid #bfdbfe;'"
          title="Voice Chat (VIP)"
        >
          {{ isListening ? '⏹️ Stop' : '🎙️ Voice' }}
        </button>

        <button class="btn btn-primary" @click="kirimPesan" :disabled="isLoading" style="padding: 10px 20px; border-radius: 8px;">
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
  } catch (error) { console.error(error) }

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
      console.error("Speech recognition error:", event.error)
      isListening.value = false
      alert("Gagal mendengar suara. Pastikan mikrofon aktif.")
    }

    recognition.onend = () => {
      isListening.value = false
    }
  }
})

const toggleVoice = () => {
  if (!recognition) {
    alert("Browser kamu nggak mendukung fitur Voice Chat. Pakai Chrome atau Edge ya!")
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
      chatHistory.value.push({ role: 'ai', content: data.message || data.error || 'Terjadi kesalahan saat memproses respons AI.' })
    }
  } catch (error) {
    console.error(error)
    chatHistory.value.push({ role: 'ai', content: "Gagal terhubung ke server AI." })
  } finally {
    isLoading.value = false
  }
}
</script>