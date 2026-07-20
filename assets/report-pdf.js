/* ======================================================================
   Export Laporan PDF — Dashboard Absensi (PT JHONLIN BARATAMA)
   Laporan sesuai filter aktif: Top 10 Absensi Kurang Ideal, List Alfa &
   Terlambat (tabel di atas), lalu grafik Keterlambatan, Top 10 Karyawan
   Lembur, dan Tren Waktu (di bagian bawah).
   Orientasi landscape supaya kolom nama/departemen/lokasi tidak terlalu
   sempit saat digabung dengan kolom teks panjang (jenis keterlambatan,
   daftar tanggal).
   Hanya bisa dipicu oleh Supervisor (tombol disembunyikan di server utk
   role lain — lihat index.php).
   ====================================================================== */

/* Grup grafik untuk laporan — id canvas harus sudah ter-render di
   objek `charts` (lihat assets/dashboard.js) sebelum fungsi ini jalan. */
const PDF_CHART_GROUPS = [
  {
    label: 'Keterlambatan',
    charts: [
      { id: 'c_telat', title: 'Status Keterlambatan' },
    ],
  },
  {
    label: 'Top 10 Karyawan Lembur',
    charts: [
      { id: 'c_top_lembur', title: 'Top 10 Karyawan Jam Lembur' },
    ],
  },
  {
    label: 'Tren Waktu',
    charts: [
      { id: 'c_trend_hadir', title: 'Tren Kehadiran Harian (%)' },
      { id: 'c_trend_absen', title: 'Tren Mangkir / Sakit / Cuti Harian' },
      { id: 'c_tgl_ke', title: 'Kehadiran per Tanggal Kalender' },
    ],
  },
];

const PDF_BRAND = [79, 70, 229];   // indigo, senada dengan --pri
const PDF_MARGIN = 12;
const PDF_PAGE_W = 297;             // A4 landscape, mm
const PDF_PAGE_H = 210;

function pdfNum(n) { return Number(n || 0).toLocaleString('id-ID'); }

/* Muat gambar sebagai data URL (untuk logo) — gagal diam2 kalau tak ada. */
function loadImageAsDataURL(url) {
  return new Promise(resolve => {
    fetch(url).then(r => {
      if (!r.ok) throw new Error('no logo');
      return r.blob();
    }).then(blob => {
      const fr = new FileReader();
      fr.onload = () => resolve(fr.result);
      fr.onerror = () => resolve(null);
      fr.readAsDataURL(blob);
    }).catch(() => resolve(null));
  });
}

/* Info filter aktif dalam bentuk teks siap-tampil. */
function pdfFilterSummary() {
  const from = $('f-from').value;
  const to = $('f-to').value;
  const dept = $('f-dept').value;
  const lokasi = $('f-lokasi').value;
  const shift = $('f-shift').value;
  return {
    periode: (from && to) ? `${fmtTgl(from)}  s/d  ${fmtTgl(to)}` : 'Seluruh periode data',
    dept: dept || 'Semua Departemen',
    lokasi: lokasi || 'Semua Lokasi',
    shift: shift || 'Semua Shift',
    from, to,
  };
}

/* Pita judul kecil di setiap halaman lanjutan. */
function pdfDrawContinuationBand(doc) {
  doc.setFillColor(...PDF_BRAND);
  doc.rect(0, 0, PDF_PAGE_W, 10, 'F');
  doc.setTextColor(255, 255, 255);
  doc.setFontSize(9);
  doc.setFont(undefined, 'bold');
  doc.text('PT JHONLIN BARATAMA - Laporan Absensi Karyawan', PDF_MARGIN, 6.5);
  doc.setTextColor(30, 30, 30);
}

/* Pastikan ada cukup ruang; kalau tidak, buat halaman baru + pita judul. */
function pdfEnsureSpace(doc, y, needed) {
  if (y + needed > PDF_PAGE_H - 16) {
    doc.addPage();
    pdfDrawContinuationBand(doc);
    return 16;
  }
  return y;
}

/* Footer nomor halaman di semua halaman, dipanggil di akhir. */
function pdfDrawFooters(doc) {
  const total = doc.getNumberOfPages();
  for (let i = 1; i <= total; i++) {
    doc.setPage(i);
    doc.setFontSize(8);
    doc.setTextColor(140, 140, 140);
    doc.text('Created by Mursalim AK - Supervisor HR Operation', PDF_MARGIN, PDF_PAGE_H - 8);
    doc.text(`Halaman ${i} / ${total}`, PDF_PAGE_W - PDF_MARGIN, PDF_PAGE_H - 8, { align: 'right' });
    doc.setTextColor(30, 30, 30);
  }
}

async function generatePDFReport() {
  const btn = $('btn-export-pdf');
  const original = btn ? btn.innerHTML : '';
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyusun PDF...'; }
  loader.classList.remove('hidden');

  try {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });

    const filt = pdfFilterSummary();
    const now = new Date();
    const generatedAt = now.toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' });
    const generatedBy = (window.CURRENT_USER && (window.CURRENT_USER.nama)) || '-';

    /* ── Ambil semua data yang dibutuhkan sesuai filter aktif ── */
    const [terburuk, alfa, telat, logo] = await Promise.all([
      api('top_absensi_terburuk'),
      api('list_alfa'),
      api('list_telat'),
      loadImageAsDataURL('assets/logo.png'),
    ]);

    /* ══════════════════════ HALAMAN 1 — HEADER ══════════════════════ */
    doc.setFillColor(...PDF_BRAND);
    doc.rect(0, 0, PDF_PAGE_W, 26, 'F');
    if (logo) {
      try { doc.addImage(logo, 'PNG', PDF_MARGIN, 4, 18, 18); } catch (e) { }
    }
    const titleX = logo ? PDF_MARGIN + 24 : PDF_MARGIN;
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(15);
    doc.setFont(undefined, 'bold');
    doc.text('PT JHONLIN BARATAMA', titleX, 11);
    doc.setFontSize(10);
    doc.setFont(undefined, 'normal');
    doc.text('Laporan Absensi Karyawan - Untuk Manajemen', titleX, 17);
    doc.setFontSize(8);
    doc.text(`Dibuat: ${generatedAt}  |  Oleh: ${generatedBy}`, titleX, 22);
    doc.setTextColor(30, 30, 30);

    let y = 32;

    /* Kotak info filter aktif */
    doc.setDrawColor(220, 220, 220);
    doc.setFillColor(247, 247, 252);
    doc.roundedRect(PDF_MARGIN, y, PDF_PAGE_W - PDF_MARGIN * 2, 16, 2, 2, 'FD');
    doc.setFontSize(9);
    doc.setFont(undefined, 'bold');
    doc.text('Filter Aktif', PDF_MARGIN + 4, y + 5.5);
    doc.setFont(undefined, 'normal');
    doc.text(`Periode: ${filt.periode}`, PDF_MARGIN + 4, y + 11);
    doc.text(`Departemen: ${filt.dept}   |   Lokasi: ${filt.lokasi}   |   Shift: ${filt.shift}`, PDF_MARGIN + 110, y + 11);
    y += 22;

    /* ══════════════════════ TABEL — TOP 10 ABSENSI KURANG IDEAL ══════════════════════ */
    doc.setFontSize(11);
    doc.setFont(undefined, 'bold');
    doc.text('Top 10 Absensi Kurang Ideal', PDF_MARGIN, y);
    y += 4;
    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 1.8, overflow: 'linebreak' },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },  // #
        1: { cellWidth: 48 },                    // Nama
        2: { cellWidth: 24 },                    // NIK
        3: { cellWidth: 38 },                    // Departemen
        4: { cellWidth: 30 },                    // Lokasi
        5: { cellWidth: 16, halign: 'center' },  // Alfa
        6: { cellWidth: 16, halign: 'center' },  // Ijin
        7: { cellWidth: 20, halign: 'center' },  // Terlambat
        8: { cellWidth: 16, halign: 'center' },  // Sakit
      },
      head: [['#', 'Nama', 'NIK', 'Departemen', 'Lokasi', 'Alfa', 'Ijin', 'Terlambat', 'Sakit']],
      body: (terburuk || []).map((r, i) => [
        i + 1, r.nama ?? '-', r.nik, r.departemen ?? '-', r.lokasi ?? '-',
        r.alfa ?? 0, r.ijin ?? 0, r.terlambat ?? 0, r.sakit ?? 0,
      ]),
    });
    y = doc.lastAutoTable.finalY + 8;

    /* ══════════════════════ TABEL — LIST ALFA ══════════════════════ */
    y = pdfEnsureSpace(doc, y, 40);
    doc.setFontSize(11);
    doc.setFont(undefined, 'bold');
    doc.text(`List Karyawan Alfa / Mangkir (${(alfa || []).length} karyawan)`, PDF_MARGIN, y);
    y += 4;
    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 1.8, overflow: 'linebreak' },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },  // #
        1: { cellWidth: 45 },                    // Nama
        2: { cellWidth: 24 },                    // NIK
        3: { cellWidth: 40 },                    // Departemen
        4: { cellWidth: 32 },                    // Lokasi
        5: { cellWidth: 20, halign: 'center' },  // Jml Hari
        6: { cellWidth: 100 },                   // Tanggal
      },
      head: [['#', 'Nama', 'NIK', 'Departemen', 'Lokasi', 'Jml Hari', 'Tanggal']],
      body: (alfa || []).map((r, i) => [
        i + 1, r.nama ?? '-', r.nik, r.departemen ?? '-', r.lokasi ?? '-',
        r.jumlah, fmtTglList(r.tanggal_list),
      ]),
    });
    if (!alfa || alfa.length === 0) {
      doc.setFontSize(9);
      doc.setFont(undefined, 'normal');
      doc.text('Tidak ada karyawan alfa pada periode ini.', PDF_MARGIN, y + 8);
    }
    y = doc.lastAutoTable.finalY + 8;

    /* ══════════════════════ TABEL — LIST TERLAMBAT ══════════════════════ */
    y = pdfEnsureSpace(doc, y, 40);
    doc.setFontSize(11);
    doc.setFont(undefined, 'bold');
    doc.text(`List Karyawan Terlambat (${(telat || []).length} karyawan)`, PDF_MARGIN, y);
    y += 4;
    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 1.8, overflow: 'linebreak' },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },  // #
        1: { cellWidth: 40 },                    // Nama
        2: { cellWidth: 22 },                    // NIK
        3: { cellWidth: 34 },                    // Departemen
        4: { cellWidth: 26 },                    // Lokasi
        5: { cellWidth: 16, halign: 'center' },  // Jml Hari
        6: { cellWidth: 65 },                    // Jenis Keterlambatan
        7: { cellWidth: 62 },                    // Tanggal
      },
      head: [['#', 'Nama', 'NIK', 'Departemen', 'Lokasi', 'Jml Hari', 'Jenis Keterlambatan', 'Tanggal']],
      body: (telat || []).map((r, i) => [
        i + 1, r.nama ?? '-', r.nik, r.departemen ?? '-', r.lokasi ?? '-',
        r.jumlah, r.jenis_list ?? '-', fmtTglList(r.tanggal_list),
      ]),
    });
    if (!telat || telat.length === 0) {
      doc.setFontSize(9);
      doc.setFont(undefined, 'normal');
      doc.text('Tidak ada karyawan terlambat pada periode ini.', PDF_MARGIN, y + 8);
    }
    y = doc.lastAutoTable.finalY + 10;

    /* ══════════════════════ GRAFIK — Keterlambatan, Top 10 Lembur, Tren Waktu ══════════════════════ */
    doc.addPage();
    pdfDrawContinuationBand(doc);
    y = 18;

    const fullW = PDF_PAGE_W - PDF_MARGIN * 2;

    for (const group of PDF_CHART_GROUPS) {
      y = pdfEnsureSpace(doc, y, 14);
      doc.setFontSize(11);
      doc.setFont(undefined, 'bold');
      doc.setTextColor(...PDF_BRAND);
      doc.text(group.label, PDF_MARGIN, y);
      doc.setTextColor(30, 30, 30);
      y += 5;

      const n = group.charts.length;
      const gap = 6;
      const colW = (fullW - gap * (n - 1)) / n;
      const imgH = n === 1 ? 85 : (n === 2 ? 68 : 60);

      y = pdfEnsureSpace(doc, y, imgH + 8);
      group.charts.forEach((c, idx) => {
        const chart = charts[c.id];
        const x = PDF_MARGIN + idx * (colW + gap);
        doc.setFontSize(8.5);
        doc.setFont(undefined, 'bold');
        doc.text(c.title, x, y, { maxWidth: colW });
        if (chart) {
          try {
            const img = chart.toBase64Image('image/png', 1);
            doc.addImage(img, 'PNG', x, y + 2, colW, imgH);
          } catch (e) {
            doc.setFont(undefined, 'normal');
            doc.setFontSize(8);
            doc.text('(Grafik tidak tersedia)', x, y + 10);
          }
        } else {
          doc.setFont(undefined, 'normal');
          doc.setFontSize(8);
          doc.text('(Grafik tidak tersedia)', x, y + 10);
        }
      });
      y += imgH + 8;
    }

    /* ── Footer nomor halaman di semua halaman ── */
    pdfDrawFooters(doc);

    /* ── Simpan file ── */
    const fnPeriode = (filt.from && filt.to) ? `${filt.from}_sd_${filt.to}` : 'semua_periode';
    doc.save(`Laporan_Absensi_Manajemen_${fnPeriode}.pdf`);
  } catch (e) {
    console.error(e);
    alert('Gagal membuat laporan PDF: ' + e.message);
  } finally {
    loader.classList.add('hidden');
    if (btn) { btn.disabled = false; btn.innerHTML = original; }
  }
}

/* ======================================================================
   Export Laporan PDF — Per Departemen (bahan review manager departemen)
   Wajib pilih 1 Departemen di filter dashboard dulu. Semua data (KPI,
   top performer, list alfa/terlambat, grafik) otomatis ter-scope ke
   departemen tsb karena fungsi api() sudah menyertakan filter aktif
   (lihat filterQS() di dashboard.js). Kolom "Departemen" dihilangkan
   dari tabel karena sudah tetap/redundan (satu departemen per laporan).
   ====================================================================== */
async function generateDeptPDFReport() {
  const deptName = $('f-dept').value;
  if (!deptName) {
    alert('Pilih departemen terlebih dahulu di filter Departemen sebelum membuat Laporan Departemen.');
    return;
  }

  const btn = $('btn-export-pdf-dept');
  const original = btn ? btn.innerHTML : '';
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyusun PDF...'; }
  loader.classList.remove('hidden');

  try {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });

    const filt = pdfFilterSummary();
    const now = new Date();
    const generatedAt = now.toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' });
    const generatedBy = (window.CURRENT_USER && (window.CURRENT_USER.nama)) || '-';

    /* ── Ambil semua data — otomatis ter-scope ke departemen aktif ── */
    const [kpi, terbaik, terburuk, alfa, telat, logo] = await Promise.all([
      api('kpi'),
      api('top_karyawan_terbaik'),
      api('top_absensi_terburuk'),
      api('list_alfa'),
      api('list_telat'),
      loadImageAsDataURL('assets/logo.png'),
    ]);

    /* ══════════════════════ HALAMAN 1 — HEADER ══════════════════════ */
    doc.setFillColor(...PDF_BRAND);
    doc.rect(0, 0, PDF_PAGE_W, 26, 'F');
    if (logo) {
      try { doc.addImage(logo, 'PNG', PDF_MARGIN, 4, 18, 18); } catch (e) { }
    }
    const titleX = logo ? PDF_MARGIN + 24 : PDF_MARGIN;
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(15);
    doc.setFont(undefined, 'bold');
    doc.text('PT JHONLIN BARATAMA', titleX, 11);
    doc.setFontSize(10);
    doc.setFont(undefined, 'normal');
    doc.text(`Laporan Departemen: ${deptName} - Dept Head Data Review`, titleX, 17);
    doc.setFontSize(8);
    doc.text(`Dibuat: ${generatedAt}  |  Oleh: ${generatedBy}`, titleX, 22);
    doc.setTextColor(30, 30, 30);

    let y = 32;

    /* Kotak info filter aktif */
    doc.setDrawColor(220, 220, 220);
    doc.setFillColor(247, 247, 252);
    doc.roundedRect(PDF_MARGIN, y, PDF_PAGE_W - PDF_MARGIN * 2, 16, 2, 2, 'FD');
    doc.setFontSize(9);
    doc.setFont(undefined, 'bold');
    doc.text('Filter Aktif', PDF_MARGIN + 4, y + 5.5);
    doc.setFont(undefined, 'normal');
    doc.text(`Periode: ${filt.periode}`, PDF_MARGIN + 4, y + 11);
    doc.text(`Lokasi: ${filt.lokasi}   |   Shift: ${filt.shift}`, PDF_MARGIN + 110, y + 11);
    y += 22;

    /* ══════════════════════ RINGKASAN KPI DEPARTEMEN ══════════════════════ */
    doc.setFontSize(11);
    doc.setFont('helvetica', 'bold'); // Perbaikan font
    doc.text(`Ringkasan KPI - ${deptName}`, PDF_MARGIN, y);
    y += 4;

    const kpiRows = [
      ['Total Karyawan', pdfNum(kpi.total_karyawan ?? 0)],
      ['Total Record Absensi', pdfNum(kpi.total_record ?? 0)],
      ['Persentase Kehadiran', `${kpi.persen_kehadiran ?? 0}%`],
      ['Hadir / Masuk Kerja', `${pdfNum(kpi.hadir ?? 0)} Hari`],
      ['Mangkir', `${pdfNum(kpi.mangkir ?? 0)} Hari`],
      ['Sakit', `${pdfNum(kpi.sakit ?? 0)} Hari`],
      ['Cuti', `${pdfNum(kpi.cuti ?? 0)} Hari`],
      ['Hari Off', `${pdfNum(kpi.off ?? 0)} Hari`],
      ['Total Overtime', `${pdfNum(kpi.total_lembur ?? 0)} Jam`],
      ['Rata-rata Jam Kerja', `${pdfNum(kpi.rata_jam_kerja ?? 0)} Jam/Hari`], // Perbaikan penempatan ??
    ];

    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 9, cellPadding: 2 },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 65, fontStyle: 'bold' },
        1: { cellWidth: 45 }
      },
      head: [['Indikator', 'Nilai']],
      body: kpiRows,
      // tableWidth: 'wrap', // Direkomendasikan untuk dihapus/dikomen jika pakai fixed cellWidth
    });

    y = doc.lastAutoTable.finalY + 8;

    /* ══════════════════════ TOP 10 KARYAWAN TERBAIK ══════════════════════ */
    y = pdfEnsureSpace(doc, y, 40);
    doc.setFontSize(11);
    doc.setFont(undefined, 'bold');
    doc.text('Top 10 Karyawan Terbaik', PDF_MARGIN, y);
    y += 4;
    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 1.8 },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },  // #
        1: { cellWidth: 55 },                    // Nama
        2: { cellWidth: 26 },                    // NIK
        3: { cellWidth: 35 },                    // Lokasi
        4: { cellWidth: 18, halign: 'center' },  // OnTime
        5: { cellWidth: 16, halign: 'center' },  // Alfa
        6: { cellWidth: 16, halign: 'center' },  // Ijin
        7: { cellWidth: 20, halign: 'center' },  // Terlambat
        8: { cellWidth: 16, halign: 'center' },  // Sakit
      },
      head: [['#', 'Nama', 'NIK', 'Lokasi', 'OnTime', 'Alfa', 'Ijin', 'Terlambat', 'Sakit']],
      body: (terbaik || []).map((r, i) => [
        i + 1, r.nama ?? '-', r.nik, r.lokasi ?? '-',
        r.ontime ?? 0, r.alfa ?? 0, r.ijin ?? 0, r.terlambat ?? 0, r.sakit ?? 0,
      ]),
    });
    y = doc.lastAutoTable.finalY + 8;

    /* ══════════════════════ TOP 10 ABSENSI KURANG IDEAL ══════════════════════ */
    y = pdfEnsureSpace(doc, y, 40);
    doc.setFontSize(11);
    doc.setFont(undefined, 'bold');
    doc.text('Top 10 Absensi Kurang Ideal', PDF_MARGIN, y);
    y += 4;
    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 1.8 },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },  // #
        1: { cellWidth: 55 },                    // Nama
        2: { cellWidth: 26 },                    // NIK
        3: { cellWidth: 35 },                    // Lokasi
        4: { cellWidth: 16, halign: 'center' },  // Alfa
        5: { cellWidth: 16, halign: 'center' },  // Ijin
        6: { cellWidth: 20, halign: 'center' },  // Terlambat
        7: { cellWidth: 16, halign: 'center' },  // Sakit
      },
      head: [['#', 'Nama', 'NIK', 'Lokasi', 'Alfa', 'Ijin', 'Terlambat', 'Sakit']],
      body: (terburuk || []).map((r, i) => [
        i + 1, r.nama ?? '-', r.nik, r.lokasi ?? '-',
        r.alfa ?? 0, r.ijin ?? 0, r.terlambat ?? 0, r.sakit ?? 0,
      ]),
    });
    y = doc.lastAutoTable.finalY + 8;

    /* ══════════════════════ LIST ALFA ══════════════════════ */
    y = pdfEnsureSpace(doc, y, 40);
    doc.setFontSize(11);
    doc.setFont(undefined, 'bold');
    doc.text(`List Karyawan Alfa / Mangkir (${(alfa || []).length} karyawan)`, PDF_MARGIN, y);
    y += 4;
    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 1.8, overflow: 'linebreak' },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },  // #
        1: { cellWidth: 55 },                    // Nama
        2: { cellWidth: 26 },                    // NIK
        3: { cellWidth: 35 },                    // Lokasi
        4: { cellWidth: 20, halign: 'center' },  // Jml Hari
        5: { cellWidth: 120 },                   // Tanggal
      },
      head: [['#', 'Nama', 'NIK', 'Lokasi', 'Jml Hari', 'Tanggal']],
      body: (alfa || []).map((r, i) => [
        i + 1, r.nama ?? '-', r.nik, r.lokasi ?? '-',
        r.jumlah, fmtTglList(r.tanggal_list),
      ]),
    });
    if (!alfa || alfa.length === 0) {
      doc.setFontSize(9);
      doc.setFont(undefined, 'normal');
      doc.text('Tidak ada karyawan alfa pada periode ini.', PDF_MARGIN, y + 8);
    }
    y = doc.lastAutoTable.finalY + 8;

    /* ══════════════════════ LIST TERLAMBAT ══════════════════════ */
    y = pdfEnsureSpace(doc, y, 40);
    doc.setFontSize(11);
    doc.setFont(undefined, 'bold');
    doc.text(`List Karyawan Terlambat (${(telat || []).length} karyawan)`, PDF_MARGIN, y);
    y += 4;
    doc.autoTable({
      startY: y,
      margin: { left: PDF_MARGIN, right: PDF_MARGIN },
      theme: 'grid',
      styles: { fontSize: 8, cellPadding: 1.8, overflow: 'linebreak' },
      headStyles: { fillColor: PDF_BRAND },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },  // #
        1: { cellWidth: 48 },                    // Nama
        2: { cellWidth: 24 },                    // NIK
        3: { cellWidth: 32 },                    // Lokasi
        4: { cellWidth: 16, halign: 'center' },  // Jml Hari
        5: { cellWidth: 70 },                    // Jenis Keterlambatan
        6: { cellWidth: 70 },                    // Tanggal
      },
      head: [['#', 'Nama', 'NIK', 'Lokasi', 'Jml Hari', 'Jenis Keterlambatan', 'Tanggal']],
      body: (telat || []).map((r, i) => [
        i + 1, r.nama ?? '-', r.nik, r.lokasi ?? '-',
        r.jumlah, r.jenis_list ?? '-', fmtTglList(r.tanggal_list),
      ]),
    });
    if (!telat || telat.length === 0) {
      doc.setFontSize(9);
      doc.setFont(undefined, 'normal');
      doc.text('Tidak ada karyawan terlambat pada periode ini.', PDF_MARGIN, y + 8);
    }
    y = doc.lastAutoTable.finalY + 10;

    /* ══════════════════════ GRAFIK — sesuai filter departemen aktif ══════════════════════ */
    doc.addPage();
    pdfDrawContinuationBand(doc);
    y = 18;

    const fullW = PDF_PAGE_W - PDF_MARGIN * 2;

    for (const group of PDF_CHART_GROUPS) {
      y = pdfEnsureSpace(doc, y, 14);
      doc.setFontSize(11);
      doc.setFont(undefined, 'bold');
      doc.setTextColor(...PDF_BRAND);
      doc.text(group.label, PDF_MARGIN, y);
      doc.setTextColor(30, 30, 30);
      y += 5;

      const n = group.charts.length;
      const gap = 6;
      const colW = (fullW - gap * (n - 1)) / n;
      const imgH = n === 1 ? 85 : (n === 2 ? 68 : 60);

      y = pdfEnsureSpace(doc, y, imgH + 8);
      group.charts.forEach((c, idx) => {
        const chart = charts[c.id];
        const x = PDF_MARGIN + idx * (colW + gap);
        doc.setFontSize(8.5);
        doc.setFont(undefined, 'bold');
        doc.text(c.title, x, y, { maxWidth: colW });
        if (chart) {
          try {
            const img = chart.toBase64Image('image/png', 1);
            doc.addImage(img, 'PNG', x, y + 2, colW, imgH);
          } catch (e) {
            doc.setFont(undefined, 'normal');
            doc.setFontSize(8);
            doc.text('(Grafik tidak tersedia)', x, y + 10);
          }
        } else {
          doc.setFont(undefined, 'normal');
          doc.setFontSize(8);
          doc.text('(Grafik tidak tersedia)', x, y + 10);
        }
      });
      y += imgH + 8;
    }

    /* ── Footer nomor halaman di semua halaman ── */
    pdfDrawFooters(doc);

    /* ── Simpan file ── */
    const fnPeriode = (filt.from && filt.to) ? `${filt.from}_sd_${filt.to}` : 'semua_periode';
    const fnDept = deptName.replace(/[^a-zA-Z0-9]+/g, '_');
    doc.save(`Laporan_Departemen_${fnDept}_${fnPeriode}.pdf`);
  } catch (e) {
    console.error(e);
    alert('Gagal membuat laporan PDF departemen: ' + e.message);
  } finally {
    loader.classList.add('hidden');
    if (btn) { btn.disabled = false; btn.innerHTML = original; }
  }
}
