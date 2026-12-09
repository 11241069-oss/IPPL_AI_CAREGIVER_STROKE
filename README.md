#  AI Caregiver Assistant for Stroke Patients

**AI Caregiver Assistant** adalah platform berbasis web yang dirancang khusus untuk membantu *caregiver* (perawat/pendamping) dalam memantau, mencatat, dan menganalisis perkembangan pasien pasca-stroke. Dengan dukungan kecerdasan buatan (AI), aplikasi ini mempermudah pemantauan gejala harian, tanda-tanda vital, serta memberikan rekomendasi perawatan dan laporan perkembangan pasien secara terstruktur.

---

##  Fitur Utama

Sistem ini memiliki dua peran pengguna utama, yaitu **Caregiver** dan **Admin**, dengan fungsionalitas sebagai berikut:

###  Fitur untuk Caregiver
Caregiver dapat menggunakan aplikasi ini untuk manajemen dan pemantauan pasien sehari-hari:
- **Autentikasi & Keamanan Akun:** Registrasi akun baru, Login, Manajemen Profil, serta Reset Kata Sandi menggunakan pertanyaan keamanan.
- **Manajemen Data Pasien:** Menambah, memperbarui, dan menghapus data pasien pasca-stroke yang dirawat.
- **Pemantauan Kesehatan:**
  - Menginput dan memantau Data Vital Pasien.
  - Menginput Observasi Gejala Harian Pasien.
  - Menginput Skor Prognosis pemulihan.
- **Pencatatan Jurnal Harian:** Mengisi dan meninjau catatan jurnal harian terkait kondisi dan aktivitas pasien.
- **Riwayat & Grafik Progres:** Memantau riwayat kesehatan dan perkembangan pemulihan pasien dari waktu ke waktu.
- **Rekomendasi Perawatan AI:** Mendapatkan saran dan rekomendasi perawatan berbasis AI berdasarkan data kondisi dan observasi pasien.
- **Layanan VIP (Member Premium):**
  - **Upgrade VIP:** Aktivasi status member VIP melalui integrasi pembayaran *gateway*.
  - **Prioritas Konsultasi:** Akses pengajuan jadwal konsultasi prioritas untuk pasien.
  - **Laporan PDF:** Mengunduh rekap laporan data pasien dalam format PDF siap cetak.

###  Fitur untuk Admin
Admin memiliki dashboard khusus untuk pengelolaan sistem dan data master:
- **Dashboard Admin:** Ringkasan statistik pengguna, aktivitas sistem, dan data keseluruhan.
- **Manajemen Caregiver:** Mengelola daftar akun *caregiver* yang terdaftar pada platform.
- **Log Aktivitas Sistem:** Memantau riwayat aktivitas dan penggunaan fitur di dalam aplikasi.
- **Manajemen Data Master:** Mengelola data referensi/parameter medis yang digunakan dalam sistem.
- **Konfigurasi AI:** Mengatur parameter dan aturan dasar untuk modul rekomendasi AI.

###  Rencana Pengembangan Selanjutnya (*Upcoming*)
- **AI ChatBot Interaktif:** Fitur tanya-jawab *real-time* dengan AI ChatBot untuk konsultasi interpretasi gejala dan panduan perawatan harian.

---

##  Tampilan Antarmuka (Dashboard)

> *Tambahkan tangkapan layar (screenshot) aplikasi di sini dengan mengunggah gambar ke folder `screenshots/` lalu sesuaikan path di bawah ini:*

| Halaman Login & Dashboard | Laporan PDF & Fitur VIP |
| :---: | :---: |

---

## 💻 Teknologi yang Digunakan

- **Frontend:** Vue 3 (Composition API), Vue Router, Vite, HTML5, CSS3 (Responsive Design)
- **Backend:** PHP Native (REST API)
- **Database:** MySQL / MariaDB
- **Library & Integrasi:**
  - `html2pdf.js` (Generate & export laporan pasien ke format PDF)
  - Payment Gateway Integration (Simulasi transaksi upgrade akun VIP)
  - AI Recommendation Module (Analisis & saran perawatan pasien)
- **Deployment & Server:** InfinityFree (Production Hosting) & XAMPP (Local Development)

---

## 📂 Struktur Proyek

```text
IPPL_STROKE/
├── api/                  # Endpoint REST API backend (PHP & koneksi MySQL)
│   ├── auth.php          # Autentikasi, registrasi, & reset password
│   ├── pasien.php        # CRUD data pasien
│   ├── vip.php           # Pengecekan & aktivasi status VIP
│   └── ...
└── frontend/             # Aplikasi client-side (Vue 3 + Vite)
    ├── public/           # Aset statis publik
    └── src/
        ├── components/   # Komponen UI (Navbar, Sidebar, Footer)
        ├── router/       # Konfigurasi routing & proteksi akses (Caregiver/Admin)
        ├── views/        # Halaman fitur utama, VIP, dan dashboard Admin
        └── App.vue       # Root layout & transisi halaman
```

---

## ⚙️ Cara Menjalankan Secara Lokal

1. **Clone repositori ini:**
   ```bash
   git clone [https://github.com/username-kamu/IPPL_STROKE.git](https://github.com/username-kamu/IPPL_STROKE.git)
   ```
2. **Setup Backend & Database:**
   - Pindahkan folder proyek ke direktori `htdocs` (jika menggunakan XAMPP).
   - Aktifkan layanan **Apache** dan **MySQL** di XAMPP Control Panel.
   - Buat database baru melalui `phpMyAdmin`, lalu impor file `.sql` database proyek dan sesuaikan konfigurasi koneksi database di folder `api/`.
3. **Jalankan Frontend:**
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
4. Buka alamat lokal yang muncul di terminal (biasanya `http://localhost:5173`) melalui browser.
