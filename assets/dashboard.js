/* ====== Dashboard Absensi · Chart.js ====== */
const API = 'api.php';
const charts = {};               // simpan instance chart agar bisa di-destroy saat refresh
const PALETTE = ['#6366f1','#8b5cf6','#22c55e','#f59e0b','#ef4444','#38bdf8',
                 '#ec4899','#14b8a6','#a3e635','#fb7185','#facc15','#60a5fa'];

Chart.defaults.color = '#94a3b8';
Chart.defaults.borderColor = 'rgba(148,163,184,.12)';
Chart.defaults.font.family = "'Inter',sans-serif";
Chart.register(ChartDataLabels);

/* Preset datalabels ------------------------------------------------- */
const DL_OFF = { display: false };
/* Nilai di atas bar vertikal */
const DL_V = { anchor:'end', align:'top', color:'#94a3b8', font:{weight:'600',size:10.5,family:"'Inter',sans-serif"}, formatter: v => v > 0 ? Number(v).toLocaleString('id-ID') : '' };
/* Nilai di ujung kanan bar horizontal */
const DL_H = { anchor:'end', align:'end', color:'#94a3b8', font:{weight:'600',size:10.5,family:"'Inter',sans-serif"}, padding:{left:5}, formatter: v => v > 0 ? Number(v).toLocaleString('id-ID') : '' };
/* Nilai di tengah segmen (stacked / pie) */
const DL_CTR = { anchor:'center', align:'center', color:'rgba(255,255,255,.92)', font:{weight:'700',size:10,family:"'Inter',sans-serif"}, formatter: v => v > 2 ? Number(v).toLocaleString('id-ID') : '' };
/* Helper persen untuk pie/donut */
const dlPct = (v, ctx) => { const t = ctx.dataset.data.reduce((a,b)=>a+(+b),0); const p = Math.round(v/t*100); return p >= 4 ? p+'%' : ''; };

const $ = id => document.getElementById(id);
const loader = $('loader');

/* Format tanggal YYYY-MM-DD → DD/MM/YYYY untuk tampilan (DB tidak disentuh) */
function fmtTgl(str) {
  if (!str) return '—';
  const s = String(str).trim();
  const p = s.split('-');
  if (p.length === 3 && p[0].length === 4) return `${p[2]}/${p[1]}/${p[0]}`;
  return s;
}
/* Untuk kolom tanggal_list (GROUP_CONCAT, separator ', ') */
function fmtTglList(str) {
  if (!str) return '-';
  return String(str).split(', ').map(fmtTgl).join(', ');
}

/* Kumpulkan filter aktif menjadi querystring. */
function filterQS() {
  const p = new URLSearchParams();
  if ($('f-from').value)  p.set('from',  $('f-from').value);
  if ($('f-to').value)    p.set('to',    $('f-to').value);
  if ($('f-dept').value)  p.set('dept',  $('f-dept').value);
  if ($('f-lokasi').value)p.set('lokasi',$('f-lokasi').value);
  if ($('f-shift').value) p.set('shift', $('f-shift').value);
  return p.toString();
}

function handleAuth(data) {
  if (data && data.login_required) { window.location.href = 'login.php'; throw new Error('Sesi berakhir'); }
}

async function api(action, extra = '') {
  const qs = filterQS();
  const url = `${API}?action=${action}${qs ? '&' + qs : ''}${extra}`;
  const r = await fetch(url);
  const data = await r.json();
  handleAuth(data);
  if (data && data.error) { console.error(action, data); throw new Error(data.detail || data.error); }
  return data;
}

/* Deskripsi teknis per chart — ditampilkan di bawah canvas. */
const chartDesc = {
  c_kategori:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>COUNT(kategori) ÷ total record × 100%</code>. Mengelompokkan seluruh record absensi ke dalam kategori yang tersimpan di kolom <code>kategori_absen</code>. Kategori dianggap <b>hadir</b> jika termasuk: Masuk Kerja, Dinas, Libur Nasional - Masuk Kerja, atau Head Office (SHO).`,

  c_shift:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>COUNT per shift ÷ total × 100%</code>. Nilai <code>shift</code> diambil langsung dari tabel absensi. Record dengan shift <code>NULL</code>, <code>-</code>, atau kosong digabung menjadi <b>"Tanpa Shift"</b>.`,

  c_telat:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Sumber:</b> kolom <code>keterlambatan</code>. Hanya record dengan nilai tidak <code>NULL</code> yang dihitung. Status <b>OnTime</b> artinya masuk tepat waktu; status lain (mis. <b>Telat 30 Menit</b>) menunjukkan durasi keterlambatan aktual.`,

  c_dept:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>SUM(kategori_hadir) ÷ COUNT(*) × 100</code> per departemen. Kategori hadir: <b>Masuk Kerja, Dinas, Libur Nasional - Masuk Kerja, Head Office (SHO)</b>. Departemen diambil dari tabel <code>karyawan</code> yang di-JOIN dengan tabel <code>absensi</code>.`,

  c_kat_dept:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>COUNT(*) GROUP BY departemen, kategori_absen</code>. Setiap segmen warna mewakili satu kategori absensi. Tinggi total bar = jumlah seluruh record di departemen tersebut pada periode filter.`,

  c_absen_dept:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>SUM(kategori = 'Mangkir')</code> dan <code>SUM(kategori = 'Sakit')</code> per departemen. Hanya departemen dengan minimal 1 record Mangkir <b>atau</b> Sakit yang ditampilkan. Diurutkan dari total terbesar.`,

  c_lokasi:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Sumber:</b> kolom <code>lokasi</code> dari tabel <code>karyawan</code>. Bar <b>Total</b> = semua record pada lokasi tersebut; bar <b>Hadir</b> = <code>SUM(kategori_hadir)</code>. Selisih keduanya adalah absensi non-hadir.`,

  c_jabatan:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>COUNT(*) GROUP BY jabatan ORDER BY total DESC LIMIT 10</code>. Menunjukkan 10 jabatan dengan volume record absensi terbanyak — berguna untuk melihat jabatan mana yang paling banyak datanya (bisa berarti jumlah karyawannya terbanyak).`,

  c_lembur_dept:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>SUM(jam_lembur) GROUP BY departemen</code>. Hanya departemen dengan total lembur <code>> 0</code> yang tampil. Kolom <code>jam_lembur</code> berisi durasi overtime aktual dalam satuan jam (desimal).`,

  c_top_lembur:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>SUM(jam_lembur) per karyawan ORDER BY total DESC LIMIT 10</code>. Menampilkan 10 karyawan dengan akumulasi jam lembur tertinggi dalam periode filter. <b>Klik bar</b> untuk melihat statistik atau cek record karyawan.`,

  c_top_jamkerja:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>SUM(jam_kerja) per karyawan ORDER BY total DESC LIMIT 10</code>. Kolom <code>jam_kerja</code> mencatat total jam dari jam masuk hingga keluar setiap hari — <b>berbeda dengan lembur</b>. <b>Klik bar</b> untuk melihat statistik atau cek record karyawan.`,

  c_jamkerja:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>COUNT(*) GROUP BY jam_kerja</code> — histogram distribusi. Sumbu X = durasi jam kerja (dalam jam); sumbu Y = berapa kali durasi itu muncul dalam data. Berguna untuk melihat jam kerja yang paling umum di perusahaan.`,

  c_trend_hadir:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>SUM(hadir) ÷ COUNT(*) × 100</code> per tanggal, diurutkan kronologis. Fluktuasi tajam bisa mengindikasikan hari libur, kejadian khusus, atau masalah kehadiran pada tanggal tertentu.`,

  c_trend_absen:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>SUM(kategori = X)</code> per tanggal untuk Mangkir, Sakit, dan Cuti. Tiga garis independen — lonjakan Sakit bersamaan bisa mengindikasikan wabah, lonjakan Cuti bisa mengindikasikan hari libur panjang.`,

  c_hari:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>COUNT(*)</code> dan <code>SUM(hadir)</code> <code>GROUP BY hari</code>. Hari diambil dari kolom <code>hari</code> (bukan dihitung ulang dari tanggal). Urutan Senin–Minggu menggunakan <code>FIELD()</code> MySQL.`,

  c_tgl_ke:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Rumus:</b> <code>COUNT(*)</code> dan <code>SUM(hadir)</code> <code>GROUP BY tanggal_ke</code>. Kolom <code>tanggal_ke</code> menyimpan tanggal dalam bulan (1–31) — berbeda dari <code>tanggal</code> yang menyimpan tanggal penuh. Berguna untuk melihat pola absensi berdasarkan tanggal kalender.`,

  c_import:
    `<i class="fa-solid fa-circle-info"></i>
     <b>Sumber:</b> tabel <code>import_log</code>. Setiap bar mewakili satu sesi impor file. Nilai = <code>total_baris</code> yang berhasil diproses. Hover untuk melihat durasi proses impor dalam detik.`,
};

/* Helper render: hancurkan chart lama lalu buat baru, inject deskripsi jika ada. */
function render(id, config) {
  if (charts[id]) charts[id].destroy();
  charts[id] = new Chart($(id), config);
  /* Inject deskripsi teknis di bawah canvas */
  const canvas  = $(id);
  const wrap    = canvas.parentElement;          // .canvas-wrap
  const card    = wrap.parentElement;            // .card
  const desc    = chartDesc[id];
  if (desc) {
    let p = card.querySelector('.chart-desc');
    if (!p) { p = document.createElement('p'); p.className = 'chart-desc'; card.appendChild(p); }
    p.innerHTML = desc;
  }
}

const num = n => Number(n || 0).toLocaleString('id-ID');

/* ---------- META & FILTER ---------- */
async function loadMeta() {
  const m = await api('meta').catch(() => null);
  if (!m) return;
  const fill = (sel, arr) => arr.forEach(v => {
    const o = document.createElement('option'); o.value = v; o.textContent = v; $(sel).appendChild(o);
  });
  fill('f-dept', m.departemen || []);
  fill('f-lokasi', m.lokasi || []);
  fill('f-shift', m.shift || []);
  /* Simpan rentang data asli sebagai referensi tooltip saja */
  if (m.rentang && m.rentang.min_tgl) {
    $('periode-info').dataset.dataRange = `${fmtTgl(m.rentang.min_tgl)} s/d ${fmtTgl(m.rentang.max_tgl)}`;
  }
}

/* Update teks periode di topbar sesuai filter aktif */
function updatePeriodeInfo() {
  const from = $('f-from').value;
  const to   = $('f-to').value;
  const el   = $('periode-info');
  if (from && to) {
    el.textContent = `Filter aktif: ${fmtTgl(from)}  →  ${fmtTgl(to)}`;
  } else if (el.dataset.dataRange) {
    el.textContent = `Periode data: ${el.dataset.dataRange}`;
  }
}

/* ---------- KPI ---------- */
async function loadKPI() {
  const d = await api('kpi');
  const cards = [
    {l:'Total Karyawan',   v:num(d.total_karyawan),                cls:'info', ic:'fa-users'},
    {l:'Record Absensi',   v:num(d.total_record),                  cls:'',     ic:'fa-clipboard-list'},
    {l:'% Kehadiran',      v:(d.persen_kehadiran ?? 0)+'%',         cls:'ok',   ic:'fa-circle-check'},
    {l:'Hadir / Masuk',    v:num(d.hadir),                         cls:'ok',   ic:'fa-user-check'},
    {l:'Mangkir',          v:num(d.mangkir),                       cls:'bad',  ic:'fa-user-xmark'},
    {l:'Sakit',            v:num(d.sakit),                         cls:'warn', ic:'fa-notes-medical'},
    {l:'Cuti',             v:num(d.cuti),                          cls:'info', ic:'fa-plane-departure'},
    {l:'Hari Off',         v:num(d.off),                           cls:'',     ic:'fa-bed'},
    {l:'Total Jam Lembur', v:num(d.total_lembur),                  cls:'warn', ic:'fa-hourglass-half'},
    {l:'Rata² Jam Kerja',  v:(d.rata_jam_kerja ?? 0)+' j',         cls:'info', ic:'fa-clock'},
  ];
  $('kpi-grid').innerHTML = cards.map(c => `
    <div class="kpi ${c.cls}">
      <i class="fa-solid ${c.ic} ic"></i>
      <div class="v">${c.v}</div><div class="l">${c.l}</div>
    </div>`).join('');
}

/* ---------- CHARTS ---------- */
const baseOpts = {responsive:true, maintainAspectRatio:false, layout:{padding:{top:20}}, plugins:{legend:{labels:{boxWidth:12,padding:10}}}};

async function chartKategori() {
  const d = await api('by_kategori');
  render('c_kategori', {type:'doughnut', data:{
    labels:d.map(x=>x.label), datasets:[{data:d.map(x=>+x.total), backgroundColor:PALETTE, borderWidth:0}]
  }, options:{...baseOpts, cutout:'58%', plugins:{
    legend:{position:'right',labels:{boxWidth:12,padding:8,font:{size:11}}},
    datalabels:{...DL_CTR, formatter:dlPct}
  }}});
}

async function chartShift() {
  const d = await api('by_shift');
  render('c_shift', {type:'pie', data:{
    labels:d.map(x=>x.label), datasets:[{data:d.map(x=>+x.total), backgroundColor:PALETTE, borderWidth:0}]
  }, options:{...baseOpts, plugins:{legend:{position:'right'}, datalabels:{...DL_CTR, formatter:dlPct}}}});
}

async function chartTelat() {
  const d = await api('by_keterlambatan');
  render('c_telat', {type:'bar', data:{
    labels:d.map(x=>x.label), datasets:[{label:'Jumlah', data:d.map(x=>+x.total),
      backgroundColor:d.map(x=>/OnTime/i.test(x.label)?'#22c55e':'#f59e0b')}]
  }, options:{...baseOpts, indexAxis:'y', layout:{padding:{right:55,top:4}},
    plugins:{legend:{display:false}, datalabels:{...DL_H, formatter:v=>v>0?Number(v).toLocaleString('id-ID')+' hari':''}}}});
}

async function chartDept() {
  const d = await api('attendance_by_dept');
  render('c_dept', {type:'bar', data:{
    labels:d.map(x=>x.label),
    datasets:[{label:'% Kehadiran', data:d.map(x=>+x.persen), backgroundColor:'#6366f1', borderRadius:5}]
  }, options:{...baseOpts, plugins:{legend:{display:false},
    datalabels:{...DL_V, formatter:v=>v>0?v+'%':''}},
    scales:{y:{max:100,ticks:{callback:v=>v+'%'}}}}});
}

async function chartKatDept() {
  const d = await api('kategori_by_dept');
  const depts = [...new Set(d.map(x=>x.dept))];
  const kats  = [...new Set(d.map(x=>x.kategori))];
  const ds = kats.map((k,i)=>({
    label:k, backgroundColor:PALETTE[i%PALETTE.length], borderRadius:3,
    data:depts.map(dep=>{const f=d.find(x=>x.dept===dep&&x.kategori===k);return f?+f.total:0;})
  }));
  render('c_kat_dept', {type:'bar', data:{labels:depts, datasets:ds},
    options:{...baseOpts, scales:{x:{stacked:true},y:{stacked:true}},
      plugins:{legend:{position:'bottom',labels:{boxWidth:11,font:{size:10}}}, datalabels:DL_CTR}}});
}

async function chartAbsenDept() {
  const d = await api('absenteeism_by_dept');
  render('c_absen_dept', {type:'bar', data:{
    labels:d.map(x=>x.label),
    datasets:[
      {label:'Mangkir', data:d.map(x=>+x.mangkir), backgroundColor:'#ef4444', borderRadius:4},
      {label:'Sakit',   data:d.map(x=>+x.sakit),   backgroundColor:'#f59e0b', borderRadius:4},
    ]
  }, options:{...baseOpts, indexAxis:'y', layout:{padding:{top:4}},
    scales:{x:{stacked:true},y:{stacked:true}},
    plugins:{legend:{labels:{boxWidth:12,padding:10}}, datalabels:DL_CTR}}});
}

async function chartLokasi() {
  const d = await api('by_lokasi');
  render('c_lokasi', {type:'bar', data:{
    labels:d.map(x=>x.label),
    datasets:[
      {label:'Total', data:d.map(x=>+x.total), backgroundColor:'#334155', borderRadius:4},
      {label:'Hadir', data:d.map(x=>+x.hadir), backgroundColor:'#22c55e', borderRadius:4},
    ]
  }, options:{...baseOpts, plugins:{legend:{labels:{boxWidth:12,padding:10}}, datalabels:DL_V}}});
}

async function chartJabatan() {
  const d = await api('top_jabatan');
  render('c_jabatan', {type:'bar', data:{
    labels:d.map(x=>x.label), datasets:[{label:'Jumlah', data:d.map(x=>+x.total), backgroundColor:'#8b5cf6', borderRadius:4}]
  }, options:{...baseOpts, indexAxis:'y', layout:{padding:{right:55,top:4}},
    plugins:{legend:{display:false}, datalabels:DL_H}}});
}

async function chartLemburDept() {
  const d = await api('lembur_by_dept');
  render('c_lembur_dept', {type:'bar', data:{
    labels:d.map(x=>x.label), datasets:[{label:'Jam Lembur', data:d.map(x=>+x.total), backgroundColor:'#f59e0b', borderRadius:4}]
  }, options:{...baseOpts, plugins:{legend:{display:false},
    datalabels:{...DL_V, formatter:v=>v>0?v+' j':''}}}});
}

/* Data di-cache agar chart onClick bisa akses NIK */
let _topLemburData = [];
async function chartTopLembur() {
  const d = await api('top_lembur');
  _topLemburData = d;
  render('c_top_lembur', {type:'bar', data:{
    labels:d.map(x=>x.label), datasets:[{label:'Jam', data:d.map(x=>+x.total), backgroundColor:'#14b8a6', borderRadius:4}]
  }, options:{...baseOpts, indexAxis:'y', layout:{padding:{right:60,top:4}},
    onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
    onClick: (e, elements) => {
      if (!elements.length) return;
      const r = _topLemburData[elements[0].index];
      if (r?.nik) empAction(e.native, String(r.nik), r.label);
    },
    plugins:{legend:{display:false},
      datalabels:{...DL_H, formatter:v=>v>0?v+' j':''},
      tooltip:{callbacks:{afterLabel:(ctx)=>_topLemburData[ctx.dataIndex].dept}}}}});
}

let _topJamKerjaData = [];
async function chartTopJamKerja() {
  const d = await api('top_jamkerja');
  _topJamKerjaData = d;
  const medals = ['🥇','🥈','🥉'];
  const labels = d.map((x, i) => (medals[i] ?? `#${i+1}`) + '  ' + x.label);

  render('c_top_jamkerja', {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Total Jam Kerja',
        data: d.map(x => +x.total),
        backgroundColor: ctx => {
          const {chart} = ctx;
          const {ctx: c, chartArea} = chart;
          if (!chartArea) return '#f59e0b';
          const grad = c.createLinearGradient(chartArea.left, 0, chartArea.right, 0);
          grad.addColorStop(0, 'rgba(99,102,241,0.85)');
          grad.addColorStop(0.5, 'rgba(245,158,11,0.95)');
          grad.addColorStop(1, '#ef4444');
          return grad;
        },
        borderRadius: 8,
        borderSkipped: false,
      }]
    },
    options: {
      ...baseOpts,
      indexAxis: 'y',
      layout: { padding: { right: 80 } },
      onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
      onClick: (e, elements) => {
        if (!elements.length) return;
        const r = _topJamKerjaData[elements[0].index];
        if (r?.nik) empAction(e.native, String(r.nik), r.label);
      },
      plugins: {
        legend: { display: false },
        datalabels: {
          anchor: 'end',
          align: 'end',
          color: '#f8fafc',
          font: { weight: '700', size: 12.5, family: "'Inter',sans-serif" },
          formatter: v => Number(v).toLocaleString('id-ID') + ' jam',
        },
        tooltip: {
          backgroundColor: 'rgba(15,23,42,0.95)',
          borderColor: 'rgba(99,102,241,0.4)',
          borderWidth: 1,
          padding: 12,
          callbacks: {
            title: ctx => _topJamKerjaData[ctx[0].dataIndex].label,
            label: ctx => ` ⏱  Total  : ${Number(ctx.raw).toLocaleString('id-ID')} jam`,
            afterLabel: ctx => [
              ` 📊 Rata²  : ${_topJamKerjaData[ctx.dataIndex].rata} jam/hari`,
              ` 🏢 Dept   : ${_topJamKerjaData[ctx.dataIndex].dept}`,
              ` 👆 Klik bar untuk aksi`,
            ],
          }
        }
      },
      scales: {
        x: {
          grid: { color: 'rgba(148,163,184,.06)', lineWidth: 1 },
          border: { display: false },
          ticks: { callback: v => v.toLocaleString('id-ID') + ' j', color: '#64748b', font: {size:11} }
        },
        y: {
          grid: { display: false },
          border: { display: false },
          ticks: { color: '#cbd5e1', font: { size: 12, weight: '500' }, padding: 6 }
        }
      }
    },
  });
}

async function chartJamKerja() {
  const d = await api('jamkerja_hist');
  render('c_jamkerja', {type:'bar', data:{
    labels:d.map(x=>x.label), datasets:[{label:'Jumlah', data:d.map(x=>+x.total), backgroundColor:'#60a5fa', borderRadius:4}]
  }, options:{...baseOpts, plugins:{legend:{display:false}, datalabels:DL_V}}});
}

async function chartTrendHadir() {
  const d = await api('trend_kehadiran');
  render('c_trend_hadir', {type:'line', data:{
    labels:d.map(x=>x.label),
    datasets:[{label:'% Kehadiran', data:d.map(x=>+x.persen), borderColor:'#22c55e',
      backgroundColor:'rgba(34,197,94,.15)', fill:true, tension:.3, pointRadius:3}]
  }, options:{...baseOpts, scales:{y:{max:100,ticks:{callback:v=>v+'%'}}},
    plugins:{legend:{display:false}, datalabels:DL_OFF}}});
}

async function chartTrendAbsen() {
  const d = await api('trend_absen');
  render('c_trend_absen', {type:'line', data:{
    labels:d.map(x=>x.label),
    datasets:[
      {label:'Mangkir', data:d.map(x=>+x.mangkir), borderColor:'#ef4444', tension:.3, pointRadius:3},
      {label:'Sakit',   data:d.map(x=>+x.sakit),   borderColor:'#f59e0b', tension:.3, pointRadius:3},
      {label:'Cuti',    data:d.map(x=>+x.cuti),    borderColor:'#38bdf8', tension:.3, pointRadius:3},
    ]
  }, options:{...baseOpts, plugins:{legend:{labels:{boxWidth:12,padding:10}}, datalabels:DL_OFF}}});
}

async function chartHari() {
  const d = await api('by_hari');
  render('c_hari', {type:'bar', data:{
    labels:d.map(x=>x.label),
    datasets:[
      {label:'Total', data:d.map(x=>+x.total), backgroundColor:'#334155', borderRadius:4},
      {label:'Hadir', data:d.map(x=>+x.hadir), backgroundColor:'#6366f1', borderRadius:4},
    ]
  }, options:{...baseOpts, plugins:{legend:{labels:{boxWidth:12,padding:10}}, datalabels:DL_V}}});
}

async function chartTglKe() {
  const d = await api('by_tanggal_ke');
  render('c_tgl_ke', {type:'bar', data:{
    labels:d.map(x=>'Tgl '+x.label),
    datasets:[
      {label:'Total', data:d.map(x=>+x.total), backgroundColor:'#334155', borderRadius:4},
      {label:'Hadir', data:d.map(x=>+x.hadir), backgroundColor:'#8b5cf6', borderRadius:4},
    ]
  }, options:{...baseOpts, plugins:{legend:{labels:{boxWidth:12,padding:10}}, datalabels:DL_OFF}}});
}

async function chartImport() {
  const d = await api('import_log');
  render('c_import', {type:'bar', data:{
    labels:d.map(x=>x.periode_dari || x.file_name),
    datasets:[{label:'Total Baris', data:d.map(x=>+x.total_baris), backgroundColor:'#a3e635', borderRadius:4}]
  }, options:{...baseOpts, plugins:{legend:{display:false},
    datalabels:{...DL_V, formatter:v=>v>0?Number(v).toLocaleString('id-ID')+' baris':''},
    tooltip:{callbacks:{afterLabel:(ctx)=>'Durasi: '+(+d[ctx.dataIndex].durasi_detik).toFixed(2)+' dtk'}}}}});
}

/* ---------- KELENGKAPAN DATA ---------- */
const BULAN_ID = ['','Januari','Februari','Maret','April','Mei','Juni',
                     'Juli','Agustus','September','Oktober','November','Desember'];

async function loadKelengkapan() {
  const raw = await api('kelengkapan_data').catch(() => []);
  // Buat map: "YYYY-M" -> data
  const map = {};
  raw.forEach(r => { map[`${r.tahun}-${+r.bulan}`] = r; });

  // Generate 24 bulan terakhir dari hari ini
  const now   = new Date();
  const bulan = [];
  for (let i = 23; i >= 0; i--) {
    const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
    bulan.push({ tahun: d.getFullYear(), bulan: d.getMonth() + 1 });
  }

  const grid = $('kelengkapan-grid');
  grid.innerHTML = bulan.map(({tahun, bulan: b}) => {
    const key  = `${tahun}-${b}`;
    const data = map[key];
    const ada  = !!data;
    const isFuture = new Date(tahun, b - 1, 1) > now;

    if (isFuture) return `
      <div class="kl-card kl-future">
        <div class="kl-month">${BULAN_ID[b]}</div>
        <div class="kl-year">${tahun}</div>
        <div class="kl-icon"><i class="fa-regular fa-clock"></i></div>
        <div class="kl-info">Belum tiba</div>
      </div>`;

    if (ada) return `
      <div class="kl-card kl-ada">
        <div class="kl-month">${BULAN_ID[b]}</div>
        <div class="kl-year">${tahun}</div>
        <div class="kl-icon"><i class="fa-solid fa-circle-check"></i></div>
        <div class="kl-total">${Number(data.total).toLocaleString('id-ID')} record</div>
        <div class="kl-info">${fmtTgl(data.dari)} – ${fmtTgl(data.sampai)}</div>
      </div>`;

    return `
      <div class="kl-card kl-kosong">
        <div class="kl-month">${BULAN_ID[b]}</div>
        <div class="kl-year">${tahun}</div>
        <div class="kl-icon"><i class="fa-solid fa-circle-xmark"></i></div>
        <div class="kl-info">Belum diupload</div>
      </div>`;
  }).join('');
}

/* ---------- TOP 10 KARYAWAN TERBAIK ---------- */
async function loadTopTerbaik() {
  const d = await api('top_karyawan_terbaik');
  const maxSkor = d.length ? Math.max(...d.map(x => +x.skor)) : 1;
  const minSkor = d.length ? Math.min(...d.map(x => +x.skor)) : 0;
  const range   = maxSkor - minSkor;
  const tb = $('terbaik-table').querySelector('tbody');
  tb.innerHTML = d.map((r, i) => {
    const rank = i + 1;
    const rankClass = rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : 'rank-n';
    const skor = +r.skor;
    const pct  = range === 0 ? 100 : Math.round(((skor - minSkor) / range) * 100);
    const barColor = skor >= 0 ? '#22c55e' : '#ef4444';
    const skorColor = skor > 0 ? '#4ade80' : skor === 0 ? '#94a3b8' : '#f87171';
    return `<tr>
      <td><span class="rank-badge ${rankClass}">${rank}</span></td>
      <td class="emp-link" data-nik="${r.nik}" data-nama="${(r.nama??'').replace(/"/g,'&quot;')}" title="Klik untuk aksi">${r.nama ?? '-'}</td>
      <td>${r.nik}</td>
      <td>${r.departemen ?? '-'}</td>
      <td>${r.lokasi ?? '-'}</td>
      <td><span class="badge ontime-badge">${r.ontime ?? 0}</span></td>
      <td><span class="badge absen">${r.alfa ?? 0}</span></td>
      <td><span class="badge netral">${r.ijin ?? 0}</span></td>
      <td><span class="badge warn-badge">${r.terlambat ?? 0}</span></td>
      <td><span class="badge sakit-badge">${r.sakit ?? 0}</span></td>
      <td><b class="skor-val" style="color:${skorColor}">${skor}</b>
          <small style="color:var(--muted);font-size:10px;display:block">rata² ${r.rata_jamkerja ?? '-'} j/hari</small></td>
      <td style="min-width:110px"><div class="mini-bar"><div class="mini-bar-fill" style="width:${pct}%;background:${barColor}"></div></div></td>
    </tr>`;
  }).join('') || '<tr><td colspan="12" style="text-align:center;padding:24px;color:var(--muted)">Tidak ada data</td></tr>';
}

/* ---------- TOP 10 ABSENSI TERBURUK ---------- */
async function loadTopTerburuk() {
  const d = await api('top_absensi_terburuk');
  const maxSkor = d.length ? Math.max(...d.map(x => +x.skor)) : 0;
  const tb = $('terburuk-table').querySelector('tbody');
  tb.innerHTML = d.map((r, i) => {
    const rank = i + 1;
    const rankClass = rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : 'rank-n';
    const pct = maxSkor === 0 ? 100 : Math.round((+r.skor / maxSkor) * 100);
    const barColor = pct >= 75 ? '#ef4444' : pct >= 40 ? '#f59e0b' : '#6366f1';
    return `<tr>
      <td><span class="rank-badge ${rankClass}">${rank}</span></td>
      <td class="emp-link" data-nik="${r.nik}" data-nama="${(r.nama??'').replace(/"/g,'&quot;')}" title="Klik untuk aksi">${r.nama ?? '-'}</td>
      <td>${r.nik}</td>
      <td>${r.departemen ?? '-'}</td>
      <td>${r.lokasi ?? '-'}</td>
      <td><span class="badge absen">${r.alfa ?? 0}</span></td>
      <td><span class="badge netral">${r.ijin ?? 0}</span></td>
      <td><span class="badge warn-badge">${r.terlambat ?? 0}</span></td>
      <td><span class="badge sakit-badge">${r.sakit ?? 0}</span></td>
      <td><b class="skor-val" style="color:${barColor}">${r.skor}</b></td>
      <td style="min-width:110px"><div class="mini-bar"><div class="mini-bar-fill" style="width:${pct}%;background:${barColor}"></div></div></td>
    </tr>`;
  }).join('') || '<tr><td colspan="10" style="text-align:center;padding:24px;color:var(--muted)">Tidak ada data</td></tr>';
}

/* ---------- TABEL DETAIL ---------- */
function badge(kat) {
  if (['Masuk Kerja','Dinas','Libur Nasional - Masuk Kerja','Head Office'].includes(kat)) return 'hadir';
  if (['Mangkir','Sakit'].includes(kat)) return 'absen';
  return 'netral';
}
async function loadTable() {
  const cari = $('t-search').value.trim();
  const d = await api('detail', cari ? '&cari=' + encodeURIComponent(cari) : '');
  const tb = $('detail-table').querySelector('tbody');
  tb.innerHTML = d.map(r => `<tr>
    <td>${fmtTgl(r.tanggal)}</td><td>${r.nik}</td><td>${r.nama ?? ''}</td>
    <td>${r.departemen ?? ''}</td><td>${r.lokasi ?? ''}</td><td>${r.jabatan ?? ''}</td>
    <td>${r.kode_absen ?? ''}</td><td>${r.shift ?? ''}</td>
    <td><span class="badge ${badge(r.kategori_absen)}">${r.kategori_absen ?? '-'}</span></td>
    <td>${r.jam_kerja ?? '-'}</td><td>${r.keterlambatan ?? '-'}</td><td>${r.jam_lembur ?? '-'}</td>
  </tr>`).join('') || '<tr><td colspan="12" style="text-align:center;padding:24px;color:var(--muted)">Tidak ada data</td></tr>';
}

/* ---------- ORKESTRASI ---------- */
async function loadAll() {
  updatePeriodeInfo();
  loader.classList.remove('hidden');
  try {
    await Promise.all([
      loadKPI(), loadKelengkapan(),
      loadTopTerbaik(), loadTopTerburuk(),
      loadListAlfa(), loadListTelat(),
      chartShift(), chartTelat(), chartDept(),
      chartAbsenDept(), chartJabatan(),
      chartTopJamKerja(), chartJamKerja(), chartLemburDept(), chartTopLembur(),
      chartTrendHadir(), chartTrendAbsen(), chartHari(), chartTglKe(),
      chartImport(),
    ]);
  } catch (e) {
    alert('Gagal memuat data: ' + e.message + '\nPastikan database sudah diimpor & config.php benar.');
  } finally {
    loader.classList.add('hidden');
  }
}

/* ══════════════════════════════════════════════════════════════
   EMP ACTION POPUP
   Muncul saat klik nama karyawan di mana saja di dashboard.
   Memberi pilihan: Lihat Statistik ATAU Cek Record Absensi.
══════════════════════════════════════════════════════════════ */
let _popupNik  = null;
let _popupNama = null;

function empAction(nativeEvent, nik, nama) {
  if (!nik) return;
  nativeEvent?.stopPropagation?.();

  _popupNik  = String(nik);
  _popupNama = nama || nik;

  /* Update konten popup */
  $('eap-name').textContent = _popupNama;
  $('eap-nik').textContent  = 'NIK: ' + _popupNik;

  /* Posisikan popup dekat kursor, jaga dalam viewport */
  const popup = $('emp-action-popup');
  popup.classList.remove('hidden');          // tampilkan dulu agar bisa ukur
  const pw = popup.offsetWidth  || 240;
  const ph = popup.offsetHeight || 130;
  const vw = window.innerWidth;
  const vh = window.innerHeight;
  const cx = nativeEvent?.clientX ?? vw / 2;
  const cy = nativeEvent?.clientY ?? vh / 2;

  let left = cx + 10;
  let top  = cy + 10;
  if (left + pw > vw - 8) left = cx - pw - 10;
  if (top  + ph > vh - 8) top  = cy - ph - 10;

  popup.style.left = Math.max(8, left) + 'px';
  popup.style.top  = Math.max(8, top)  + 'px';

  /* Tutup dropdown pencarian jika terbuka */
  $('emp-results').classList.add('hidden');
}

function closeEmpPopup() {
  $('emp-action-popup').classList.add('hidden');
}

/* Opsi 1 — buka modal statistik individual */
function empActionStat() {
  closeEmpPopup();
  openEmp(_popupNik);
}

/* Opsi 2 — buka cek-record.php dengan NIK & range tanggal filter aktif */
function empActionRecord() {
  closeEmpPopup();
  const from = $('f-from').value;
  const to   = $('f-to').value;
  const params = new URLSearchParams({ niks: _popupNik });
  if (from) params.set('from', from);
  if (to)   params.set('to',   to);
  window.open('cek-record.php?' + params.toString(), '_blank');
}

/* ====== CARI KARYAWAN + STATISTIK PERSONAL ====== */
const empCharts = {};
let empNik = null;

function empRender(id, config) {
  if (empCharts[id]) empCharts[id].destroy();
  empCharts[id] = new Chart($(id), config);
}

/* Panggil API tanpa filter global (khusus fitur karyawan). */
async function apiRaw(action, params = {}) {
  const qs = new URLSearchParams({action, ...params}).toString();
  const r = await fetch(`${API}?${qs}`);
  const d = await r.json();
  handleAuth(d);
  if (d && d.error) throw new Error(d.detail || d.error);
  return d;
}

/* --- Autocomplete pencarian --- */
async function searchEmp() {
  const cari = $('emp-search').value.trim();
  const box = $('emp-results');
  if (cari.length < 2) { box.classList.add('hidden'); return; }
  try {
    const list = await apiRaw('search_karyawan', {cari});
    if (!list.length) {
      box.innerHTML = '<div class="emp-empty">Tidak ada karyawan cocok</div>';
      box.classList.remove('hidden');
      return;
    }
    box.innerHTML = list.map(k => `
      <div class="emp-item" data-nik="${k.nik}" data-nama="${(k.nama||'').replace(/"/g,'&quot;')}">
        <span class="nm">${k.nama ?? '(tanpa nama)'} · <span class="nik">${k.nik}</span></span>
        <span class="sub">${k.jabatan ?? '-'} — ${k.departemen ?? '-'} · ${k.lokasi ?? '-'}</span>
      </div>`).join('');
    box.classList.remove('hidden');
    /* Klik hasil → tampilkan popup aksi (bukan langsung buka modal) */
    box.querySelectorAll('.emp-item').forEach(el =>
      el.onclick = (e) => empAction(e, el.dataset.nik, el.dataset.nama));
  } catch (e) {
    box.innerHTML = `<div class="emp-empty">Error: ${e.message}</div>`;
    box.classList.remove('hidden');
  }
}

/* --- Buka modal statistik individual --- */
async function openEmp(nik) {
  empNik = nik;
  $('emp-results').classList.add('hidden');
  /* Default range = sama dengan filter global yang sedang aktif */
  $('emp-from').value = $('f-from').value;
  $('emp-to').value   = $('f-to').value;
  $('emp-modal').classList.remove('hidden');
  await loadEmpStats();
}

async function loadEmpStats() {
  if (!empNik) return;
  loader.classList.remove('hidden');
  try {
    const d = await apiRaw('karyawan_stats', {
      nik: empNik,
      from: $('emp-from').value || '',
      to:   $('emp-to').value   || '',
    });
    const i = d.info || {};
    $('emp-head').innerHTML = `
      <div class="nm">${i.nama ?? '-'} </div>
      <div class="meta">
        <span>NIK: <b>${i.nik ?? '-'}</b></span>
        <span>Jabatan: <b>${i.jabatan ?? '-'}</b></span>
        <span>Departemen: <b>${i.departemen ?? '-'}</b></span>
        <span>Lokasi: <b>${i.lokasi ?? '-'}</b></span>
        <span>Sub Area: <b>${i.sub_area ?? '-'}</b></span>
        <span>HR Site: <b>${i.hr_site ?? '-'}</b></span>
      </div>`;

    const k = d.kpi || {};
    const cards = [
      {l:'Total Hari',     v:num(k.total_hari),               cls:''},
      {l:'% Kehadiran',    v:(k.persen_kehadiran ?? 0)+'%',   cls:'ok'},
      {l:'Hadir',          v:num(k.hadir),                    cls:'ok'},
      {l:'Mangkir',        v:num(k.mangkir),                  cls:'bad'},
      {l:'Sakit',          v:num(k.sakit),                    cls:'warn'},
      {l:'Cuti',           v:num(k.cuti),                     cls:'info'},
      {l:'Hari Off',       v:num(k.off),                      cls:''},
      {l:'Telat',          v:num(k.telat),                    cls:'warn'},
      {l:'Total Jam Kerja',v:num(k.total_jam_kerja)+' j',     cls:'info'},
      {l:'Total Lembur',   v:num(k.total_lembur)+' j',        cls:'warn'},
    ];
    $('emp-kpi').innerHTML = cards.map(c => `
      <div class="kpi ${c.cls}"><div class="v">${c.v}</div><div class="l">${c.l}</div></div>`).join('');

    // Donut kategori
    const kt = d.kategori || [];
    empRender('emp_kategori', {type:'doughnut', data:{
      labels:kt.map(x=>x.label), datasets:[{data:kt.map(x=>+x.total), backgroundColor:PALETTE, borderWidth:0}]
    }, options:{...baseOpts, cutout:'58%', plugins:{legend:{position:'right',labels:{boxWidth:11,font:{size:10}}}}}});

    // Timeline jam kerja & lembur
    const tl = d.timeline || [];
    empRender('emp_timeline', {data:{
      labels:tl.map(x=>x.tanggal),
      datasets:[
        {type:'bar',  label:'Jam Kerja', data:tl.map(x=>+x.jam_kerja||0), backgroundColor:'#6366f1', borderRadius:3},
        {type:'line', label:'Lembur',    data:tl.map(x=>+x.jam_lembur||0), borderColor:'#f59e0b', tension:.3, pointRadius:3},
      ]
    }, options:{...baseOpts}});

    // Tabel riwayat
    $('emp-table').querySelector('tbody').innerHTML = tl.map(r => `<tr>
      <td>${fmtTgl(r.tanggal)}</td><td>${r.hari ?? ''}</td><td>${r.kode_absen ?? ''}</td><td>${r.shift ?? ''}</td>
      <td><span class="badge ${badge(r.kategori_absen)}">${r.kategori_absen ?? '-'}</span></td>
      <td>${r.jam_kerja ?? '-'}</td><td>${r.keterlambatan ?? '-'}</td><td>${r.jam_lembur ?? '-'}</td>
    </tr>`).join('') || '<tr><td colspan="8" style="text-align:center;padding:20px;color:var(--muted)">Tidak ada data pada rentang ini</td></tr>';
  } catch (e) {
    alert('Gagal memuat statistik karyawan: ' + e.message);
  } finally {
    loader.classList.add('hidden');
  }
}

function closeEmp() { $('emp-modal').classList.add('hidden'); empNik = null; }

/* Events fitur karyawan */
let empTmr;
$('emp-search').oninput = () => { clearTimeout(empTmr); empTmr = setTimeout(searchEmp, 300); };
$('emp-apply').onclick  = loadEmpStats;
$('emp-close').onclick  = closeEmp;
$('emp-modal').onclick  = (e) => { if (e.target.id === 'emp-modal') closeEmp(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeEmp(); closeEmpPopup(); } });

/* ---------- LIST ALFA ---------- */
async function loadListAlfa() {
  const d  = await api('list_alfa');
  const el = $('alfa-count');
  if (el) el.textContent = `${d.length} karyawan`;
  const tb = $('alfa-table').querySelector('tbody');
  tb.innerHTML = d.map((r, i) => `<tr>
    <td>${i+1}</td>
    <td class="emp-link" data-nik="${r.nik}" data-nama="${(r.nama??'').replace(/"/g,'&quot;')}">${r.nama ?? '-'}</td>
    <td>${r.nik}</td><td>${r.departemen ?? '-'}</td><td>${r.lokasi ?? '-'}</td>
    <td><span class="badge absen">${r.jumlah} hari</span></td>
    <td style="font-size:11px;color:var(--muted);max-width:300px;white-space:normal;line-height:1.6">${fmtTglList(r.tanggal_list)}</td>
  </tr>`).join('') || '<tr><td colspan="7" style="text-align:center;padding:20px;color:var(--muted)">Tidak ada karyawan alfa pada periode ini ✓</td></tr>';
}

/* ---------- LIST TERLAMBAT ---------- */
async function loadListTelat() {
  const d  = await api('list_telat');
  const el = $('telat-count');
  if (el) el.textContent = `${d.length} karyawan`;
  const tb = $('telat-table').querySelector('tbody');
  tb.innerHTML = d.map((r, i) => `<tr>
    <td>${i+1}</td>
    <td class="emp-link" data-nik="${r.nik}" data-nama="${(r.nama??'').replace(/"/g,'&quot;')}">${r.nama ?? '-'}</td>
    <td>${r.nik}</td><td>${r.departemen ?? '-'}</td><td>${r.lokasi ?? '-'}</td>
    <td><span class="badge warn-badge">${r.jumlah} hari</span></td>
    <td style="font-size:11px;color:var(--muted);max-width:220px;white-space:normal;line-height:1.6">${r.jenis_list ?? '-'}</td>
    <td style="font-size:11px;color:var(--muted);max-width:300px;white-space:normal;line-height:1.6">${fmtTglList(r.tanggal_list)}</td>
  </tr>`).join('') || '<tr><td colspan="8" style="text-align:center;padding:20px;color:var(--muted)">Tidak ada karyawan terlambat pada periode ini ✓</td></tr>';
}

/* ---------- DELEGATED CLICK — emp-link di semua tabel ---------- */
document.addEventListener('click', e => {
  /* Tutup popup saat klik di luar */
  if (!e.target.closest('#emp-action-popup') && !e.target.closest('.emp-item')) {
    closeEmpPopup();
  }
  /* Tutup search dropdown saat klik di luar */
  if (!e.target.closest('.search-wrap')) {
    $('emp-results').classList.add('hidden');
  }
  /* Klik pada .emp-link (nama karyawan di tabel) */
  const link = e.target.closest('.emp-link');
  if (link) {
    empAction(e, link.dataset.nik, link.dataset.nama);
  }
});

/* ---------- QUICK FILTERS ---------- */
function isoDate(d) { return d.toISOString().split('T')[0]; }

function setTahunIni() {
  const now = new Date();
  $('f-from').value = `${now.getFullYear()}-01-01`;
  $('f-to').value   = isoDate(now);
  loadAll();
}

function setXBulan() {
  const x   = Math.max(1, parseInt($('f-xbulan').value) || 3);
  const to  = new Date();
  const from = new Date(to);
  from.setMonth(from.getMonth() - x);
  $('f-from').value = isoDate(from);
  $('f-to').value   = isoDate(to);
  loadAll();
}

function setPeriodeIni() {
  /* Periode berjalan: tgl 11 bulan lalu s/d hari ini */
  const today = new Date();
  const from  = new Date(today.getFullYear(), today.getMonth() - 1, 11);
  $('f-from').value = isoDate(from);
  $('f-to').value   = isoDate(today);
  loadAll();
}

/* ---------- EVENTS ---------- */
$('btn-apply').onclick   = loadAll;
$('btn-refresh').onclick = loadAll;
$('btn-reset').onclick = () => {
  ['f-dept','f-lokasi','f-shift'].forEach(id => $(id).value = '');
  loadMeta().then(loadAll);
};
const tsEl = $('t-search');
if (tsEl) { let tmr; tsEl.oninput = () => { clearTimeout(tmr); tmr = setTimeout(loadTable, 350); }; }

(async () => { await loadMeta(); setPeriodeIni(); })();
