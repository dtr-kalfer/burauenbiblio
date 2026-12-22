# BurauenBiblio 📚🌴

[![License](https://img.shields.io/badge/license-GPL-blue)](LICENSE)  
[![Third-Party Licenses](https://img.shields.io/badge/3rd_party_licenses-included-brightgreen)](CREDITS.md)  
[![DOI](https://zenodo.org/badge/979103491.svg)](https://doi.org/10.5281/zenodo.20351658)

[English](README.md) | **Bahasa Indonesia**

## Tentang Proyek

**BurauenBiblio** merupakan pengembangan turunan dari sistem manajemen perpustakaan **OpenBiblio** yang asli, dimodernisasi agar kompatibel dengan lingkungan PHP 8.3 serta disesuaikan dengan kebutuhan operasional perpustakaan kecil dan institusi pendidikan.

![BurauenBiblio system](./readme_assets/revised_burauenbiblio.webp)

Proyek ini berfokus pada peningkatan kemudahan pemeliharaan, keamanan, kompatibilitas, dan fungsionalitas dari basis kode OpenBiblio dengan tetap mempertahankan arsitekturnya yang ringan.

Nama proyek ini diambil untuk menghormati Burauen, Leyte, Filipina. BurauenBiblio dikelola sebagai inisiatif perangkat lunak sumber terbuka yang independen.

**Pengembang Asli OpenBiblio:**  
David Stevens, Joe Hagerty, Micah Stetson, dan Fred LaPlante.

Lihat [LICENSE](LICENSE) dan `copyright.html` untuk informasi atribusi proyek asli.

**Pengelola BurauenBiblio:** Ferdinand Tumulak

Lihat [CHANGELOG.md](CHANGELOG.md) untuk riwayat pengembangan dan informasi pembaruan versi.

---

## Status Proyek

BurauenBiblio saat ini digunakan secara aktif di **Burauen Community College (BCC)** untuk mendukung kegiatan katalogisasi perpustakaan, sirkulasi, pengelolaan koleksi, dan operasional internal perpustakaan.

![BurauenBiblio Work In Progress](./readme_assets/burauenbiblio_in_progress02.webp)

> **Penting – Versi Sebelumnya:** Versi-versi terdahulu tetap tersedia hanya untuk keperluan referensi historis dan pengembangan, serta tidak direkomendasikan untuk instalasi baru. Silakan unduh dan gunakan **rilis terbaru v5.0**.

Implementasi sistem di institusi tersebut saat ini mengelola ribuan rekaman bibliografi dan eksemplar buku fisik.

- [LibraryTechnology.org – Burauen Community College Library](https://librarytechnology.org/library/211849)
- [Direktori Perpustakaan Akademik Filipina](https://librarytechnology.org/libraries/search.pl?Country=Philippines&Type=Academic)

### Pengembangan dan Kompatibilitas

- Kompatibilitas dengan PHP 8.3.
- Modernisasi komponen PHP lama.
- Peningkatan operasi basis data dan keamanan aplikasi.
- Penyempurnaan antarmuka frontend yang ringan menggunakan HTMX.
- Pelaporan dan visualisasi interaktif melalui Chart.js.
- Pengembangan berkelanjutan terhadap alur kerja perpustakaan dan kemudahan pemeliharaan sistem.

**Catatan:** Antarmuka katalog publik (OPAC) sedang dipisahkan menjadi proyek independen.

Repositori khusus bernama **BurauenBiblio OPAC** direncanakan untuk dikembangkan dan akan mencakup fitur pencarian katalog publik.

- [BurauenBiblio OPAC](https://drjaypcabrera.burauen.cc)

*Segera hadir.*

---

## Fitur Utama

### 1. Katalogisasi dan Pengelolaan Bibliografi

- Pengelolaan rekaman bibliografi dan penyuntingan field MARC.
- Konfigurasi tag MARC yang dapat disesuaikan.
- Entri tag MARC yang kompatibel dengan kebutuhan di Filipina.
- Pembuatan katalog kartu dan pencetakan dalam format PDF.
- Pengelolaan koleksi dengan kebijakan peminjaman yang dapat dikonfigurasi.
- Tagged Items Cart untuk meninjau rekaman yang memerlukan perbaikan metadata atau pengendalian kualitas.
- Utilitas pengelolaan buku dan eksemplar.

### 2. Sirkulasi dan Operasional Perpustakaan

- Alur kerja peminjaman dan pengembalian buku.
- Pembuatan kode QR untuk buku dan anggota perpustakaan.
- Pencetakan kode QR secara massal untuk label buku dan identifikasi anggota.
- Booked Items Cart untuk mengelola permintaan reservasi.
- Pengelolaan kalender dengan hari operasional perpustakaan yang dapat dikonfigurasi.
- Biaya keterlambatan dan pembatasan peminjaman yang dapat disesuaikan.
- Pelacakan aktivitas penggunaan buku di dalam perpustakaan.
- Pencatatan kehadiran pengunjung perpustakaan.

### 3. Analitik dan Pelaporan Koleksi

Laporan dan visualisasi interaktif yang didukung oleh Chart.js.

- Analitik pertumbuhan koleksi.
- Laporan sirkulasi bulanan.
- Pelaporan buku dan item yang hilang.
- Statistik Dewey Decimal Classification (DDC).
- Ringkasan kepemilikan koleksi berdasarkan tahun hak cipta.
- Buku yang paling sering dipinjam dan paling banyak dilihat.
- Aktivitas penggunaan buku di dalam perpustakaan setiap hari.
- Statistik kehadiran pengunjung perpustakaan.

Laporan tertentu mendukung ekspor dalam format CSV dan JSON untuk keperluan analisis lebih lanjut serta integrasi dengan layanan lain.

### 4. Perangkat Dewey Decimal Classification (DDC)

- Pemetaan klasifikasi DDC secara otomatis.
- Analisis klasifikasi subjek hingga tiga tingkatan.
- Distribusi koleksi berdasarkan kategori DDC.
- Ringkasan kepemilikan koleksi berdasarkan tahun hak cipta.
- Ekspor seluruh dataset koleksi dalam format CSV dan JSON.

Perangkat ini mendukung evaluasi koleksi, perencanaan pengadaan, dan pelaporan institusional.

> DDC category descriptions are adapted from [Wikipedia](https://en.wikipedia.org/wiki/List_of_Dewey_Decimal_classes) under the [CC BY-SA 4.0 License](https://creativecommons.org/licenses/by-sa/4.0/)

### 5. Interoperabilitas Metadata

![BurauenBiblio Metadata Retrieval Setup](./readme_assets/online_metadata_retrieval.webp)

BurauenBiblio mendukung pengambilan metadata bibliografi eksternal melalui:

- **SRU (Search/Retrieve via URL)** menggunakan MARCXML.
- **Z39.50** melalui ekstensi PHP/YAZ.
- Penyedia SRU yang dapat dikonfigurasi, termasuk endpoint, versi, skema rekaman, indeks CQL, dan pengaturan permintaan.

Sistem menentukan protokol pengambilan metadata yang sesuai berdasarkan konfigurasi penyedia.

Dokumentasi tambahan:

- [Cara Menambahkan Penyedia SRU](How%20to%20add%20SRU%20providers.md)
- [Instalasi YAZ di BurauenBiblio](how%20to%20install%20yaz%20into%20burauenbiblio%20container.md)
- [BurauenBiblio on XERJ Corpus Hub](https://hub.xerj.org/corpus/dtr-kalfer--burauenbiblio)

### 6. Utilitas Administratif

- Pemeriksaan thumbnail dan identifikasi gambar yang hilang.
- Pembersihan rekaman bibliografi yang tidak memiliki keterkaitan (orphaned records).
- Database Migration Manager untuk menerapkan pembaruan skema basis data.
- Pengaturan koleksi perpustakaan yang dapat disesuaikan.
- Pengelolaan tugas internal dan kalender.

Database Migration Manager mendukung proses peningkatan versi basis data OpenBiblio yang sudah ada. Selalu lakukan pengujian migrasi menggunakan cadangan basis data atau lingkungan staging sebelum menerapkannya pada sistem produksi.

---

## Peningkatan Keamanan dan Aplikasi

Keamanan dan kemudahan pemeliharaan merupakan prioritas berkelanjutan dalam proses modernisasi BurauenBiblio.

Pekerjaan pengembangan terbaru mencakup peningkatan keamanan pada tingkat aplikasi serta penanganan konfigurasi sensitif dan data pengguna.

### Keamanan Basis Data

- Peningkatan penanganan kueri SQL dan mitigasi SQL injection.
- Penggunaan operasi basis data dengan parameter (*parameterized queries*) yang lebih luas.
- Peningkatan penanganan input basis data dan permintaan aplikasi.

### Autentikasi dan Pengelolaan Kata Sandi

- Peningkatan metode hashing kata sandi dan penanganan yang berkaitan dengan autentikasi.
- Perhatian berkelanjutan terhadap pengelolaan kredensial yang aman dan kontrol akses aplikasi.

### Konfigurasi Berbasis Environment

- Dukungan penggunaan environment variables untuk memisahkan konfigurasi aplikasi dari kode sumber.
- Mengurangi ketergantungan terhadap pengaturan operasional yang ditulis langsung di dalam kode (*hardcoded settings*).
- Pemisahan konfigurasi lingkungan pengembangan dan produksi yang lebih baik.

### Penyimpanan Foto Terpusat

Lokasi penyimpanan foto dipusatkan melalui konstanta konfigurasi global `OBIB_UPLOAD_DIR`.

Hal ini menyediakan lokasi yang konsisten untuk gambar bibliografi yang diunggah serta memungkinkan direktori penyimpanan dikonfigurasi secara terpisah dari kode aplikasi.

### Pengelolaan Cache Foto dan Penanganan Respons

Peningkatan pada alur kerja foto bibliografi mencakup:

- Penggunaan nama file berbasis timestamp untuk *cache-busting*, dengan menggabungkan nama file asli dan Unix timestamp.
- Peningkatan penanganan respons thumbnail setelah penambahan atau pembaruan foto.
- Konsistensi yang lebih baik antara file gambar yang diperbarui dan referensi thumbnail terkait.
- Pertimbangan kompatibilitas dengan rekaman foto yang sudah ada sebelumnya.

Masalah sebelumnya yang berkaitan dengan proses unggah dan pembaruan foto juga telah diperbaiki.

Pada `catalog/catalogServer.php`, operasi `addNewPhoto` dan `updatePhoto` sebelumnya menghasilkan respons JSON tambahan dari operasi penghapusan sebelum mengembalikan data gambar yang sebenarnya. Hal ini menyebabkan respons JSON menjadi tidak valid dan menimbulkan perilaku frontend yang tidak konsisten.

Penanganan respons tersebut telah diperbaiki agar hanya mengembalikan data gambar yang diharapkan dalam format JSON yang valid.

### Tinjauan Keamanan

Perubahan pengembangan terbaru yang berfokus pada keamanan telah melalui proses peninjauan kode berbantuan AI menggunakan dua agen independen. Kedua peninjauan tersebut memberikan hasil penilaian keamanan yang positif.

Peninjauan ini merupakan bagian dari proses validasi pengembangan dan tidak boleh dianggap sebagai sertifikasi keamanan formal ataupun jaminan bahwa aplikasi sepenuhnya bebas dari kerentanan.

Peningkatan keamanan dan peninjauan kode tetap menjadi aktivitas yang berkelanjutan.

---

## Arah Pengembangan Proyek

BurauenBiblio merupakan upaya berkelanjutan untuk memodernisasi dan memelihara basis kode OpenBiblio yang asli.

Prioritas pengembangan meliputi:

- Meningkatkan keamanan dan keandalan aplikasi.
- Melakukan refactoring terhadap komponen PHP lama agar lebih mudah dipelihara.
- Memperkuat operasi basis data dan penanganan data.
- Meningkatkan alur kerja perpustakaan dan perangkat administratif.
- Mempertahankan kompatibilitas dengan lingkungan PHP modern.
- Mendukung interoperabilitas dengan layanan metadata perpustakaan eksternal.
- Meningkatkan dokumentasi dan praktik penerapan sistem (*deployment*).

Proyek ini tetap mengutamakan teknologi yang ringan dan solusi praktis yang sesuai untuk perpustakaan kecil dan institusi pendidikan, tanpa menambahkan kompleksitas framework frontend yang tidak diperlukan.

---

## Instalasi

Silakan merujuk pada dokumentasi berikut:

📦 [Panduan Instalasi](how_to_install.md)

📌 [Catatan Teknis](TECHNICAL_NOTE.md)

Sebelum memasang atau meningkatkan versi instalasi OpenBiblio yang sudah ada, pastikan Anda telah memiliki cadangan lengkap basis data dan aplikasi.

Lakukan pengujian migrasi basis data dan perubahan aplikasi di lingkungan terpisah sebelum menerapkannya pada sistem produksi.

---

## Atribusi

BurauenBiblio menggunakan beberapa pustaka dan sumber daya perangkat lunak sumber terbuka:

| Pustaka / Sumber Daya | Kegunaan | Lisensi |
|---|---|---|
| phpqrcode | Pembuatan kode QR | LGPL |
| DejaVu Sans Mono | Font untuk label numerik | SIL OFL 1.1 |
| HTMX | Antarmuka dinamis berbasis server | MIT |
| Chart.js | Visualisasi data | MIT |
| jsCalendar | Antarmuka kalender | MIT |
| FPDF | Pembuatan dokumen PDF | Permissive |

Lihat [CREDITS.md](CREDITS.md) dan direktori `LICENSES/` untuk informasi atribusi dan lisensi tambahan.

---

### Pembaruan Pengembangan Mendatang

BurauenBiblio saat ini sedang menjalani serangkaian peningkatan dan penyempurnaan kode. Perubahan akan diintegrasikan secara bertahap ke dalam repositori yang sudah ada seiring dengan berlangsungnya proses pengembangan, pengujian, dan peninjauan.

Pembaruan mendatang akan mencakup peningkatan keamanan, modernisasi kode, kemudahan pemeliharaan, serta penyempurnaan alur kerja perpustakaan yang sudah ada. Informasi lebih lanjut akan didokumentasikan dalam catatan rilis dan changelog terkait.

**Silakan kunjungi kembali repositori ini setelah versi terbaru resmi dirilis. Terima kasih atas kesabaran Anda!**

## Kontribusi dan Dukungan Proyek

BurauenBiblio merupakan inisiatif modernisasi perangkat lunak sumber terbuka yang independen dan dikembangkan berdasarkan sistem OpenBiblio asli.

Saran, laporan bug, dan kontribusi kode sangat diterima.

Jika Anda merasa proyek ini bermanfaat, pertimbangkan untuk mendukung pengembangan berkelanjutannya melalui:

- Melaporkan bug dan masalah teknis yang dapat direproduksi.
- Memberikan saran untuk peningkatan alur kerja perpustakaan.
- Meninjau dan menyempurnakan dokumentasi.
- Berkontribusi melalui peningkatan kode dan perbaikan masalah.

Untuk masalah yang berkaitan dengan keamanan, hindari mengungkapkan kerentanan yang berpotensi dieksploitasi melalui diskusi issue publik. Gunakan saluran pelaporan kerentanan privat yang telah disediakan oleh repositori apabila tersedia.

---

**BurauenBiblio**  
*Memodernisasi sistem perpustakaan sumber terbuka untuk penggunaan institusional yang praktis.*