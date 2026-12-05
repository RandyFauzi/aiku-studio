# Atur Periode Payroll

Owner membuka **Payroll & Keuangan → Atur Periode**, memilih hari terakhir yang sudah selesai (WITA), lalu mengecek pratinjau dua rentang. Setelah alasan diisi dan perubahan disimpan, batas kalender baru berlaku di modul yang memakai resolver periode bersama.

Contoh: periode 16 November–15 Desember diakhiri pada 30 November. Periode berikutnya menjadi 1 Desember–15 Januari, lalu kembali ke 16 Januari–15 Februari. Periode berikutnya dapat disesuaikan lagi.

Penyesuaian tanggal tidak membuat slip, mengunci nominal, memindahkan rekaman, atau mengubah dokumen tersimpan. Awal periode dan tanggal akhir asli tetap tercatat pada riwayat. Rentang arsip yang bersinggungan, seperti 22 Oktober–21 November, tidak menghalangi penyimpanan batas baru. Jika pembayaran baru bertumpang tindih dengan pembayaran lama milik pekerja atau investor yang sama, selesaikan rekonsiliasi dokumennya terlebih dahulu.

Owner dapat mengedit atau membatalkan penyesuaian terakhir selama rentangnya masih berlaku dan belum dipakai dokumen payroll, bagi hasil, atau pola shift sendiri. Pembatalan menyimpan jejak audit dan mengembalikan batas yang berlaku sebelumnya. Siklus lama yang sudah memiliki snapshot final tetap terkunci.

Setelah menarik perubahan, jalankan **php artisan migrate --force** untuk membuat tabel **payroll_period_rules**. Migrasi tidak mengubah tanggal atau dokumen lama. Akses halaman mengikuti **AIKU_STUDIO_OWNER_EMAIL**.
