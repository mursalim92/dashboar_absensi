# Rencana Tindak Lanjut — Audit Logika & Kepatuhan HRD
Berdasarkan `analisis_logic_dan_kepatuhan_hrd.md`, per 2026-07-16.

| No | Kategori | Temuan | Keputusan | Prioritas | Syarat Sebelum Eksekusi |
|----|----------|--------|-----------|-----------|--------------------------|
| 1 | Security | Password plaintext (auth.php, users.php) | Setuju diperbaiki | Tinggi | Ganti fitur "lihat password" supervisor → jadi fitur "reset password". Perlu keputusan produk dulu, bukan cuma hash. |
| 2 | Performance | N+1 query saat import SP (pelanggaran_api.php) | **Selesai** | Tinggi | Batch pre-fetch no_surat + kombinasi nik/tanggal/level sebelum loop (check_import & import). Partial-insert dipertahankan. |
| 3 | Legal/CT | Grace period 3 bulan periode lama (Task #6) | **Selesai** | Tinggi | api.php: baris "grace" (periode lalu) ditampilkan terpisah dari baris "berjalan". sisa-cuti.php diupdate (badge, ringkasan, export). |
| 4 | Legal/CT | Akrual bulanan, bukan jatah flat (Task #7) | **Selesai** | Tinggi | jatah periode berjalan = min(bulan sejak anniversary, jatah maksimal). Sekalian ganti masaBulan ke DateInterval (presisi kalender). |
| 5 | Performance | N+1 query cek sisa cuti massal (api.php) | **Selesai** | Sedang | Query CT per-nik dalam loop diganti 1 query batch (WHERE nik IN (...)), dikelompokkan di PHP. |
| 6 | Legal/Pesangon | Komponen UPH 15% perumahan otomatis (pesangon.php) | Ditunda | Menunggu konfirmasi | Cek dulu isi PP/PKB perusahaan — kalau PP mewajibkan komponen ini, jangan dihapus, cukup dibuat toggle. |
| 7 | Legal/Pesangon | Pembulatan ≥15 hari = 1 bulan (pesangon.php) | Ditunda | Menunggu konfirmasi | Klarifikasi ke HRD: angka ini dipakai final di surat PHK atau cuma estimasi sebelum review manual? |
| 8 | Security | RBAC granular (pisah role Payroll/IR/Ops) | Ditunda | Rendah | Cek dulu jumlah akun supervisor aktif — kalau cuma segelintir, mungkin belum perlu. |
| 9 | Stabilitas DB | ALTER TABLE dijalankan tiap request (pelanggaran_api.php) | Setuju, prioritas diturunkan | Sedang | Pindahkan ke file migrasi terpisah — technical debt cleanup, bukan mendesak di skala akses saat ini. |

Catatan: tabel ini rencana, belum ada eksekusi kode.
