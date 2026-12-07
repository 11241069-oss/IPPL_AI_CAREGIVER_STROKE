<template>
  <div class="profile-layout">
    <!-- KOLOM KIRI: KARTU PROFIL -->
    <aside class="profile-card">
      <div class="profile-header">
        <div class="avatar-square">
          {{ initialLetter }}
        </div>
        <div class="profile-identity">
          <span class="role-chip" :class="{ vip: isVip }">
            {{ roleLabel }}
          </span>
          <h2>{{ profile.nama }}</h2>
          <p class="sub-info">AI Caregiver Assistant • Balikpapan</p>
        </div>
      </div>

      <hr class="divider" />

      <div class="profile-details">
        <div class="detail-row">
          <span class="detail-label">Role Akun</span>
          <strong class="detail-value">{{ profile.role === 'admin' ? 'Administrator' : 'Caregiver' }}</strong>
        </div>
        <div class="detail-row">
          <span class="detail-label">Status Layanan</span>
          <strong class="detail-value link-blue">{{ isVip ? 'VIP Member' : 'Caregiver Reguler' }}</strong>
        </div>
        <div class="detail-row">
          <span class="detail-label">Pasien Didampingi</span>
          <strong class="detail-value">{{ stats.patients }} Pasien</strong>
        </div>
        <div class="detail-row">
          <span class="detail-label">Total Catatan</span>
          <strong class="detail-value gold-text">★ {{ totalRecords }} Aktivitas</strong>
        </div>
      </div>

      <div class="profile-actions">
        <button type="button" class="btn-edit" @click="isEditing = !isEditing">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 20h9"></path>
            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
          </svg>
          {{ isEditing ? 'Tutup Edit' : 'Edit Profil' }}
        </button>

        <button type="button" class="btn-logout" @click="logoutAccount">
          Keluar
        </button>
      </div>
    </aside>

    <!-- KOLOM KANAN: BANNER & KONTEN PROFIL -->
    <section class="profile-main">
      <!-- Banner Biru Gelap -->
      <div class="hero-banner">
        <div>
          <h1>Profil &amp; Ringkasan Pendampingan Anda</h1>
          <p>Kelola informasi akun caregiver dan pantau perkembangan perawatan pasien stroke secara langsung.</p>
        </div>
        <router-link :to="profile.role === 'admin' ? '/admin' : '/patients'" class="banner-btn">
          {{ profile.role === 'admin' ? 'Panel Admin' : '+ Kelola Pasien' }}
        </router-link>
      </div>

      <!-- FORM EDIT PROFIL (Muncul saat tombol Edit Profil diklik) -->
      <div v-if="isEditing" class="info-card edit-card">
        <div class="card-head">
          <h3>Edit Informasi Akun</h3>
          <span class="pill-small">Perubahan Otomatis Tersimpan</span>
        </div>

        <form @submit.prevent="simpanProfil" class="edit-form">
          <div class="form-grid">
            <div class="form-group">
              <label>Nama Caregiver</label>
              <input type="text" v-model="editForm.nama_baru" placeholder="Masukkan nama baru" required />
            </div>

            <div class="form-group">
              <label>Password Baru <small>(Kosongkan jika tidak diganti)</small></label>
              <input type="password" v-model="editForm.password_baru" placeholder="Minimal 8 karakter" />
            </div>

            <div class="form-group">
              <label>Pertanyaan Keamanan</label>
              <input type="text" v-model="editForm.pertanyaan_keamanan" placeholder="Contoh: Nama hewan peliharaan?" />
            </div>

            <div class="form-group">
              <label>Jawaban Keamanan Baru <small>(Opsional)</small></label>
              <input type="text" v-model="editForm.jawaban_keamanan" placeholder="Isi jika ingin mengubah jawaban" />
            </div>
          </div>

          <div v-if="feedback.msg" class="feedback-box" :class="feedback.type">
            {{ feedback.msg }}
          </div>

          <div class="form-buttons">
            <button type="submit" class="btn-save" :disabled="isSaving">
              {{ isSaving ? 'Menyimpan...' : 'Simpan Perubahan' }}
            </button>
            <button type="button" class="btn-cancel" @click="isEditing = false">Batal</button>
          </div>
        </form>
      </div>

      <!-- KARTU RINGKASAN KEAMANAN & AKTIVITAS -->
      <div class="info-card">
        <div class="card-head">
          <span class="code-badge">ID-{{ profile.id || '01' }}</span>
          <span class="status-pill">{{ isVip ? 'Akses Penuh VIP' : 'Akun Terverifikasi' }}</span>
        </div>

        <h3 class="card-title">{{ profile.nama }}</h3>
        <p class="card-sub">
          Pertanyaan Keamanan: <strong>{{ profile.pertanyaan_keamanan || 'Belum diatur' }}</strong>
        </p>

        <div class="summary-box">
          <div class="summary-line">
            <span>Total Pasien Terdaftar:</span>
            <strong>{{ stats.patients }} Pasien</strong>
          </div>
          <div class="summary-line">
            <span>Catatan Observasi &amp; Jurnal:</span>
            <strong>{{ stats.observations }} Observasi • {{ stats.journals }} Jurnal</strong>
          </div>
          <div class="summary-line">
            <span>Catatan Progres Pemulihan:</span>
            <strong class="emerald-text">{{ stats.progress }} Catatan Tercatat</strong>
          </div>
        </div>

        <div class="card-footer-actions">
          <router-link v-if="!isVip && profile.role !== 'admin'" to="/premium" class="btn-outline-blue">
            Upgrade ke Layanan VIP
          </router-link>
          <router-link v-else to="/dashboard" class="btn-outline-blue">
            Kembali ke Dashboard
          </router-link>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()

const isEditing = ref(false)
const isSaving = ref(false)
const isVip = ref(false)

const profile = reactive({
  id: '',
  nama: localStorage.getItem('caregiverName') || 'Caregiver',
  role: localStorage.getItem('role') || 'caregiver',
  pertanyaan_keamanan: ''
})

const editForm = reactive({
  nama_baru: profile.nama,
  password_baru: '',
  pertanyaan_keamanan: '',
  jawaban_keamanan: ''
})

const feedback = reactive({ msg: '', type: '' })
const stats = reactive({ patients: 0, observations: 0, journals: 0, progress: 0 })

const initialLetter = computed(() => {
  return (profile.nama || 'C').trim().charAt(0).toUpperCase()
})

const roleLabel = computed(() => {
  if (profile.role === 'admin') return 'Admin Sistem'
  return isVip.value ? 'Member VIP Caregiver' : 'Member Caregiver'
})

const totalRecords = computed(() => {
  return stats.observations + stats.journals + stats.progress
})

const fetchProfileData = async () => {
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'get_profile', nama: profile.nama })
    })
    const data = await res.json()
    if (data.success && data.user) {
      profile.id = data.user.id
      profile.nama = data.user.nama
      profile.role = data.user.role
      profile.pertanyaan_keamanan = data.user.pertanyaan_keamanan || ''
      if (data.user.is_premium !== undefined) {
        isVip.value = data.user.is_premium === 1 || data.user.is_premium === '1'
      }
      editForm.nama_baru = profile.nama
      editForm.pertanyaan_keamanan = profile.pertanyaan_keamanan
    }
  } catch (error) {
    console.error(error)
  }

  // Cek status VIP
  try {
    const resVip = await fetch('http://localhost/IPPL_STROKE/api/vip.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'check', nama: profile.nama })
    })
    const dataVip = await resVip.json()
    if (dataVip.success) {
      isVip.value = dataVip.is_premium === 1 || dataVip.is_premium === '1'
    }
  } catch (error) {
    console.error(error)
  }
}

const fetchActivityStats = async () => {
  try {
    const [resP, resO, resJ, resPr] = await Promise.all([
      fetch('http://localhost/IPPL_STROKE/api/pasien.php').then(r => r.json()),
      fetch('http://localhost/IPPL_STROKE/api/observasi.php').then(r => r.json()),
      fetch('http://localhost/IPPL_STROKE/api/jurnal.php').then(r => r.json()),
      fetch('http://localhost/IPPL_STROKE/api/progres.php').then(r => r.json())
    ])
    if (resP.success) stats.patients = resP.data.length
    if (resO.success) stats.observations = resO.data.length
    if (resJ.success) stats.journals = resJ.data.length
    if (resPr.success) stats.progress = resPr.data.length
  } catch (error) {
    console.error(error)
  }
}

const simpanProfil = async () => {
  feedback.msg = ''
  if (editForm.password_baru && editForm.password_baru.length < 8) {
    feedback.type = 'error'
    feedback.msg = 'Password baru minimal 8 karakter.'
    return
  }

  isSaving.value = true
  try {
    const res = await fetch('http://localhost/IPPL_STROKE/api/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'update_profile',
        nama_lama: profile.nama,
        nama_baru: editForm.nama_baru,
        password_baru: editForm.password_baru,
        pertanyaan_keamanan: editForm.pertanyaan_keamanan,
        jawaban_keamanan: editForm.jawaban_keamanan
      })
    })
    const result = await res.json()
    if (result.success) {
      profile.nama = result.nama
      profile.pertanyaan_keamanan = editForm.pertanyaan_keamanan
      editForm.password_baru = ''
      editForm.jawaban_keamanan = ''

      localStorage.setItem('caregiverName', result.nama)
      window.dispatchEvent(new Event('profile-updated'))

      feedback.type = 'success'
      feedback.msg = result.message
      setTimeout(() => {
        isEditing.value = false
        feedback.msg = ''
      }, 1200)
    } else {
      feedback.type = 'error'
      feedback.msg = result.message
    }
  } catch (error) {
    feedback.type = 'error'
    feedback.msg = 'Gagal terhubung ke server.'
  } finally {
    isSaving.value = false
  }
}

const logoutAccount = () => {
  localStorage.removeItem('isLoggedIn')
  localStorage.removeItem('caregiverName')
  localStorage.removeItem('role')
  router.push('/')
}

onMounted(() => {
  fetchProfileData()
  fetchActivityStats()
})
</script>

<style scoped>
.profile-layout {
  display: grid;
  grid-template-columns: 330px 1fr;
  gap: 26px;
  align-items: start;
}

/* KARTU KIRI */
.profile-card {
  background: var(--color-surface, #ffffff);
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 24px;
  box-shadow: 0 6px 24px rgba(23, 37, 84, 0.05);
}

.profile-header {
  display: flex;
  align-items: center;
  gap: 15px;
}

.avatar-square {
  width: 60px;
  height: 60px;
  border-radius: 14px;
  background: linear-gradient(135deg, var(--color-accent, #38bdf8), var(--color-secondary, #2563eb));
  color: #ffffff;
  font-size: 26px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 6px 14px rgba(37, 99, 235, 0.25);
}

.role-chip {
  display: inline-block;
  background: #dbeafe;
  color: var(--color-secondary, #2563eb);
  font-size: 11px;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 999px;
  margin-bottom: 5px;
}

.role-chip.vip {
  background: #fef3c7;
  color: #b45309;
}

.profile-identity h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 800;
  color: var(--color-primary, #172554);
  letter-spacing: -0.2px;
}

.sub-info {
  margin: 3px 0 0;
  font-size: 12px;
  color: #64748b;
}

.divider {
  border: none;
  border-top: 1px solid #f1f5f9;
  margin: 20px 0;
}

.profile-details {
  display: flex;
  flex-direction: column;
  gap: 14px;
  margin-bottom: 22px;
}

.detail-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13.5px;
}

.detail-label {
  color: #64748b;
}

.detail-value {
  color: var(--color-primary, #172554);
  font-weight: 700;
}

.link-blue {
  color: var(--color-secondary, #2563eb);
}

.gold-text {
  color: #d97706;
}

.profile-actions {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 10px;
}

.btn-edit {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 11px 14px;
  border-radius: 11px;
  border: 1px solid #dbeafe;
  background: #eff6ff;
  color: var(--color-secondary, #2563eb);
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.2s ease;
}

.btn-edit:hover {
  background: #dbeafe;
}

.btn-logout {
  padding: 11px 14px;
  border-radius: 11px;
  border: 1px solid #fecdd3;
  background: #ffe4e6;
  color: var(--color-danger, #e11d48);
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.2s ease;
}

.btn-logout:hover {
  background: #fecdd3;
}

/* KOLOM KANAN */
.profile-main {
  display: flex;
  flex-direction: column;
  gap: 22px;
}

.hero-banner {
  background: linear-gradient(135deg, var(--color-primary, #172554) 0%, #1e3a8a 60%, #0284c7 100%);
  color: #ffffff;
  border-radius: 18px;
  padding: 28px 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  box-shadow: 0 8px 24px rgba(23, 37, 84, 0.14);
}

.hero-banner h1 {
  margin: 0 0 6px;
  font-size: 20px;
  font-weight: 800;
}

.hero-banner p {
  margin: 0;
  font-size: 13px;
  color: #cbd5e1;
  line-height: 1.5;
}

.banner-btn {
  background: var(--color-accent-alt, #0ea5e9);
  color: #ffffff;
  text-decoration: none;
  font-size: 13px;
  font-weight: 700;
  padding: 11px 18px;
  border-radius: 10px;
  white-space: nowrap;
  transition: background 0.2s ease, transform 0.15s ease;
}

.banner-btn:hover {
  background: var(--color-accent, #38bdf8);
  color: var(--color-primary, #172554);
  transform: translateY(-1px);
}

/* KARTU INFORMASI & EDIT */
.info-card {
  background: var(--color-surface, #ffffff);
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 24px 26px;
  box-shadow: 0 4px 16px rgba(23, 37, 84, 0.04);
}

.card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 14px;
}

.card-head h3 {
  margin: 0;
  font-size: 16px;
  color: var(--color-primary, #172554);
}

.code-badge {
  background: var(--color-primary, #172554);
  color: #ffffff;
  font-size: 12px;
  font-weight: 700;
  padding: 5px 12px;
  border-radius: 8px;
}

.status-pill,
.pill-small {
  background: #dbeafe;
  color: var(--color-secondary, #2563eb);
  font-size: 12px;
  font-weight: 700;
  padding: 5px 12px;
  border-radius: 999px;
}

.card-title {
  margin: 0 0 4px;
  font-size: 18px;
  font-weight: 800;
  color: var(--color-primary, #172554);
}

.card-sub {
  margin: 0 0 18px;
  font-size: 13px;
  color: #64748b;
}

.summary-box {
  background: var(--color-bg, #f8fafc);
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 18px;
}

.summary-line {
  display: flex;
  justify-content: space-between;
  font-size: 13.5px;
  color: #475569;
}

.summary-line strong {
  color: var(--color-primary, #172554);
}

.emerald-text {
  color: var(--color-success, #059669) !important;
}

.btn-outline-blue {
  display: block;
  width: 100%;
  text-align: center;
  padding: 12px;
  border-radius: 11px;
  border: 1px solid #bfdbfe;
  background: #ffffff;
  color: var(--color-secondary, #2563eb);
  font-size: 13.5px;
  font-weight: 700;
  text-decoration: none;
  box-sizing: border-box;
  transition: background 0.2s ease;
}

.btn-outline-blue:hover {
  background: #eff6ff;
}

/* FORM EDIT */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-bottom: 16px;
}

.form-group label {
  display: block;
  font-size: 12.5px;
  font-weight: 700;
  color: var(--color-primary, #172554);
  margin-bottom: 6px;
}

.form-group label small {
  font-weight: 400;
  color: #64748b;
}

.form-group input {
  width: 100%;
  padding: 10px 12px;
  border-radius: 9px;
  border: 1px solid #cbd5e1;
  font-size: 13.5px;
  box-sizing: border-box;
}

.form-group input:focus {
  outline: none;
  border-color: var(--color-secondary, #2563eb);
}

.feedback-box {
  padding: 10px 14px;
  border-radius: 9px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 14px;
}

.feedback-box.success {
  background: #d1fae5;
  color: var(--color-success, #059669);
}

.feedback-box.error {
  background: #ffe4e6;
  color: var(--color-danger, #e11d48);
}

.form-buttons {
  display: flex;
  gap: 10px;
}

.btn-save {
  background: var(--color-secondary, #2563eb);
  color: #ffffff;
  border: none;
  padding: 11px 20px;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
}

.btn-save:hover {
  background: var(--color-primary, #172554);
}

.btn-cancel {
  background: #f1f5f9;
  color: #475569;
  border: 1px solid #e2e8f0;
  padding: 11px 18px;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
}

@media (max-width: 920px) {
  .profile-layout {
    grid-template-columns: 1fr;
  }

  .hero-banner {
    flex-direction: column;
    align-items: flex-start;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>