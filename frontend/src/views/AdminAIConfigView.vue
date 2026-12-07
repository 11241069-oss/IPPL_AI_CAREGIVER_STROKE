<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Konfigurasi AI</h1>
        <p>Atur batasan (guardrails) untuk asisten AI.</p>
      </div>
      <router-link to="/admin" class="btn" style="background: #e5e7eb; color: #374151; text-decoration: none;">&larr; Kembali</router-link>
    </div>

    <div class="panel">
      <div class="panel-heading"><h3>System Prompt (Instruksi AI)</h3></div>
      
      <p style="font-size: 13px; color: var(--muted); margin-bottom: 15px;">
        Tulis aturan main untuk AI. Contoh: "HANYA jawab pertanyaan seputar stroke. Tolak pertanyaan di luar topik kesehatan."
      </p>
      
      <textarea 
        v-model="prompt" 
        rows="8" 
        style="width: 100%; padding: 15px; border-radius: 8px; border: 1px solid var(--border); font-family: inherit; font-size: 14px; line-height: 1.5; margin-bottom: 15px;"
        placeholder="Tulis system prompt di sini..."
      ></textarea>
      
      <button class="btn btn-primary" @click="simpanPrompt" :disabled="isSaving">
        {{ isSaving ? 'Menyimpan...' : 'Simpan Konfigurasi' }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const prompt = ref('')
const isSaving = ref(false)

// Ambil prompt dari database
const fetchPrompt = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/ai_config.php')
    const data = await res.json()
    if (data.success) {
      prompt.value = data.prompt
    }
  } catch (error) { console.error(error) }
}

// Simpan prompt ke database
const simpanPrompt = async () => {
  isSaving.value = true
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/ai_config.php', {
      method: 'POST', 
      headers: { 'Content-Type': 'application/json' }, 
      body: JSON.stringify({ system_prompt: prompt.value })
    })
    const result = await res.json()
    if (result.success) {
      alert("Konfigurasi AI berhasil disimpan!")
    } else {
      alert("Gagal: " + result.message)
    }
  } catch (error) { console.error(error) } 
  finally { isSaving.value = false }
}

onMounted(() => fetchPrompt())
</script>