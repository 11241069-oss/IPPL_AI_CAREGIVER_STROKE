<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Laporan PDF</h1>
        <p>Download laporan data pasien dalam format PDF (Khusus VIP).</p>
      </div>
    </div>

    <!-- Notice Khusus VIP -->
    <div v-if="!isVip" class="notice warning" style="text-align: center;">
      <strong>Akses Terbatas!</strong> Halaman ini hanya untuk member VIP. <router-link to="/premium">Upgrade sekarang</router-link>.
    </div>

    <div v-else>
      <!-- Tombol Download -->
      <div class="panel" style="text-align: center; padding: 30px;">
        <h3>Generate Laporan Pasien</h3>
        <p style="color: var(--muted);">Klik tombol di bawah untuk mengunduh laporan lengkap dalam format PDF.</p>
        <button class="btn btn-primary" @click="downloadPDF" :disabled="isGenerating" style="padding: 15px 40px; font-size: 16px;">
          {{ isGenerating ? 'Membuat PDF...' : 'Download Laporan PDF' }}
        </button>
      </div>

      <!-- Area Preview Laporan -->
      <div id="report-content" class="panel" style="background: white; padding: 40px; margin-top: 20px;">
        <h2 style="text-align: center; margin-bottom: 5px; color: #172554;">Laporan Data Pasien</h2>
        <p style="text-align: center; color: var(--muted); margin-bottom: 30px;">AI Caregiver Assistant - {{ caregiverName }}</p>
        <p style="text-align: center; color: var(--muted); font-size: 12px;">Tanggal Cetak: {{ currentDate }}</p>

        <table style="width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px;">
          <thead>
            <tr style="background: #dbeafe; color: #172554;">
              <th style="padding: 10px; border: 1px solid #cbd5e1; color: #172554;">No</th>
              <th style="padding: 10px; border: 1px solid #cbd5e1; color: #172554;">Nama Pasien</th>
              <th style="padding: 10px; border: 1px solid #cbd5e1; color: #172554;">Usia</th>
              <th style="padding: 10px; border: 1px solid #cbd5e1; color: #172554;">Kondisi</th>
              <th style="padding: 10px; border: 1px solid #cbd5e1; color: #172554;">Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(p, index) in patients" :key="p.id">
              <td style="padding: 10px; border: 1px solid #cbd5e1; text-align: center;">{{ index + 1 }}</td>
              <td style="padding: 10px; border: 1px solid #cbd5e1;">{{ p.nama }}</td>
              <td style="padding: 10px; border: 1px solid #cbd5e1;">{{ p.usia }} tahun</td>
              <td style="padding: 10px; border: 1px solid #cbd5e1;">{{ p.kondisi }}</td>
              <td style="padding: 10px; border: 1px solid #cbd5e1;">{{ p.status }}</td>
            </tr>
            <tr v-if="patients.length === 0">
              <td colspan="5" style="padding: 20px; text-align: center; border: 1px solid #cbd5e1;">Belum ada data pasien.</td>
            </tr>
          </tbody>
        </table>
        
        <p style="margin-top: 40px; text-align: right; font-size: 12px; color: var(--muted);">Dicetak dari AI Caregiver Assistant</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import html2pdf from 'html2pdf.js'

const isVip = ref(false)
const isGenerating = ref(false)
const patients = ref([])
const caregiverName = localStorage.getItem('caregiverName') || 'Caregiver'
const currentDate = new Date().toLocaleDateString('id-ID')

const checkVip = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/vip.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'check', nama: caregiverName })
    })
    const data = await res.json()
    if (data.success) {
      isVip.value = data.is_premium === 1 || data.is_premium === '1'
      if (isVip.value) fetchPatients()
    }
  } catch (error) { console.error(error) }
}

const fetchPatients = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/pasien.php')
    const data = await res.json()
    if (data.success) patients.value = data.data
  } catch (error) { console.error(error) }
}

const downloadPDF = () => {
  isGenerating.value = true
  const element = document.getElementById('report-content')
  
  const opt = {
    margin:       0.5,
    filename:     `Laporan_Pasien_${currentDate.replace(/\//g, '-')}.pdf`,
    image:        { type: 'jpeg', quality: 0.98 },
    html2canvas:  { scale: 2 },
    jsPDF:        { unit: 'in', format: 'a4', orientation: 'portrait' }
  }

  html2pdf().set(opt).from(element).save().then(() => {
    isGenerating.value = false
  })
}

onMounted(() => checkVip())
</script>