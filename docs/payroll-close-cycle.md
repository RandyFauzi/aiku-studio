# Tutup buku periode payroll lebih awal

Fitur tersedia di **Payroll → Tutup buku periode berjalan** untuk admin aktif yang emailnya sama dengan **AIKU_STUDIO_OWNER_EMAIL**.

1. Pilih hari terakhir yang dihitung. Tanggal harus berada dalam periode berjalan, sudah selesai dalam zona WITA, dan sebelum akhir yang berlaku.
2. Klik **Lihat Pratinjau** untuk memeriksa nominal per pekerja, rentang berikutnya, dan rekaman tanpa pemilik.
3. Isi alasan dan klik **Konfirmasi & Tutup Buku**. Jika data berubah setelah pratinjau, hitung ulang pratinjau sebelum mengonfirmasi.

Jika siklus 16 November–15 Desember ditutup pada 12 Desember, periode baru menjadi 13 Desember–15 Januari. Siklus berikutnya kembali ke 16 Januari–15 Februari. Periode pengganti juga dapat ditutup lebih awal lagi.

Penutupan menyimpan batas periode, operator, alasan, rekap investor, dan slip terkunci dalam satu transaksi. Rekap dan slip yang sudah ditutup tidak berubah saat QC atau penugasan diperbarui. Status bayar tetap terpisah. Selisih QC atau penugasan rekaman yang menyusul dapat diambil dari **Saldo Tambahan** pada slip periode berikutnya. Perpindahan pemilik rekaman yang sudah masuk nominal terkunci, pengurangan QC, dan penyesuaian bagi hasil investor perlu direkonsiliasi manual.

Jika sudah ada slip, status pembayaran, atau catatan bagi hasil yang bertumpang tindih dengan rentang yang akan dibagi, fitur menolak penutupan dan menampilkan periodenya. Tinjau dokumen tersebut sebelum melanjutkan. Sistem tidak memindahkan atau menghapus dokumen secara otomatis.

Payroll, portal kontributor, target studio, jadwal, rekap investor, dan MCP memakai resolver periode yang sama. Pola shift yang sudah disimpan diwarisi sesuai tanggal hingga pengaturan khusus siklus baru ditetapkan. Data sebelum fitur ini aktif tetap menggunakan rentang dan label historisnya.

Saat menyiapkan rilis produksi, jalankan migrasi **2026_12_05_000001_create_payroll_cycles** melalui **php artisan migrate --force** dan pastikan email owner sudah dikonfigurasi. Migrasi tidak menutup periode apa pun.
