<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Laporan PDF</h1>
        <p>Download laporan data pasien dalam format PDF (Khusus VIP).</p>
      </div>
    </div>

    <!-- Loading saat memeriksa status VIP -->
    <div v-if="isCheckingVip" class="panel" style="text-align: center; padding: 40px;">
      <p style="color: var(--muted);">Memeriksa status akses VIP...</p>
    </div>

    <!-- Notice Khusus VIP -->
    <div v-else-if="!isVip" class="notice warning" style="text-align: center;">
      <strong>Akses Terbatas!</strong> Halaman ini hanya untuk member VIP. <router-link to="/premium">Upgrade sekarang</router-link>.
    </div>

    <div v-else>
      <!-- Tombol Download -->
      <div class="panel report-action-panel">
        <h3>Generate Laporan Pasien</h3>
        <p class="report-muted">Klik tombol di bawah untuk mengunduh laporan lengkap dalam format PDF.</p>
        <button
          class="btn btn-primary report-download-btn"
          @click="downloadPDF"
          :disabled="isGenerating"
        >
          {{ isGenerating ? 'Membuat PDF...' : 'Download Laporan PDF' }}
        </button>
      </div>

      <!-- Area Preview Laporan -->
      <div id="report-content" ref="reportRef" class="panel report-paper">
        <h2 class="report-title">Laporan Data Pasien</h2>
        <p class="report-subtitle">AI Caregiver Assistant - {{ caregiverName }}</p>
        <p class="report-date">Tanggal Cetak: {{ currentDate }}</p>

        <div class="table-scroll">
          <table class="report-table">
            <thead>
              <tr>
                <th class="col-no">No</th>
                <th class="col-nama">Nama Pasien</th>
                <th class="col-usia">Usia</th>
                <th class="col-kondisi">Kondisi</th>
                <th class="col-status">Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(p, index) in patients" :key="p.id">
                <td class="col-no">{{ index + 1 }}</td>
                <td class="col-nama">{{ p.nama }}</td>
                <td class="col-usia">{{ p.usia }} tahun</td>
                <td class="col-kondisi">{{ p.kondisi }}</td>
                <td class="col-status">{{ p.status }}</td>
              </tr>
              <tr v-if="patients.length === 0">
                <td colspan="5" class="report-empty">Belum ada data pasien.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <p class="report-footer">Dicetak dari AI Caregiver Assistant</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const caregiverName = localStorage.getItem('caregiverName') || 'Caregiver'
const vipCacheKey = `isVip_${caregiverName}`

const isVip = ref(localStorage.getItem(vipCacheKey) === 'true')
const isCheckingVip = ref(!isVip.value)
const isGenerating = ref(false)
const patients = ref([])
const reportRef = ref(null)
const currentDate = new Date().toLocaleDateString('id-ID')

const checkVip = async () => {
  try {
    const res = await fetch('/api/vip.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'check', nama: caregiverName })
    })
    const data = await res.json()
    if (data.success) {
      const status = data.is_premium === 1 || data.is_premium === '1'
      isVip.value = status
      localStorage.setItem(vipCacheKey, String(status))
      if (status && patients.value.length === 0) {
        fetchPatients()
      }
    }
  } catch (error) {
    console.error(error)
  } finally {
    isCheckingVip.value = false
  }
}

const fetchPatients = async () => {
  try {
    const res = await fetch('/api/pasien.php')
    const data = await res.json()
    if (data.success) patients.value = data.data
  } catch (error) {
    console.error(error)
  }
}

const downloadPDF = async () => {
  isGenerating.value = true
  try {
    const html2pdfModule = await import('html2pdf.js')
    const html2pdf = html2pdfModule.default || html2pdfModule
    const element = reportRef.value || document.getElementById('report-content')

    const opt = {
      margin: 0.5,
      filename: `Laporan_Pasien_${currentDate.replace(/\//g, '-')}.pdf`,
      image: { type: 'jpeg', quality: 0.98 },
      html2canvas: { scale: 2, useCORS: true },
      jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }
    }

    await html2pdf().set(opt).from(element).save()
  } catch (error) {
    console.error('Gagal membuat PDF:', error)
  } finally {
    isGenerating.value = false
  }
}

onMounted(() => {
  if (isVip.value) fetchPatients()
  checkVip()
})
</script>

<style scoped>
.report-action-panel {
  text-align: center;
  padding: 24px 16px;
}

.report-muted {
  color: var(--muted);
}

.report-download-btn {
  padding: 12px 24px;
  font-size: 15px;
  max-width: 100%;
}

.report-paper {
  background: #ffffff;
  padding: 18px 14px;
  margin-top: 20px;
  max-width: 100%;
  box-sizing: border-box;
}

.report-title {
  text-align: center;
  margin: 0 0 6px;
  color: #172554;
  font-size: 20px;
  line-height: 1.3;
}

.report-subtitle {
  text-align: center;
  color: var(--muted);
  margin: 0 0 8px;
  font-size: 14px;
  word-break: break-word;
}

.report-date {
  text-align: center;
  color: var(--muted);
  font-size: 12px;
  margin: 0 0 16px;
}

.table-scroll {
  width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

.report-table {
  width: 100%;
  min-width: 540px;
  border-collapse: collapse;
  font-size: 13px;
}

.report-table th,
.report-table td {
  padding: 8px 10px;
  border: 1px solid #cbd5e1;
  text-align: left;
  vertical-align: top;
  overflow-wrap: anywhere;
  word-break: break-word;
}

.report-table thead tr {
  background: #dbeafe;
}

.report-table th {
  color: #172554;
  font-weight: 600;
  white-space: nowrap;
}

.col-no {
  width: 48px;
  text-align: center !important;
}

.col-usia {
  white-space: nowrap;
}

.report-empty {
  padding: 20px;
  text-align: center !important;
  border: 1px solid #cbd5e1;
}

.report-footer {
  margin-top: 24px;
  text-align: right;
  font-size: 12px;
  color: var(--muted);
}

@media (min-width: 640px) {
  .report-action-panel {
    padding: 30px;
  }

  .report-download-btn {
    padding: 15px 40px;
    font-size: 16px;
  }

  .report-paper {
    padding: 36px;
  }

  .report-title {
    font-size: 24px;
  }

  .report-table {
    min-width: 100%;
    font-size: 14px;
  }

  .report-table th,
  .report-table td {
    padding: 10px 12px;
  }
}
</style>