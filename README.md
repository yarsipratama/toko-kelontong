# Aplikasi Toko Kelontong

## 📋 Narasi Bisnis

**Toko Kelontong** adalah sistem informasi transaksi penjualan yang digunakan untuk mengelola operasional toko kelontong. Sistem ini memiliki dua pengguna, yaitu **Administrator** yang mengelola data master dan laporan, serta **Kasir** yang melayani transaksi penjualan.

### Alur Bisnis

1. **Manajemen Kategori & Produk** — Administrator mengelola data kategori dan produk. Setiap produk memiliki: kode, nama, kategori, harga beli, harga jual, stok, dan stok minimum.
2. **Manajemen Stok** — Administrator mencatat mutasi stok (barang masuk/keluar) selain penjualan. Sistem mencatat riwayat mutasi lengkap dengan user yang melakukan.
3. **Transaksi Penjualan** — Kasir membuat transaksi dengan mencari produk, memilih item, menentukan jumlah bayar, dan sistem menghitung kembalian secara otomatis.
4. **Riwayat & Void Transaksi** — Admin dapat melihat detail transaksi, mencetak struk, mengedit transaksi, serta menghapus (void) transaksi yang otomatis mengembalikan stok.
5. **Laporan & Ekspor** — Admin dapat melihat laporan penjualan per periode (hari/minggu/bulan/kustom), produk terlaris, serta mengekspor ke Excel dan PDF.
6. **Manajemen Pengguna** — Admin dapat menambah, mengedit, dan menghapus pengguna (kasir/admin).

---

## 🗃️ Entity Relationship Diagram (Crow's Foot)

```mermaid
erDiagram
    Categories ||--o{ Products : "memiliki"
    Products ||--o{ Transaction_Items : "terdapat dalam"
    Products ||--o{ Stock_Mutations : "dicatat"
    Transactions ||--o{ Transaction_Items : "terdiri dari"
    Pelanggan ||--o{ Transactions : "bertransaksi"
    Users ||--o{ Transactions : "melakukan"
    Users ||--o{ Stock_Mutations : "mencatat"

    Users {
        int id PK
        varchar username
        varchar password
        varchar nama_lengkap
        enum role
        timestamp created_at
    }

    Categories {
        int id PK
        varchar nama
        timestamp created_at
    }

    Products {
        int id PK
        varchar kode
        varchar nama
        int kategori_id FK
        decimal harga_beli
        decimal harga_jual
        int stok
        int stok_minimum
        timestamp created_at
        timestamp updated_at
    }

    Stock_Mutations {
        int id PK
        int produk_id FK
        enum tipe
        int qty
        varchar keterangan
        int user_id FK
        timestamp created_at
    }

    Pelanggan {
        int id_pelanggan PK
        varchar nama
        varchar no_telp
        text alamat
        timestamp created_at
    }

    Transactions {
        int id PK
        varchar no_transaksi
        int user_id FK
        int pelanggan_id FK
        decimal total
        decimal bayar
        decimal kembalian
        timestamp created_at
    }

    Transaction_Items {
        int id PK
        int transaksi_id FK
        int produk_id FK
        int qty
        decimal harga
        decimal subtotal
    }
```

**Keterangan Notasi Crow's Foot:**
- `||--o{` : Satu (mandatory) ke banyak (optional) — satu entitas memiliki banyak entitas lain.

---

## 📐 Proses Normalisasi (1NF, 2NF, 3NF)

### Unnormalized Form (UNF)

Satu tabel besar yang menyimpan semua data transaksi dengan *repeating group* (banyak produk dalam satu transaksi).

```
Transaksi (
    no_transaksi,
    tgl_transaksi,
    kasir,
    total_bayar,
    { kode_produk, nama_produk, qty, harga, subtotal }
)
```

---

### First Normal Form (1NF)

Menghilangkan *repeating group* dengan memisahkan data produk ke tabel detail. Setiap baris berisi nilai tunggal (atomik).

**Tabel Transaksi**
| id | no_transaksi | tgl_transaksi | kasir | total |
|---|---|---|---|---|
| 1 | TRX-20260701-ABC123 | 2026-07-01 | Administrator | 15000 |

**Tabel Detail_Transaksi**
| id | no_transaksi | kode_produk | nama_produk | qty | harga | subtotal |
|---|---|---|---|---|---|---|
| 1 | TRX-20260701-ABC123 | BRG001 | Indomie Goreng | 3 | 3500 | 10500 |
| 2 | TRX-20260701-ABC123 | BRG002 | Coca-Cola 390ml | 1 | 4500 | 4500 |

---

### Second Normal Form (2NF)

Menghilangkan **ketergantungan parsial** (*partial dependency*). Atribut `nama_produk` dan `harga` hanya bergantung pada `kode_produk`, bukan pada `no_transaksi`. Maka dipisah ke tabel `Products`.

**Tabel Products**
| id | kode | nama | harga_jual |
|---|---|---|---|
| 1 | BRG001 | Indomie Goreng | 3500 |
| 2 | BRG002 | Coca-Cola 390ml | 6000 |

**Tabel Transaction_Items**
| id | transaksi_id | produk_id | qty | harga | subtotal |
|---|---|---|---|---|---|
| 1 | 1 | 1 | 3 | 3500 | 10500 |
| 2 | 1 | 2 | 1 | 6000 | 6000 |

---

### Third Normal Form (3NF)

Menghilangkan **ketergantungan transitif** (*transitive dependency*). Atribut `kasir` pada tabel `Transaksi` bergantung pada `user_id`. Maka dipisah ke tabel `Users`.

**Tabel Users**
| id | username | nama_lengkap | role |
|---|---|---|---|
| 1 | admin | Administrator | admin |
| 2 | kasir | Kasir Toko | kasir |

**Tabel Transactions (3NF)**
| id | no_transaksi | user_id | total | bayar | kembalian |
|---|---|---|---|---|---|
| 1 | TRX-20260701-ABC123 | 1 | 15000 | 20000 | 5000 |

---

### Hasil Normalisasi (3NF) — 5 Tabel

| Tabel | Primary Key | Foreign Key |
|---|---|---|
| **Users** | id | - |
| **Categories** | id | - |
| **Pelanggan** | id_pelanggan | - |
| **Products** | id | kategori_id → Categories(id) |
| **Stock_Mutations** | id | produk_id → Products(id), user_id → Users(id) |
| **Transactions** | id | user_id → Users(id), pelanggan_id → Pelanggan(id_pelanggan) |
| **Transaction_Items** | id | transaksi_id → Transactions(id), produk_id → Products(id) |

---

## 💾 DDL (Data Definition Language)

Skema untuk MySQL/MariaDB:

```sql
CREATE DATABASE IF NOT EXISTS toko_kelontong;
USE toko_kelontong;

-- Tabel Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(50) NOT NULL UNIQUE,
    nama VARCHAR(200) NOT NULL,
    kategori_id INT NOT NULL,
    harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0,
    harga_jual DECIMAL(12,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Pelanggan
CREATE TABLE pelanggan (
    id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    no_telp VARCHAR(20),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Stock Mutations
CREATE TABLE stock_mutations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produk_id INT NOT NULL,
    tipe ENUM('masuk', 'keluar') NOT NULL,
    qty INT NOT NULL,
    keterangan VARCHAR(255),
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produk_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Transactions
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_transaksi VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    pelanggan_id INT NOT NULL DEFAULT 1,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
    kembalian DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id_pelanggan) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Transaction Items
CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    produk_id INT NOT NULL,
    qty INT NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (produk_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 📊 DML (Data Manipulation Language) — Data Dummy

```sql
USE toko_kelontong;

-- Data Users
INSERT INTO users (username, password, nama_lengkap, role) VALUES
('admin', MD5('admin123'), 'Administrator', 'admin'),
('kasir', MD5('kasir123'), 'Kasir Toko', 'kasir');

-- Data Categories
INSERT INTO categories (nama) VALUES
('Makanan Ringan'),
('Minuman'),
('Sembako'),
('Rokok'),
('Alat Tulis'),
('Perlengkapan Mandi');

-- Data Pelanggan
INSERT INTO pelanggan (nama, no_telp, alamat) VALUES
('Pelanggan Umum', '-', '-'),
('Budi Santoso', '081234567890', 'Jl. Merdeka No.1'),
('Siti Aminah', '081234567891', 'Jl. Kenanga No.5');

-- Data Products
INSERT INTO products (kode, nama, kategori_id, harga_beli, harga_jual, stok, stok_minimum) VALUES
('BRG001', 'Indomie Goreng', 1, 2500, 3500, 100, 20),
('BRG002', 'Coca-Cola 390ml', 2, 4500, 6000, 50, 10),
('BRG003', 'Beras 5kg', 3, 55000, 65000, 30, 5),
('BRG004', 'Sampoerna Mild 16', 4, 25000, 28000, 40, 10),
('BRG005', 'Pulpen Standard AE7', 5, 2000, 3000, 200, 30),
('BRG006', 'Sabun Lifebuoy 100gr', 6, 3500, 5000, 60, 15);
```

---

## ⚙️ Penggunaan

1. Jalankan **DDL** di atas untuk membuat database dan tabel.
2. Jalankan **DML** untuk mengisi data dummy.
3. Sesuaikan konfigurasi database di `config/database.php`.
4. Akses aplikasi melalui browser.
5. Login menggunakan kredensial:
   - **Admin:** `admin` / `admin123`
   - **Kasir:** `kasir` / `kasir123`
