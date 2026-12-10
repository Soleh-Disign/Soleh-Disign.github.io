# Portofolio Web Laravel — Tema Gelap & Ice Blue

Portofolio web interaktif berbasis **Laravel** dengan tampilan modern **Dark & Ice Blue**, responsif di semua ukuran perangkat (Mobile, Tablet, Desktop), serta mendukung input multi-foto bukti project dan preview detail interaktif.

## Fitur Utama
- **Desain Modern Dark & Ice Blue**: Glassmorphism, aksen Ice Blue (`#7dd3fc` / `#38bdf8`), animasi halus, dan layout responsif di semua device.
- **Card Input Foto Bukti Project**: Klik atau drag-and-drop satu/banyak foto dokumentasi project langsung ke card input, lengkapi judul project, periode pengerjaan, peran/bagian Anda (contoh: `Scrum Master`), penjelasan singkat, dan tools.
- **Interactive Card Preview Modal**: Klik card project untuk membuka preview lengkap berisi galeri foto bukti (navigasi panah, keyboard `←`/`→`, thumbnail strip), judul project, periode project, bagian/peran Anda, dan penjelasan singkat.
- **Filter Peran & Pencarian Real-Time**: Filter otomatis berdasarkan peran project dan pencarian kata kunci.
- **Siap Publikasi ke GitHub Pages (`Soleh-Disign.github.io`)**: Setiap perubahan di Laravel otomatis disinkronkan ke `database/data/portfolio.json`, plus tersedia perintah `php artisan portfolio:export` dan workflow GitHub Actions.

---

## Cara Menjalankan di Lokal (Laravel)
```powershell
php artisan migrate --seed
php artisan serve
```
Buka `http://127.0.0.1:8000` di browser untuk mengelola profil dan menambahkan foto bukti project baru.

---

## Cara Upload ke GitHub & Publish ke Domain Utama (`https://soleh-disign.github.io`)

> **Catatan Penting:** GitHub Pages hanya menjalankan file statis (`HTML/CSS/JS`), bukan server PHP. Proyek ini sudah dilengkapi exporter statis Laravel + GitHub Actions agar seluruh data dan foto bukti project tampil di GitHub Pages.

### Langkah 1 — Export Versi Statis (Opsional untuk folder `docs/`)
Klik tombol **Export GitHub Pages** pada navbar aplikasi Laravel, atau jalankan:
```powershell
php artisan portfolio:export
```

### Langkah 2 — Push ke Repository GitHub Anda
Jika belum dihubungkan ke GitHub:
```powershell
git init -b main
git remote add origin https://github.com/Soleh-Disign/Soleh-Disign.github.io.git
git add .
git commit -m "Deploy Laravel portfolio"
git push -u origin main
```

### Langkah 3 — Aktifkan GitHub Pages di Pengaturan Repository
1. Buka repository `https://github.com/Soleh-Disign/Soleh-Disign.github.io` di browser.
2. Masuk ke **Settings -> Pages**.
3. Pada **Source**, pilih **GitHub Actions** (workflow `.github/workflows/deploy-pages.yml` sudah siap otomatis membangun & mempublikasikan ke `https://soleh-disign.github.io/` setiap kali Anda `git push`).
   - *Alternatif*: Jika memilih **Deploy from a branch**, pilih branch `main` dan folder `/docs`.
