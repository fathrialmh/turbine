# Sistem Pencatatan turbine

## Setup Cepat (MAMP)

1. Buka `http://localhost:8888/phpMyAdmin5`
2. Import file `sql/database.sql`
3. Pastikan setting koneksi di `config/database.php`:
   - Host: `localhost`
   - Port: `8889`
   - User: `root`
   - Password: `root`
   - DB: `turbine_db`
4. Akses aplikasi: `http://localhost:8888/turbine`

## Login Default

- Username: `admin`
- Password: `admin123`

## Fitur

- Master barang, supplier, customer
- Barang masuk (lokal/impor) + update stok otomatis
- Surat jalan (kena pajak/tidak kena pajak), status `pending` / `in_progress` / `completed`
- Stok berkurang saat surat jalan dibuat
- Generate invoice hanya dari surat jalan `completed`
- Cetak surat jalan dan invoice ke PDF (DomPDF)
