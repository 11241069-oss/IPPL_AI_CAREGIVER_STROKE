<template>
  <div class="page">
    <div class="page-heading">
      <div>
        <h1>Upgrade ke VIP</h1>
        <p>Dapatkan akses penuh ke semua fitur cerdas AI Caregiver.</p>
      </div>
    </div>

    <!-- Status VIP -->
    <div v-if="isVip" class="notice success" style="margin-bottom: 20px; font-size: 16px; text-align: center;">
       Selamat! Anda sudah menjadi member VIP. Nikmati semua fitur eksklusif!
    </div>

    <!-- Kartu Benefit -->
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); margin-bottom: 24px;">
      <div class="stat-card">
        <img src="/rekomendasi.png" alt="AI Chat" width="40" height="40" style="margin-bottom: 10px;">
        <h3 style="font-size: 16px;">AI Chat Unlimited</h3>
        <p style="font-size: 13px; color: var(--muted);">Tanya AI sepuasnya tanpa batasan harian.</p>
      </div>
      <div class="stat-card">
        <!-- Menggunakan ikon observasi atau ganti dengan ikon mic kalau ada -->
        <img src="/mic.png" alt="Voice Chat" width="40" height="40" style="margin-bottom: 10px;">
        <h3 style="font-size: 16px;">Voice Chat AI</h3>
        <p style="font-size: 13px; color: var(--muted);">Ngobrol langsung dengan AI pakai suara.</p>
      </div>
      <div class="stat-card">
        <img src="/priority.png" alt="Konsultasi" width="40" height="40" style="margin-bottom: 10px;">
        <h3 style="font-size: 16px;">Prioritas Konsultasi</h3>
        <p style="font-size: 13px; color: var(--muted);">Antrean prioritas booking dokter (simulasi).</p>
      </div>
      <div class="stat-card">
        <img src="/pdf.png" alt="Laporan PDF" width="40" height="40" style="margin-bottom: 10px;">
        <h3 style="font-size: 16px;">Laporan PDF</h3>
        <p style="font-size: 13px; color: var(--muted);">Download laporan mingguan pasien.</p>
      </div>
    </div>

    <!-- Tombol Langganan -->
    <div v-if="!isVip" class="panel" style="text-align: center; padding: 40px;">
      <h2 style="font-size: 28px; margin-bottom: 10px;">Rp 50.000 / bulan</h2>
      <p style="color: var(--muted); margin-bottom: 20px;">Pembayaran aman via Midtrans Sandbox.</p>
      <button class="btn btn-primary" @click="upgradeVip" :disabled="isLoading" style="padding: 15px 40px; font-size: 16px;">
        {{ isLoading ? 'Memproses...' : 'Berlangganan Sekarang' }}
      </button>
    </div>

    <div v-else class="panel" style="text-align: center; padding: 40px;">
<h2 style="font-size: 24px; color: var(--green); display: flex; align-items: center; justify-content: center; gap: 10px;">
  Anda Sudah VIP! 
  <img src="/confeti.png" alt="Confetti" width="32" height="32">
</h2>
      <p style="color: var(--muted);">Nikmati semua fitur tanpa batasan.</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const isVip = ref(false)
const isLoading = ref(false)
const userName = localStorage.getItem('caregiverName') || 'Caregiver'

const checkVip = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/vip.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'check', nama: userName })
    })
    const data = await res.json()
    if (data.success) {
      isVip.value = data.is_premium === 1 || data.is_premium === '1'
    }
  } catch (error) { console.error(error) }
}

const upgradeVip = async () => {
  isLoading.value = true
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/payment.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ nama: userName })
    })
    const data = await res.json()
    
    if (data.token) {
      window.snap.pay(data.token, {
        onSuccess: async function(result){
          await fetch('http://localhost/IPPL_STROKE/api/vip.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'upgrade', nama: userName })
          })
          alert("Pembayaran Berhasil! Anda sekarang VIP.");
          isVip.value = true;
        },
        onPending: function(result){
          alert("Menunggu pembayaran Anda.");
        },
        onError: function(result){
          alert("Pembayaran gagal.");
        }
      });
    } else {
      alert("Gagal mendapatkan token: " + (data.status_message || 'Unknown error'));
    }
  } catch (error) { 
    console.error(error) 
    alert("Terjadi kesalahan sistem.");
  } finally { 
    isLoading.value = false 
  }
}

onMounted(() => checkVip())
</script>