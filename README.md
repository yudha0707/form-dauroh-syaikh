# Dauroh Kitab Syaikh Dr. Amin Al Anshori

Aplikasi pendaftaran peserta, kartu bukti QR Code, scan kedatangan ber-PIN, panel panitia, manajemen kuota, dan ekspor Excel (`.xlsx`).

## Setup Auto-Deploy ke Website Live (GitHub Actions + FTP)

Workflow sudah tersedia di `.github/workflows/deploy-ftp.yml`. Setiap kali Anda melakukan `git push` ke branch `main`, GitHub otomatis mengunggah pembaruan ke hosting **tanpa menghapus atau menimpa `data.sqlite` yang ada di server live**.

### 1. Tambahkan GitHub Secrets
Buka repository GitHub Anda, lalu masuk ke:
**Settings -> Secrets and variables -> Actions -> New repository secret**

Tambahkan 4 secret berikut:

| Name | Contoh Nilai | Keterangan |
|---|---|---|
| `FTP_SERVER` | `ftp.namadomain.com` | Alamat host/IP FTP dari cPanel/hosting |
| `FTP_USERNAME` | `user@namadomain.com` | Username akun FTP |
| `FTP_PASSWORD` | `password_ftp_anda` | Kata sandi akun FTP |
| `FTP_SERVER_DIR` | `/public_html/dauroh/` | Folder tujuan di hosting (**wajib diakhiri `/`**) |

> Catatan: Jika akun FTP sudah langsung mengarah ke folder tujuan (root akun FTP), isi `FTP_SERVER_DIR` dengan `./`.

### 2. Hubungkan Folder Lokal ke GitHub (Sekali Saja)
Jalankan perintah ini di dalam folder `dauroh-syaikh`:

```powershell
git init -b main
git add .
git commit -m "Initial commit aplikasi pendaftaran dauroh"
git remote add origin https://github.com/USERNAME/NAMA-REPO.git
git push -u origin main
```

### 3. Cara Update Website Selanjutnya
Cukup jalankan 3 perintah berikut setiap ada perubahan:

```powershell
git add .
git commit -m "Update tampilan atau fitur"
git push
```

Pantau proses deploy di tab **Actions** pada repository GitHub Anda.
