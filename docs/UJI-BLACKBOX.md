# Uji Black-Box sesuai Modul (Slide 2-4)

Isi kolom Hasil setelah benar-benar dicoba. Jangan menandai "Valid" sebelum diuji.

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| 1 | Login 2 role | Login sebagai Admin, lalu Sales | Admin melihat menu Pengguna; Sales tidak | |
| 2 | Kelola akun Sales | Admin menambah akun Sales | Akun tersimpan dan bisa login | |
| 3 | Tambah customer | Isi form kontak | Status awal Prospect | |
| 4 | Tambah lead | Pilih kontak, isi lead | Status awal New | |
| 5 | Catat follow-up | Isi channel, ringkasan, jadwal berikutnya | Muncul di riwayat dan Follow Up Mendatang | |
| 6 | Ubah pipeline ke Won | Ubah status lead | Kontak menjadi Customer; Deal Won bertambah | |
| 7 | Ubah pipeline ke Lost tanpa alasan | Kosongkan alasan | Ditolak validasi | |
| 8 | Lead Lost sebagai riwayat | Buka daftar lead | Lead Lost tetap ada, tanpa tombol hapus | |
| 9 | Konsistensi status | Ubah kontak ber-lead Won menjadi Prospect | Ditolak validasi | |
| 10 | Hak akses | Sales membuka URL lead milik Sales lain | 403 | |
| 11 | Dashboard | Buka Dashboard | Total Customer, Total Lead, Deal Won, Sales Pipeline, Follow Up Mendatang | |
| 12 | Laporan | Pilih rentang tanggal | Rekap sesuai data | |
| 13 | Tampilan HP | Device Mode 360 px | Sidebar jadi drawer; halaman tidak melebar | |
