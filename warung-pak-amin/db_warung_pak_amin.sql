-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 21, 2026 at 01:36 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_warung_pak_amin`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_pesanan`, `id_produk`, `harga`, `jumlah`, `subtotal`) VALUES
(1, 1, 15, 150000.00, 1, 150000.00),
(2, 2, 15, 150000.00, 1, 150000.00),
(3, 3, 14, 16000.00, 1, 16000.00),
(4, 3, 13, 11000.00, 1, 11000.00);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `created_at`) VALUES
(1, 'Sembako', 'Kebutuhan pokok sehari-hari', '2026-09-24 03:27:52'),
(2, 'Minuman', 'Berbagai macam minuman', '2026-09-24 03:27:52'),
(3, 'Makanan', 'Makanan dan snack', '2026-09-24 03:27:52'),
(4, 'Kebutuhan Rumah Tangga', 'Produk kebutuhan rumah tangga', '2026-09-24 03:27:52'),
(5, 'Perawatan Diri', 'Produk untuk kebutuhan perawatan diri', '2026-09-24 03:27:52');

-- --------------------------------------------------------

--
-- Table structure for table `keranjang`
--

CREATE TABLE `keranjang` (
  `id_keranjang` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `keuangan`
--

CREATE TABLE `keuangan` (
  `id_keuangan` int(11) NOT NULL,
  `id_pesanan` int(11) DEFAULT NULL,
  `jenis` enum('pemasukan','pengeluaran') NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `jumlah` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tanggal` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `keuangan`
--

INSERT INTO `keuangan` (`id_keuangan`, `id_pesanan`, `jenis`, `kategori`, `keterangan`, `jumlah`, `tanggal`, `created_at`) VALUES
(1, 2, 'pemasukan', '', 'Pembayaran pesanan ORD-20261018090703-4', 150000.00, '2026-10-18', '2026-10-18 07:08:34'),
(2, 1, 'pemasukan', '', 'Pelunasan COD pesanan ORD-20261008055703-4', 150000.00, '2026-10-18', '2026-10-18 13:00:39'),
(3, 3, 'pemasukan', '', 'Pembayaran pesanan ORD-20261018150604-4', 27000.00, '2026-10-18', '2026-10-18 13:06:52');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `pesan` text NOT NULL,
  `status` enum('belum_dibaca','sudah_dibaca') NOT NULL DEFAULT 'belum_dibaca',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_user`, `judul`, `pesan`, `status`, `created_at`) VALUES
(1, 2, 'Notifikasi Uji Sistem', 'Jika pesan ini muncul di halaman notifikasi, penyimpanan notifikasi berhasil.', 'belum_dibaca', '2026-10-18 07:00:03'),
(2, 4, 'Pesanan Berhasil Dibuat', 'Pesanan ORD-20261018090703-4 berhasil dibuat. Total pesanan Rp 150.000. Silakan lakukan pembayaran untuk melanjutkan proses pesanan.', 'belum_dibaca', '2026-10-18 07:07:03'),
(3, 4, 'Bukti Pembayaran Diterima', 'Bukti pembayaran untuk pesanan ORD-20261018090703-4 berhasil dikirim dan sedang menunggu konfirmasi admin.', 'belum_dibaca', '2026-10-18 07:07:45'),
(4, 4, 'Pembayaran Berhasil', 'Pembayaran untuk pesanan ORD-20261018090703-4 telah disetujui. Pesanan kamu sedang diproses.', 'belum_dibaca', '2026-10-18 07:08:34'),
(5, 4, 'Pesanan Sedang Dikirim', 'Pesanan ORD-20261018090703-4 sedang dikirim. Mohon menunggu pesanan kamu tiba.', 'belum_dibaca', '2026-10-18 07:09:09'),
(6, 4, 'Pesanan Selesai', 'Pesanan ORD-20261018090703-4 telah selesai. Terima kasih telah berbelanja di Warung Pak Amin.', 'belum_dibaca', '2026-10-18 07:10:24'),
(7, 2, 'Tes Notifikasi', 'Berhasil! Sistem notifikasi Warung Pak Amin sudah terhubung.', 'belum_dibaca', '2026-10-18 12:50:12'),
(8, 2, 'Pembayaran Ditolak', 'Pembayaran kamu belum dapat disetujui. Silakan periksa kembali bukti pembayaran dan unggah ulang melalui halaman pembayaran.', 'belum_dibaca', '2026-10-18 12:51:05'),
(9, 4, 'Pembayaran COD Diterima', 'Pembayaran COD untuk pesanan ORD-20261008055703-4 telah dicatat lunas. Terima kasih telah berbelanja di Warung Pak Amin.', 'belum_dibaca', '2026-10-18 13:00:39'),
(10, 4, 'Pesanan Berhasil Dibuat', 'Pesanan ORD-20261018150604-4 berhasil dibuat. Total pesanan Rp 27.000. Silakan lakukan pembayaran untuk melanjutkan proses pesanan.', 'belum_dibaca', '2026-10-18 13:06:04'),
(11, 4, 'Bukti Pembayaran Diterima', 'Bukti pembayaran untuk pesanan ORD-20261018150604-4 berhasil dikirim dan sedang menunggu konfirmasi admin.', 'belum_dibaca', '2026-10-18 13:06:36'),
(12, 4, 'Pembayaran Berhasil', 'Pembayaran untuk pesanan ORD-20261018150604-4 telah disetujui. Pesanan kamu sedang diproses.', 'belum_dibaca', '2026-10-18 13:06:52'),
(13, 4, 'Pesanan Sedang Dikirim', 'Pesanan ORD-20261018150604-4 sedang dikirim. Mohon menunggu pesanan kamu tiba.', 'belum_dibaca', '2026-10-18 13:08:46'),
(14, 4, 'Pesanan Selesai', 'Pesanan ORD-20261018150604-4 telah selesai. Terima kasih telah berbelanja di Warung Pak Amin.', 'sudah_dibaca', '2026-10-18 13:08:59');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `metode_pembayaran` enum('COD','Transfer Bank','E-Wallet') NOT NULL,
  `jumlah_bayar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `tanggal_bayar` datetime DEFAULT NULL,
  `status_pembayaran` enum('Pending','Menunggu Konfirmasi','Lunas','Ditolak') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pesanan`, `metode_pembayaran`, `jumlah_bayar`, `bukti_pembayaran`, `tanggal_bayar`, `status_pembayaran`, `created_at`) VALUES
(1, 1, 'COD', 150000.00, NULL, '2026-10-18 20:00:39', 'Lunas', '2026-10-08 03:57:26'),
(2, 2, 'E-Wallet', 150000.00, 'bukti_2_1792307265_4a50bad5.jpg', '2026-10-18 14:08:34', 'Lunas', '2026-10-18 07:07:45'),
(3, 3, 'Transfer Bank', 27000.00, 'bukti_3_1792328796_77ac151b.jpg', '2026-10-18 20:06:52', 'Lunas', '2026-10-18 13:06:36');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id_pengaturan` int(11) NOT NULL,
  `nama_toko` varchar(150) NOT NULL,
  `nama_pemilik` varchar(150) DEFAULT NULL,
  `no_hp` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `bank` varchar(100) DEFAULT NULL,
  `no_rekening` varchar(100) DEFAULT NULL,
  `nama_rekening` varchar(150) DEFAULT NULL,
  `ewallet` varchar(100) DEFAULT NULL,
  `no_ewallet` varchar(100) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaturan`
--

INSERT INTO `pengaturan` (`id_pengaturan`, `nama_toko`, `nama_pemilik`, `no_hp`, `email`, `alamat`, `deskripsi`, `bank`, `no_rekening`, `nama_rekening`, `ewallet`, `no_ewallet`, `updated_at`) VALUES
(1, 'Warung Pak Amin', 'Pak Amin', '0812-3456-7890', 'warungpakamin@gmail.com', 'Alamat Warung Pak Amin', 'Warung kebutuhan sehari-hari dengan harga terjangkau.', 'BCA', '1234567890', 'Warung Pak Amin', 'DANA / OVO / GoPay', '0812-3456-7890', '2026-10-08 04:22:21');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `kode_pesanan` varchar(30) NOT NULL,
  `tanggal_pesanan` datetime DEFAULT current_timestamp(),
  `total_harga` decimal(15,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` enum('COD','Transfer Bank','E-Wallet') NOT NULL,
  `alamat_pengiriman` text NOT NULL,
  `status_pesanan` enum('Menunggu Pembayaran','Diproses','Dikemas','Dikirim','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Pembayaran',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_user`, `kode_pesanan`, `tanggal_pesanan`, `total_harga`, `metode_pembayaran`, `alamat_pengiriman`, `status_pesanan`, `created_at`) VALUES
(1, 4, 'ORD-20261008055703-4', '2026-10-08 10:57:03', 150000.00, 'COD', 'senen', 'Selesai', '2026-10-08 03:57:03'),
(2, 4, 'ORD-20261018090703-4', '2026-10-18 14:07:03', 150000.00, 'E-Wallet', 'senen', 'Selesai', '2026-10-18 07:07:03'),
(3, 4, 'ORD-20261018150604-4', '2026-10-18 20:06:04', 27000.00, 'Transfer Bank', 'senen', 'Selesai', '2026-10-18 13:06:04');

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id_produk` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_modal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `harga_jual` decimal(15,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_minimum` int(11) NOT NULL DEFAULT 5,
  `satuan` varchar(30) NOT NULL DEFAULT 'pcs',
  `gambar` varchar(255) DEFAULT NULL,
  `status` enum('aktif','tidak_aktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id_produk`, `id_kategori`, `nama_produk`, `deskripsi`, `harga_modal`, `harga_jual`, `stok`, `stok_minimum`, `satuan`, `gambar`, `status`, `created_at`) VALUES
(1, 1, 'Beras Premium 10 Kg', 'Beras premium berkualitas untuk kebutuhan sehari-hari.', 65000.00, 150000.00, 20, 5, 'pcs', 'produk_1792326931_51bfbc210b.jpg', 'aktif', '2026-09-24 03:27:52'),
(2, 1, 'Minyak Goreng 1 Liter', 'Minyak goreng berkualitas untuk kebutuhan memasak.', 15000.00, 18000.00, 30, 5, 'botol', 'produk_1792326864_a13b186037.jpg', 'aktif', '2026-09-24 03:27:52'),
(3, 1, 'Gula Pasir 1 Kg', 'Gula pasir putih berkualitas.', 13000.00, 16000.00, 25, 5, 'kg', 'produk_1792326839_d6086ccf1f.jpg', 'aktif', '2026-09-24 03:27:52'),
(4, 1, 'Telur Ayam 1 Kg', 'Telur ayam segar.', 27000.00, 30000.00, 15, 5, 'kg', 'produk_1792326813_e5eb6318c7.jpg', 'aktif', '2026-09-24 03:27:52'),
(5, 1, 'Tepung Terigu 1 Kg', 'Tepung terigu untuk berbagai kebutuhan masakan.', 10000.00, 13000.00, 20, 5, 'kg', 'produk_1792326790_8ab3856265.jpg', 'aktif', '2026-09-24 03:27:52'),
(6, 2, 'Air Mineral 600ml', 'Air mineral dalam kemasan.', 2500.00, 4000.00, 50, 10, 'botol', 'produk_1792326764_d6688c26e1.jpg', 'aktif', '2026-09-24 03:27:52'),
(7, 2, 'Teh Botol 450ml', 'Minuman teh siap minum.', 4000.00, 6000.00, 30, 5, 'botol', 'produk_1792326735_adcb494e76.jpg', 'aktif', '2026-09-24 03:27:52'),
(8, 2, 'Kopi Sachet', 'Kopi instan sachet.', 1500.00, 2500.00, 50, 10, 'pcs', 'produk_1792326707_4496daf924.jpg', 'aktif', '2026-09-24 03:27:52'),
(9, 3, 'Mie Instan', 'Mie instan berbagai rasa.', 2500.00, 3500.00, 50, 10, 'pcs', 'produk_1792326680_bb6bfae02f.jpg', 'aktif', '2026-09-24 03:27:52'),
(10, 3, 'Biskuit', 'Biskuit untuk camilan sehari-hari.', 7000.00, 10000.00, 20, 5, 'bungkus', 'produk_1792326652_5bc9d51e80.jpg', 'aktif', '2026-09-24 03:27:52'),
(11, 4, 'Sabun Mandi', 'Sabun mandi untuk kebutuhan sehari-hari.', 3000.00, 5000.00, 25, 5, 'pcs', 'produk_1792326626_93b2de739b.jpg', 'aktif', '2026-09-24 03:27:52'),
(12, 4, 'Deterjen 1 Kg', 'Deterjen untuk mencuci pakaian.', 15000.00, 19000.00, 15, 5, 'bungkus', 'produk_1792326602_016f95cc9c.jpg', 'aktif', '2026-09-24 03:27:52'),
(13, 5, 'Pasta Gigi', 'Pasta gigi untuk menjaga kebersihan gigi.', 8000.00, 11000.00, 19, 5, 'pcs', 'produk_1792326576_c5a614b658.jpg', 'aktif', '2026-09-24 03:27:52'),
(14, 5, 'Shampoo', 'Shampoo untuk kebutuhan perawatan rambut.', 12000.00, 16000.00, 19, 5, 'botol', 'produk_1792326516_a57aa11630.jpg', 'aktif', '2026-09-24 03:27:52'),
(15, 1, 'Beras Premium 5 kg', 'Beras tanpa kk', 85000.00, 150000.00, 10, 5, 'pcs', 'produk_1791379667_f2017a41.jpg', 'aktif', '2026-10-07 13:27:47');

-- --------------------------------------------------------

--
-- Table structure for table `stok`
--

CREATE TABLE `stok` (
  `id_stok` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `jenis` enum('masuk','keluar') NOT NULL,
  `jumlah` int(11) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `tanggal` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stok`
--

INSERT INTO `stok` (`id_stok`, `id_produk`, `jenis`, `jumlah`, `keterangan`, `tanggal`) VALUES
(1, 1, 'masuk', 20, 'Stok awal produk', '2026-09-24 10:27:52'),
(2, 2, 'masuk', 30, 'Stok awal produk', '2026-09-24 10:27:52'),
(3, 3, 'masuk', 25, 'Stok awal produk', '2026-09-24 10:27:52'),
(4, 4, 'masuk', 15, 'Stok awal produk', '2026-09-24 10:27:52'),
(5, 5, 'masuk', 20, 'Stok awal produk', '2026-09-24 10:27:52'),
(6, 6, 'masuk', 50, 'Stok awal produk', '2026-09-24 10:27:52'),
(7, 7, 'masuk', 30, 'Stok awal produk', '2026-09-24 10:27:52'),
(8, 8, 'masuk', 50, 'Stok awal produk', '2026-09-24 10:27:52'),
(9, 9, 'masuk', 50, 'Stok awal produk', '2026-09-24 10:27:52'),
(10, 10, 'masuk', 20, 'Stok awal produk', '2026-09-24 10:27:52'),
(11, 11, 'masuk', 25, 'Stok awal produk', '2026-09-24 10:27:52'),
(12, 12, 'masuk', 15, 'Stok awal produk', '2026-09-24 10:27:52'),
(13, 13, 'masuk', 20, 'Stok awal produk', '2026-09-24 10:27:52'),
(14, 14, 'masuk', 20, 'Stok awal produk', '2026-09-24 10:27:52'),
(15, 15, 'masuk', 10, 'Stok awal saat produk ditambahkan', '2026-10-07 20:27:47'),
(16, 15, 'masuk', 5, 'restock', '2026-10-08 10:28:08'),
(17, 15, 'keluar', 3, '', '2026-10-08 10:28:48'),
(18, 15, 'keluar', 1, 'Pesanan ORD-20261008055703-4', '2026-10-08 11:01:30'),
(19, 15, 'keluar', 1, 'Penjualan ORD-20261018090703-4', '2026-10-18 14:08:34'),
(20, 14, 'keluar', 1, 'Penjualan ORD-20261018150604-4', '2026-10-18 20:06:52'),
(21, 13, 'keluar', 1, 'Penjualan ORD-20261018150604-4', '2026-10-18 20:06:52');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `email`, `password`, `no_hp`, `alamat`, `role`, `status`, `created_at`) VALUES
(1, 'Administrator Warung Pak Amin', 'admin', 'admin@warungpakamin.com', '$2y$12$noeKGBUNSkgdf92GoUrbs.ym7Gq/wpIsANcco9dw4CK7lkknpCmgy', '081234567890', 'Alamat Warung Pak Amin', 'admin', 'aktif', '2026-09-24 03:27:52'),
(2, 'Member Demo', 'member', 'member@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llCz5Q7QJ8v0jZ4x1xqO6', '081298765432', 'Jakarta', 'member', 'aktif', '2026-09-24 03:27:52'),
(3, 'Mal', 'L', 'f@gmail.com', '$2y$10$QOTuSXbB6a5z9p4weASoHexDk5.kMa/EEUMagxSD2C8keLWhzShw.', '08123244123', 'kamboja', 'member', 'aktif', '2026-09-24 09:06:10'),
(4, 'kemaldavi', 'root', 'kemaldavi1212@gmail.com', '$2y$10$t0w5FgNA0C3NhCP9C7HE3e/bM0moc1AOJgQXJLeXsvpFx05cFhDTO', '08518238456', 'senen belok kiri', 'member', 'aktif', '2026-10-08 03:47:03');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id_wishlist` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id_wishlist`, `id_user`, `id_produk`, `created_at`) VALUES
(1, 4, 15, '2026-10-08 04:44:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_pesanan` (`id_pesanan`),
  ADD KEY `fk_detail_produk` (`id_produk`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD UNIQUE KEY `unique_keranjang` (`id_user`,`id_produk`),
  ADD KEY `fk_keranjang_produk` (`id_produk`);

--
-- Indexes for table `keuangan`
--
ALTER TABLE `keuangan`
  ADD PRIMARY KEY (`id_keuangan`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `fk_notifikasi_user` (`id_user`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `fk_pembayaran_pesanan` (`id_pesanan`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id_pengaturan`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD KEY `fk_pesanan_user` (`id_user`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD KEY `fk_produk_kategori` (`id_kategori`);

--
-- Indexes for table `stok`
--
ALTER TABLE `stok`
  ADD PRIMARY KEY (`id_stok`),
  ADD KEY `fk_stok_produk` (`id_produk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id_wishlist`),
  ADD UNIQUE KEY `unique_wishlist` (`id_user`,`id_produk`),
  ADD KEY `fk_wishlist_produk` (`id_produk`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id_keranjang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `keuangan`
--
ALTER TABLE `keuangan`
  MODIFY `id_keuangan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id_pengaturan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `stok`
--
ALTER TABLE `stok`
  MODIFY `id_stok` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id_wishlist` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE;

--
-- Constraints for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD CONSTRAINT `fk_keranjang_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_keranjang_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notifikasi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `stok`
--
ALTER TABLE `stok`
  ADD CONSTRAINT `fk_stok_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `fk_wishlist_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
