<template>
  <footer class="app-footer">
    <div class="footer-container">
      <div class="footer-grid">
        <!-- Kolom 1: Logo, Brand & Deskripsi -->
        <div class="footer-col footer-brand">
          <div class="brand-header">
            <div class="brand-badge">
              <img src="/logo aplikasi.png" alt="Logo AI Caregiver Assistant" />
            </div>
            <h3>AI Caregiver <span>Assistant</span></h3>
          </div>
          <p class="brand-desc">
            Your companion in everyday stroke caregiving. Mendampingi pemulihan dan perawatan harian pasien stroke dengan pemantauan cerdas serta dukungan 24/7.
          </p>
        </div>

        <!-- Kolom 2: Navigasi Cepat (2 Kolom Kiri & Kanan) -->
        <div class="footer-col">
          <h4>Navigasi Cepat</h4>
          <ul class="footer-links">
            <li><router-link to="/dashboard">Dashboard</router-link></li>
            <li><router-link to="/patients">Data Pasien</router-link></li>
            <li><router-link to="/observations">Observasi</router-link></li>
            <li><router-link to="/recommendations">Interpretasi &amp; Rekomendasi</router-link></li>
            <li><router-link to="/journals">Jurnal Harian</router-link></li>
            <li><router-link to="/progress">Progres Pemulihan</router-link></li>
            <li><router-link to="/consultation">Prioritas Konsultasi</router-link></li>
            <li><router-link to="/report">Laporan PDF</router-link></li>
            <li><router-link to="/premium" class="vip-link">Upgrade VIP</router-link></li>
          </ul>
        </div>

        <!-- Kolom 3: Jam Layanan & Lokasi -->
        <div class="footer-col">
          <h4>Jam Layanan &amp; Lokasi</h4>
          <ul class="footer-info">
            <li>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
              </svg>
              <span>Pemantauan AI: 24/7 (Setiap Hari)</span>
            </li>
            <li>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
              </svg>
              <span>Dukungan Caregiver: 08.00 - 21.00 WITA</span>
            </li>
            <li>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10z"
                />
                <circle cx="12" cy="11" r="2.5" />
              </svg>
              <span>Prototype Akademik • Stroke Care Support, Balikpapan</span>
            </li>
          </ul>
        </div>
      </div>

      <!-- Baris Bawah: Copyright & Sosial Media -->
      <div class="footer-bottom">
        <p>© {{ currentYear }} AI Caregiver Assistant. Seluruh hak cipta dilindungi.</p>

        <div class="social-links" aria-label="Sosial Media">
          <a
            href="https://www.instagram.com/j.m/"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Instagram Jimin"
            title="Instagram Jimin (@j.m)"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="3" width="18" height="18" rx="5" />
              <circle cx="12" cy="12" r="4" />
              <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
            </svg>
          </a>
          <a
            href="https://www.tiktok.com/@bts_official_bighit"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="TikTok BTS"
            title="TikTok BTS (@bts_official_bighit)"
          >
            <svg viewBox="0 0 24 24" fill="currentColor">
              <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z" />
            </svg>
          </a>
          <a
            href="https://www.youtube.com/@BTS"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="YouTube BTS"
            title="YouTube BTS (BANGTANTV)"
          >
            <svg viewBox="0 0 24 24" fill="currentColor">
              <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
            </svg>
          </a>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup>
const currentYear = new Date().getFullYear()
</script>

<style scoped>
.app-footer {
  width: 100%;
  background: var(--color-bg, #f8fafc);
  color: #475569;
  border-top: 1px solid #e2e8f0;
  margin-top: auto;
  padding: 44px 36px 22px;
  box-sizing: border-box;
  text-align: left;
}

.footer-container {
  max-width: 1320px;
  margin: 0 auto;
}

.footer-grid {
  display: grid;
  grid-template-columns: 1.2fr 1.4fr 1.15fr;
  gap: 32px;
  padding-bottom: 34px;
}

/* Kolom 1: Brand */
.brand-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 14px;
}

.brand-badge {
  width: 38px;
  height: 38px;
  padding: 5px;
  border-radius: 9px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-sizing: border-box;
}

.brand-badge img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.footer-brand h3 {
  color: var(--color-primary, #172554);
  font-size: 19px;
  font-weight: 700;
  margin: 0;
  letter-spacing: -0.2px;
}

.footer-brand h3 span {
  color: var(--color-secondary, #2563eb);
}

.brand-desc {
  color: #475569;
  font-size: 13px;
  line-height: 1.65;
  margin: 0;
  max-width: 340px;
}

/* Judul Kolom 2 & 3 */
.footer-col h4 {
  color: var(--color-primary, #172554);
  font-size: 14.5px;
  font-weight: 700;
  margin: 0 0 14px;
}

/* Kolom 2: Navigasi Cepat (2 Kolom Kiri & Kanan) */
.footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  grid-auto-flow: column;
  grid-template-rows: repeat(5, auto);
  gap: 9px 24px;
}

.footer-links a {
  color: #475569;
  text-decoration: none;
  font-size: 13px;
  transition: color 0.2s ease;
}

.footer-links a:hover,
.footer-links a.router-link-active {
  color: var(--color-secondary, #2563eb);
  font-weight: 600;
}

.footer-links a.vip-link {
  color: #d97706;
  font-weight: 600;
}

.footer-links a.vip-link:hover,
.footer-links a.vip-link.router-link-active {
  color: #b45309;
}

/* Kolom 3: Jam Layanan & Lokasi */
.footer-info {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 11px;
}

.footer-info li {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  font-size: 13px;
  color: #475569;
  line-height: 1.5;
}

.footer-info svg {
  width: 15px;
  height: 15px;
  color: var(--color-secondary, #2563eb);
  flex-shrink: 0;
  margin-top: 2px;
}

/* Baris Bawah */
.footer-bottom {
  border-top: 1px solid #e2e8f0;
  padding-top: 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

.footer-bottom p {
  color: #64748b;
  font-size: 12px;
  margin: 0;
}

.social-links {
  display: flex;
  align-items: center;
  gap: 14px;
}

.social-links a {
  color: #475569;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s ease, transform 0.2s ease;
}

.social-links a:hover {
  color: var(--color-secondary, #2563eb);
  transform: translateY(-2px);
}

.social-links svg {
  width: 17px;
  height: 17px;
}

/* Responsif Tablet & HP */
@media (max-width: 960px) {
  .footer-grid {
    grid-template-columns: 1fr 1fr;
    gap: 28px;
  }

  .footer-brand {
    grid-column: 1 / -1;
  }
}

@media (max-width: 600px) {
  .app-footer {
    padding: 32px 20px 18px;
  }

  .footer-grid {
    grid-template-columns: 1fr;
    gap: 24px;
  }

  .footer-links {
    grid-auto-flow: row;
    grid-template-rows: auto;
    grid-template-columns: 1fr;
  }

  .footer-bottom {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>