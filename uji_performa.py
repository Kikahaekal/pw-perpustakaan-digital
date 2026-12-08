import os
import math
import time
import platform
import subprocess
import urllib.request
import urllib.error
from concurrent.futures import ThreadPoolExecutor, as_completed

# ==========================================
# KONFIGURASI PENGUJIAN PERFORMA (BOOKLET)
# ==========================================
TARGET_URL = "http://127.0.0.1:8000/"  # Ganti jika pakai domain Laragon (misal: http://booklet.test)
TOTAL_VIRTUAL_USERS = 100             # Jumlah virtual user simultan yang diuji
TIMEOUT_DETIK = 5                     # Batas waktu tunggu respons per request


def get_spesifikasi_server():
    os_info = f"{platform.system()} {platform.release()} ({platform.machine()})"
    cpu_cores = os.cpu_count() or 4
    cpu_name = platform.processor() or "Unknown CPU"
    ram_gb = 8.0

    # Deteksi detail CPU & RAM otomatis (khusus Windows)
    if platform.system() == "Windows":
        try:
            cmd_cpu = 'powershell -Command "(Get-CimInstance Win32_Processor).Name"'
            out_cpu = subprocess.check_output(cmd_cpu, shell=True, text=True).strip()
            if out_cpu:
                cpu_name = out_cpu

            cmd_ram = 'powershell -Command "[math]::Round((Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory / 1GB, 2)"'
            out_ram = subprocess.check_output(cmd_ram, shell=True, text=True).strip()
            if out_ram:
                ram_gb = float(out_ram)
        except Exception:
            pass

    return {
        "os": os_info,
        "cpu_name": cpu_name,
        "cpu_cores": cpu_cores,
        "ram_gb": ram_gb,
    }


def akses_halaman(user_id):
    mulai = time.perf_counter()
    try:
        req = urllib.request.Request(TARGET_URL, headers={"User-Agent": f"VirtualUser-{user_id}"})
        with urllib.request.urlopen(req, timeout=TIMEOUT_DETIK) as response:
            status_code = response.getcode()
            durasi = time.perf_counter() - mulai
            return (status_code < 400), durasi, status_code
    except Exception as e:
        durasi = time.perf_counter() - mulai
        return False, durasi, str(e)


def jalankan_pengujian():
    specs = get_spesifikasi_server()

    print("=" * 65)
    print("1. SPESIFIKASI KOMPUTER SERVER YANG DIUJI")
    print("=" * 65)
    print(f"Sistem Operasi  : {specs['os']}")
    print(f"Prosesor (CPU)  : {specs['cpu_name']} ({specs['cpu_cores']} Logical Cores)")
    print(f"Memori (RAM)    : {specs['ram_gb']} GB")
    print(f"Web Server & DB : PHP / Laravel 13 + MySQL (Localhost)")
    print(f"URL Target      : {TARGET_URL}\n")

    print("=" * 65)
    print(f"2. HASIL PENGUJIAN VIRTUAL USER ({TOTAL_VIRTUAL_USERS} USER SIMULTAN)")
    print("=" * 65)
    print("Sedang mengirim request simultan, harap tunggu...")

    berhasil = 0
    gagal = 0
    waktu_respons = []

    waktu_mulai_total = time.perf_counter()
    with ThreadPoolExecutor(max_workers=TOTAL_VIRTUAL_USERS) as executor:
        futures = [executor.submit(akses_halaman, i + 1) for i in range(TOTAL_VIRTUAL_USERS)]
        for future in as_completed(futures):
            sukses, durasi, _ = future.result()
            waktu_respons.append(durasi)
            if sukses:
                berhasil += 1
            else:
                gagal += 1

    total_waktu = time.perf_counter() - waktu_mulai_total
    rata_rata_ms = (sum(waktu_respons) / len(waktu_respons)) * 1000 if waktu_respons else 0
    persentase_sukses = (berhasil / TOTAL_VIRTUAL_USERS) * 100

    print(f"Total Virtual User      : {TOTAL_VIRTUAL_USERS} User")
    print(f"Virtual User Berhasil   : {berhasil} User ({persentase_sukses:.1f}%)")
    print(f"Virtual User Gagal      : {gagal} User ({100 - persentase_sukses:.1f}%)")
    print(f"Rata-rata Waktu Respons : {rata_rata_ms:.2f} ms")
    print(f"Total Waktu Eksekusi    : {total_waktu:.2f} detik\n")

    if berhasil == 0:
        print("[PERINGATAN] Semua request gagal! Pastikan server Laravel sudah menyala")
        print("             (jalankan 'php artisan serve' atau aktifkan Laragon/XAMPP).\n")

    print("=" * 65)
    print("3. ESTIMASI SPESIFIKASI SESUAI KELIPATAN JUMLAH USER")
    print("=" * 65)
    print(f"{'Kelipatan':<12} | {'Jumlah User':<13} | {'Estimasi CPU':<14} | {'Estimasi RAM':<12}")
    print("-" * 65)

    # Basis perhitungan kapasitas server saat ini (asumsi 100 user memakai ~2 Core & ~2 GB RAM efektif)
    kelipatan_list = [1, 2, 5, 10]
    for k in kelipatan_list:
        jml_user = TOTAL_VIRTUAL_USERS * k
        est_core = max(2, math.ceil(2 * (k * 0.75)))
        est_ram = max(4, math.ceil(2 * k + 2))  # +2 GB overhead OS & MySQL
        print(f"{k}x{'':<10} | {jml_user:<13} | {est_core} vCPU / Core | {est_ram} GB RAM")
    print("=" * 65)


if __name__ == "__main__":
    jalankan_pengujian()