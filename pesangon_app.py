from __future__ import annotations

from dataclasses import dataclass
from datetime import date
from io import BytesIO

import pandas as pd
import streamlit as st


@dataclass(frozen=True)
class TerminationReason:
    label: str
    severance_multiplier: float
    service_award_multiplier: float
    rights_multiplier: float = 1.0
    separation_pay: bool = False
    note: str = ""


REASONS: dict[str, TerminationReason] = {
    "merger_reorg": TerminationReason(
        "Penggabungan, peleburan, pengambilalihan, atau pemisahan perusahaan",
        1.0,
        1.0,
        note="Umumnya memakai 1x uang pesangon dan 1x uang penghargaan masa kerja.",
    ),
    "efficiency_prevent_loss": TerminationReason(
        "Efisiensi untuk mencegah kerugian",
        1.0,
        1.0,
        note="Dipakai untuk efisiensi yang dilakukan agar perusahaan tidak mengalami kerugian.",
    ),
    "efficiency_loss": TerminationReason(
        "Efisiensi karena perusahaan mengalami kerugian",
        0.5,
        1.0,
        note="Kerugian perusahaan membuat komponen pesangon menjadi 0,5x.",
    ),
    "closure_not_loss": TerminationReason(
        "Perusahaan tutup bukan karena kerugian",
        1.0,
        1.0,
    ),
    "closure_loss_force_majeure": TerminationReason(
        "Perusahaan tutup karena kerugian atau keadaan memaksa",
        0.5,
        1.0,
    ),
    "force_majeure_not_closed": TerminationReason(
        "Keadaan memaksa tetapi perusahaan tidak tutup",
        0.75,
        1.0,
    ),
    "pkpu_bankrupt": TerminationReason(
        "PKPU, pailit, atau perusahaan tidak dapat membayar utang",
        0.5,
        1.0,
    ),
    "worker_violation_warning": TerminationReason(
        "Pekerja melakukan pelanggaran setelah surat peringatan",
        0.5,
        1.0,
    ),
    "worker_resign": TerminationReason(
        "Mengundurkan diri secara sukarela",
        0.0,
        0.0,
        separation_pay=True,
        note="Pesangon dan UPMK tidak dihitung otomatis; isi uang pisah jika diatur di PK, PP, atau PKB.",
    ),
    "urgent_violation": TerminationReason(
        "Pekerja melakukan pelanggaran bersifat mendesak",
        0.0,
        0.0,
        separation_pay=True,
        note="Aplikasi hanya menghitung UPH dan uang pisah opsional.",
    ),
    "worker_request_proven": TerminationReason(
        "Permohonan PHK oleh pekerja karena pengusaha melakukan pelanggaran",
        1.0,
        1.0,
    ),
    "retirement": TerminationReason(
        "Pensiun",
        1.75,
        1.0,
    ),
    "death": TerminationReason(
        "Pekerja meninggal dunia",
        2.0,
        1.0,
    ),
    "long_illness": TerminationReason(
        "Sakit berkepanjangan atau cacat akibat kecelakaan kerja",
        2.0,
        1.0,
    ),
    "custom": TerminationReason(
        "Atur sendiri faktor pengali",
        1.0,
        1.0,
        note="Gunakan ini bila kasusnya diatur khusus dalam perjanjian kerja, PP, PKB, atau putusan.",
    ),
}


def rupiah(value: float) -> str:
    return "Rp " + f"{value:,.0f}".replace(",", ".")


def severance_months(years: int, months: int) -> int:
    total_months = years * 12 + months
    if total_months < 12:
        return 1
    if total_months < 24:
        return 2
    if total_months < 36:
        return 3
    if total_months < 48:
        return 4
    if total_months < 60:
        return 5
    if total_months < 72:
        return 6
    if total_months < 84:
        return 7
    if total_months < 96:
        return 8
    return 9


def service_award_months(years: int, months: int) -> int:
    total_months = years * 12 + months
    if total_months < 36:
        return 0
    if total_months < 72:
        return 2
    if total_months < 108:
        return 3
    if total_months < 144:
        return 4
    if total_months < 180:
        return 5
    if total_months < 216:
        return 6
    if total_months < 252:
        return 7
    if total_months < 288:
        return 8
    return 10


def tenure_from_dates(start: date, end: date) -> tuple[int, int, int]:
    if end < start:
        return 0, 0, 0
    years = end.year - start.year
    months = end.month - start.month
    days = end.day - start.day
    if days < 0:
        months -= 1
        previous_month = end.month - 1 or 12
        previous_year = end.year if end.month > 1 else end.year - 1
        days += (date(previous_year, previous_month % 12 + 1, 1) - date(previous_year, previous_month, 1)).days
    if months < 0:
        years -= 1
        months += 12
    return years, months, days


def pkwt_compensation_months(years: int, months: int) -> float:
    return (years * 12 + months) / 12


def result_excel_bytes(rows: list[dict[str, str | float]]) -> bytes:
    output = BytesIO()
    with pd.ExcelWriter(output, engine="openpyxl") as writer:
        pd.DataFrame(rows).to_excel(writer, index=False, sheet_name="Pesangon")
    return output.getvalue()


st.set_page_config(page_title="Kalkulator Pesangon", page_icon="ID", layout="wide")

st.markdown(
    """
    <style>
    .block-container {padding-top: 1.25rem; max-width: 1180px;}
    [data-testid="stMetric"] {
        background: #ffffff;
        border: 1px solid #d8dee4;
        border-radius: 8px;
        padding: 14px 16px;
    }
    [data-testid="stMetricValue"] {font-size: 1.45rem;}
    .source-box {
        border: 1px solid #d8dee4;
        border-radius: 8px;
        padding: 12px 14px;
        background: #f6f8fa;
        color: #24292f;
        font-size: .92rem;
    }
    </style>
    """,
    unsafe_allow_html=True,
)

st.title("Kalkulator Pesangon UU Cipta Kerja")
st.caption(
    "Estimasi hak pekerja berdasarkan skema PP No. 35 Tahun 2021. "
    "Hasil akhir tetap perlu dicocokkan dengan perjanjian kerja, peraturan perusahaan, PKB, dan kondisi kasus."
)

with st.sidebar:
    st.header("Data Dasar")
    contract_type = st.radio("Jenis hubungan kerja", ["PKWTT / Tetap", "PKWT / Kontrak"])
    basic_salary = st.number_input("Upah pokok bulanan", min_value=0, value=5_000_000, step=100_000)
    fixed_allowance = st.number_input("Tunjangan tetap bulanan", min_value=0, value=0, step=100_000)
    wage = basic_salary + fixed_allowance
    use_dates = st.toggle("Hitung masa kerja dari tanggal", value=False)
    if use_dates:
        start_date = st.date_input("Tanggal mulai kerja", value=date(2020, 1, 1))
        end_date = st.date_input("Tanggal PHK / berakhir kontrak", value=date.today())
        years, months, days = tenure_from_dates(start_date, end_date)
        if end_date < start_date:
            st.error("Tanggal akhir tidak boleh lebih awal dari tanggal mulai.")
    else:
        years = st.number_input("Masa kerja - tahun", min_value=0, value=5, step=1)
        months = st.number_input("Masa kerja - bulan tambahan", min_value=0, max_value=11, value=0, step=1)
        days = 0

st.subheader("Input Perhitungan")
left, right = st.columns([1.1, 1])

with left:
    if contract_type == "PKWTT / Tetap":
        selected_key = st.selectbox(
            "Alasan PHK",
            options=list(REASONS.keys()),
            format_func=lambda key: REASONS[key].label,
        )
        reason = REASONS[selected_key]
        severance_multiplier = reason.severance_multiplier
        service_multiplier = reason.service_award_multiplier

        if selected_key == "custom":
            col_a, col_b = st.columns(2)
            with col_a:
                severance_multiplier = st.number_input(
                    "Pengali uang pesangon",
                    min_value=0.0,
                    max_value=3.0,
                    value=1.0,
                    step=0.25,
                )
            with col_b:
                service_multiplier = st.number_input(
                    "Pengali UPMK",
                    min_value=0.0,
                    max_value=3.0,
                    value=1.0,
                    step=0.25,
                )

        unused_leave = st.number_input("Nilai cuti tahunan yang belum gugur", min_value=0, value=0, step=100_000)
        repatriation = st.number_input("Biaya pulang pekerja dan keluarga", min_value=0, value=0, step=100_000)
        other_rights = st.number_input("Hak lain dalam PK / PP / PKB", min_value=0, value=0, step=100_000)
        separation_pay = 0
        if reason.separation_pay or selected_key == "custom":
            separation_pay = st.number_input("Uang pisah", min_value=0, value=0, step=100_000)
    else:
        st.info("Untuk PKWT, aplikasi menghitung uang kompensasi proporsional berdasarkan masa kontrak.")
        unused_leave = st.number_input("Nilai cuti atau hak lain yang belum dibayar", min_value=0, value=0, step=100_000)
        repatriation = 0
        other_rights = 0
        separation_pay = 0

with right:
    st.markdown(
        """
        <div class="source-box">
        <b>Dasar tabel otomatis</b><br>
        Uang pesangon mengikuti rentang 1 sampai 9 bulan upah. Uang penghargaan masa kerja mulai dihitung
        sejak masa kerja 3 tahun, dengan rentang 2 sampai 10 bulan upah. Uang penggantian hak diisi manual
        karena tergantung hak aktual pekerja.
        </div>
        """,
        unsafe_allow_html=True,
    )
    st.write("")
    st.write(f"Upah sebulan yang dipakai: **{rupiah(wage)}**")
    st.write(f"Masa kerja: **{years} tahun {months} bulan {days} hari**")

if contract_type == "PKWTT / Tetap":
    base_severance_months = severance_months(int(years), int(months))
    base_service_months = service_award_months(int(years), int(months))
    severance_value = wage * base_severance_months * severance_multiplier
    service_value = wage * base_service_months * service_multiplier
    rights_value = unused_leave + repatriation + other_rights
    total_value = severance_value + service_value + rights_value + separation_pay

    st.subheader("Hasil Estimasi")
    m1, m2, m3, m4 = st.columns(4)
    m1.metric("Uang Pesangon", rupiah(severance_value), f"{base_severance_months} bulan x {severance_multiplier:g}")
    m2.metric("UPMK", rupiah(service_value), f"{base_service_months} bulan x {service_multiplier:g}")
    m3.metric("UPH + Uang Pisah", rupiah(rights_value + separation_pay))
    m4.metric("Total Estimasi", rupiah(total_value))

    detail_rows = [
        {
            "Komponen": "Uang Pesangon",
            "Rumus": f"{rupiah(wage)} x {base_severance_months} bulan x {severance_multiplier:g}",
            "Nilai": severance_value,
        },
        {
            "Komponen": "Uang Penghargaan Masa Kerja",
            "Rumus": f"{rupiah(wage)} x {base_service_months} bulan x {service_multiplier:g}",
            "Nilai": service_value,
        },
        {"Komponen": "Cuti belum gugur", "Rumus": "Diisi manual", "Nilai": unused_leave},
        {"Komponen": "Biaya pulang", "Rumus": "Diisi manual", "Nilai": repatriation},
        {"Komponen": "Hak lain", "Rumus": "Diisi manual", "Nilai": other_rights},
        {"Komponen": "Uang pisah", "Rumus": "Diisi manual bila berlaku", "Nilai": separation_pay},
        {"Komponen": "Total", "Rumus": "", "Nilai": total_value},
    ]
else:
    compensation_months = pkwt_compensation_months(int(years), int(months))
    compensation_value = wage * compensation_months
    total_value = compensation_value + unused_leave
    st.subheader("Hasil Estimasi")
    m1, m2, m3 = st.columns(3)
    m1.metric("Uang Kompensasi PKWT", rupiah(compensation_value), f"{compensation_months:g} bulan upah")
    m2.metric("Hak Lain", rupiah(unused_leave))
    m3.metric("Total Estimasi", rupiah(total_value))
    detail_rows = [
        {
            "Komponen": "Uang Kompensasi PKWT",
            "Rumus": f"{rupiah(wage)} x ({years * 12 + months} / 12)",
            "Nilai": compensation_value,
        },
        {"Komponen": "Hak lain", "Rumus": "Diisi manual", "Nilai": unused_leave},
        {"Komponen": "Total", "Rumus": "", "Nilai": total_value},
    ]

detail_df = pd.DataFrame(detail_rows)
display_df = detail_df.copy()
display_df["Nilai"] = display_df["Nilai"].map(rupiah)
st.dataframe(display_df, width="stretch", hide_index=True)

st.download_button(
    "Unduh rincian Excel",
    data=result_excel_bytes(detail_rows),
    file_name="rincian_pesangon.xlsx",
    mime="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    width="stretch",
)

with st.expander("Tabel bulan dasar yang dipakai"):
    col_a, col_b = st.columns(2)
    with col_a:
        st.write("Uang pesangon")
        st.dataframe(
            pd.DataFrame(
                [
                    ("< 1 tahun", 1),
                    ("1 s.d. < 2 tahun", 2),
                    ("2 s.d. < 3 tahun", 3),
                    ("3 s.d. < 4 tahun", 4),
                    ("4 s.d. < 5 tahun", 5),
                    ("5 s.d. < 6 tahun", 6),
                    ("6 s.d. < 7 tahun", 7),
                    ("7 s.d. < 8 tahun", 8),
                    (">= 8 tahun", 9),
                ],
                columns=["Masa kerja", "Bulan upah"],
            ),
            width="stretch",
            hide_index=True,
        )
    with col_b:
        st.write("Uang penghargaan masa kerja")
        st.dataframe(
            pd.DataFrame(
                [
                    ("< 3 tahun", 0),
                    ("3 s.d. < 6 tahun", 2),
                    ("6 s.d. < 9 tahun", 3),
                    ("9 s.d. < 12 tahun", 4),
                    ("12 s.d. < 15 tahun", 5),
                    ("15 s.d. < 18 tahun", 6),
                    ("18 s.d. < 21 tahun", 7),
                    ("21 s.d. < 24 tahun", 8),
                    (">= 24 tahun", 10),
                ],
                columns=["Masa kerja", "Bulan upah"],
            ),
            width="stretch",
            hide_index=True,
        )

st.warning(
    "Catatan: kalkulator ini adalah alat bantu estimasi, bukan nasihat hukum. "
    "Periksa lagi alasan PHK, status pekerja, PK/PP/PKB, dan komponen upah tetap sebelum dipakai untuk keputusan resmi."
)
