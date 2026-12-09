<?php

namespace Database\Seeders;

use App\Models\Tooltip;
use Illuminate\Database\Seeder;

class TooltipKontenSeeder extends Seeder
{
    public function run(): void
    {
        $tooltips = [

            // ── ITEM (Master Barang) ──────────────────────────────────────────
            [
                'key'     => 'item.kode_item',
                'title'   => 'Kode Item',
                'content' => 'Kode unik untuk item ini (contoh: BB-001). Otomatis uppercase. Tidak boleh sama dengan item lain. Dipakai di barcode, laporan stok, dan PO.',
                'modul'   => 'item',
                'urutan'  => 1,
            ],
            [
                'key'     => 'item.tipe',
                'title'   => 'Tipe Item',
                'content' => 'Menentukan di mana item muncul: Bahan Baku = stok produksi; Produk Jadi = tampil di POS untuk dijual; Kemasan = plastik/kardus; Lainnya = item di luar 3 kategori di atas.',
                'modul'   => 'item',
                'urutan'  => 2,
            ],
            [
                'key'     => 'item.item_category_id',
                'title'   => 'Kategori Item',
                'content' => 'Kategori untuk pengelompokan di laporan stok dan filter. Contoh: Daging Segar, Bumbu, Kemasan Plastik. Bisa tambah kategori baru langsung di form ini.',
                'modul'   => 'item',
                'urutan'  => 3,
            ],
            [
                'key'     => 'item.harga_beli_terakhir',
                'title'   => 'Harga Beli Terakhir',
                'content' => 'Snapshot harga beli terakhir dari vendor. Digunakan sebagai harga default saat membuat PO baru dan sebagai acuan biaya variabel di kalkulasi BEP. Otomatis diperbarui setiap PO diterima.',
                'modul'   => 'item',
                'urutan'  => 4,
            ],
            [
                'key'     => 'item.harga_jual',
                'title'   => 'Harga Jual',
                'content' => 'Harga jual default yang muncul di POS saat item ini dipilih. Bisa di-override per transaksi di POS. Digunakan juga sebagai acuan harga jual di kalkulasi BEP.',
                'modul'   => 'item',
                'urutan'  => 5,
            ],
            [
                'key'     => 'item.qty_minimum',
                'title'   => 'Qty Minimum (Stok Alert)',
                'content' => 'Jika stok di suatu lokasi turun di bawah nilai ini, sistem otomatis kirim notifikasi peringatan ke Manajer Cabang dan Admin Gudang. Isi 0 untuk nonaktifkan alert.',
                'modul'   => 'item',
                'urutan'  => 6,
            ],
            // ── Sprint Unit Family (2026-10-02): unit_beli/isi_per_unit_beli ──
            [
                'key'     => 'item.unit_beli',
                'title'   => 'Unit Beli',
                'content' => 'Opsional. Isi kalau kamu beli item ini dalam pack/karung/dus, bukan satuan pakai langsung (contoh: cup dibeli per pack). Nanti di form Pembelian & Adjustment Stok, kamu bisa input jumlah dalam unit ini dan sistem otomatis hitung ke satuan pakai. Kosongkan kalau selalu beli & pakai dalam satuan yang sama.',
                'modul'   => 'item',
                'urutan'  => 7,
            ],
            [
                'key'     => 'item.isi_per_unit_beli',
                'title'   => 'Isi per Unit Beli',
                'content' => 'Berapa satuan pakai dalam 1 Unit Beli (contoh: 1 pack = 100 pcs, isi 100). Wajib diisi bersamaan dengan Unit Beli — kalau salah satu diisi, satunya wajib diisi juga.',
                'modul'   => 'item',
                'urutan'  => 8,
            ],
            // ===== Roastery V2 Minggu 1-2 (2026-09-26): Master Petani =====
            ['key' => 'petani.nama_kebun', 'title' => 'Nama Kebun', 'modul' => 'roastery', 'urutan' => 1,
             'content' => 'Nama atau lokasi kebun asal buah kopi (mis. "Kebun Sidikalang Atas"). Membantu melacak asal biji sampai ke produk jadi, penting untuk produk specialty seperti Wine/Honey.'],
            ['key' => 'petani.koordinat', 'title' => 'Koordinat GPS', 'modul' => 'roastery', 'urutan' => 2,
             'content' => 'Opsional. Lokasi kebun dalam format desimal (Latitude, Longitude), mis. -6.1754, 106.8272. Bisa diambil dari Google Maps (klik kanan lokasi → salin koordinat). Berguna untuk pemetaan sumber kopi di masa depan.'],

            // ===== Roastery V2 Minggu 2-3 (2026-09-27): Beli Buah Kopi =====
            ['key' => 'beli-cherry.jenis_buah', 'title' => 'Jenis Buah', 'modul' => 'roastery', 'urutan' => 3,
             'content' => 'Varietas buah kopi yang dibeli — Arabika atau Robusta. Menentukan item cherry mana yang stoknya bertambah saat diterima.'],
            ['key' => 'beli-cherry.kualitas_grade', 'title' => 'Grade Kualitas', 'modul' => 'roastery', 'urutan' => 4,
             'content' => 'Opsional. Penilaian kualitas petik dari petani/penyortir lapangan — A (petik merah penuh, terbaik), B (campuran matang-agak muda), C (kualitas standar/campuran). Belum memengaruhi harga otomatis, hanya catatan.'],
            ['key' => 'beli-cherry.qty_terima_kg', 'title' => 'Qty Terima (kg)', 'modul' => 'roastery', 'urutan' => 5,
             'content' => 'Berat cherry yang benar-benar diterima & ditimbang ulang saat tiba di roastery — bisa lebih kecil dari qty saat dipesan karena susut air selama perjalanan atau sortir awal. Angka inilah yang menambah stok, bukan qty pesanan.'],

            // ===== Roastery V2 Minggu 3-4 (2026-09-28): Processing Batch =====
            ['key' => 'processing-batch.processing_method', 'title' => 'Processing Method', 'modul' => 'roastery', 'urutan' => 6,
             'content' => 'Washed: kulit & daging buah dikupas sebelum fermentasi singkat, rasa bersih. Natural: buah utuh dikeringkan dengan daging buah masih menempel, rasa manis/kompleks. Honey: sebagian daging buah (mucilage) disisakan saat drying. Wine/Anaerobic: fermentasi tertutup tanpa oksigen sebelum drying, proses specialty. Honey & Wine lewat tahap Fermentasi dulu; Washed & Natural langsung ke Drying.'],
            ['key' => 'processing-batch.fermentasi_suhu', 'title' => 'Suhu Fermentasi', 'modul' => 'roastery', 'urutan' => 7,
             'content' => 'Rekomendasi umum 18-25°C untuk fermentasi terkontrol (Honey/Wine). Suhu terlalu tinggi berisiko over-fermented (rasa asam/busuk), terlalu rendah memperlambat proses. Sesuaikan dengan kondisi lapangan Anda.'],
            ['key' => 'processing-batch.yield_percent', 'title' => 'Yield', 'modul' => 'roastery', 'urutan' => 8,
             'content' => 'Persentase green bean final terhadap berat cherry awal (green ÷ cherry × 100%). Cherry kehilangan berat besar selama proses (kulit, daging buah, air, parchment) — yield normal cherry→green umumnya sekitar 15-20% (berbeda dari yield roasting green→roasted yang ~80-85%, karena cherry basah jauh lebih berat dari biji keringnya).'],

            // ===== Roastery V2 Minggu 4-5 (2026-09-29): Upgrade Roasting + Grinding =====
            ['key' => 'roastery_batch.green_bean_source', 'title' => 'Sumber Green Bean', 'modul' => 'roastery', 'urutan' => 9,
             'content' => 'In-House: green bean hasil Processing Batch sendiri (cherry petani → green). Beli Langsung: green bean dibeli langsung dari supplier lewat Purchase Order, tanpa lewat processing sendiri. Stok Sedia/Manual: sisa stok lama atau input manual tanpa link sumber. Cost roasting tetap dihitung otomatis dari FIFO stok green bean-nya, tidak dipengaruhi pilihan sumber ini — field ini murni untuk pelacakan asal.'],
            ['key' => 'grinding.grind_size', 'title' => 'Grind Size', 'modul' => 'roastery', 'urutan' => 10,
             'content' => 'Tingkat kehalusan gilingan biji, dari kasar ke halus: Extra Coarse (cold brew), Coarse (French Press), Medium (drip/manual brew, paling umum), Fine (espresso), Extra Fine (Turkish/tubruk halus). Menentukan item ground mana yang stoknya bertambah.'],
            ['key' => 'grinding.cost_per_kg', 'title' => 'Cost per kg Ground', 'modul' => 'roastery', 'urutan' => 11,
             'content' => 'Diwariskan dari cost roasted whole bean yang digiling (FIFO), ditambah proporsional kehilangan berat waste giling. Tidak diinput manual.'],

            // ===== Roastery V2 Minggu 5-6 (2026-09-30): Packing Batch =====
            ['key' => 'packing-batch.target_pack_size', 'title' => 'Ukuran Pack', 'modul' => 'roastery', 'urutan' => 12,
             'content' => '250 g, 500 g, atau 1 kg — menentukan berat per pack dan item pack retail mana yang stoknya bertambah. Owner bisa menyesuaikan harga jual tiap ukuran di menu Master Barang.'],
            ['key' => 'packing-batch.cost_per_pack', 'title' => 'Cost per Pack', 'modul' => 'roastery', 'urutan' => 13,
             'content' => 'Cost/kg sumber (FIFO aktual dari curah/ground yang dipakai) dikali berat pack, ditambah biaya packaging default Rp2.000/pack (kemasan+label). Bandingkan dengan Harga Jual di bawahnya untuk cek margin.'],

            // ===== Roastery V2 Minggu 6-7 (2026-09-30): POS Roastery Multi-Kanal =====
            ['key' => 'pos.customer_type', 'title' => 'Jenis Pembeli', 'modul' => 'penjualan', 'urutan' => 20,
             'content' => 'Retail: pembeli datang langsung (harga normal). Wholesale: pembeli B2B seperti cafe lain/reseller (dicatat terpisah untuk laporan, harga masih sama — diskon manual kalau perlu). Internal: dikirim ke salah satu outlet {nama_singkat} — transaksi ini DICATAT DUA KALI (pendapatan di Roastery + jadi biaya/stok masuk di outlet tujuan), sesuai keputusan Owner.'],
            ['key' => 'pos.outlet_tujuan', 'title' => 'Outlet Tujuan', 'modul' => 'penjualan', 'urutan' => 21,
             'content' => 'Wajib diisi kalau Jenis Pembeli = Internal. Pilih outlet {nama_singkat} yang menerima kiriman. Otomatis: stok pack masuk di outlet tujuan (harga beli = harga jual roastery) dan Kas Tunai outlet tujuan berkurang senilai transaksi. Kalau order dibatalkan, semuanya dibalik (dibatalkan ditolak bila stok di outlet sudah terpakai).'],

            // ===== 4.52 (2026-11-07): kunci Harga/Unit di POS =====
            ['key' => 'pos.harga_unit', 'title' => 'Harga/Unit Terkunci', 'modul' => 'penjualan', 'urutan' => 22,
             'content' => 'Kolom Harga/Unit terisi otomatis dari harga produk (harga cabang atau harga varian) dan terkunci (ikon gembok). Hanya akun yang dicentang izin "Ubah Harga Jual di POS" di menu Role & Hak Akses yang bisa mengubahnya — Owner selalu bisa. Server juga memakai harga produk kalau akun tidak berizin. Untuk potongan harga, pakai kolom Diskon. Klik produk yang sama lagi menambah Qty (bukan baris baru), kecuali baris itu sudah punya catatan item.'],

            // ===== Audit retroaktif 3.8 (2026-09-24): 6 menu form kompleks =====
            ['key' => 'supplier.kode_supplier', 'title' => 'Kode Supplier', 'modul' => 'pembelian', 'urutan' => 1,
             'content' => 'Kode singkat unik untuk supplier (mis. SUP-001). Muncul di Purchase Order dan laporan pembelian, jadi buat yang mudah dikenali dan tidak diubah-ubah.'],
            ['key' => 'supplier.kontak_person', 'title' => 'Kontak Person', 'modul' => 'pembelian', 'urutan' => 2,
             'content' => 'Nama orang yang dihubungi untuk pesanan (mis. sales petani/agen green bean atau distributor susu). Telepon di bawahnya sebaiknya nomor orang ini agar PO bisa langsung dikonfirmasi.'],
            ['key' => 'supplier.is_active', 'title' => 'Supplier Aktif', 'modul' => 'pembelian', 'urutan' => 3,
             'content' => 'Supplier nonaktif tidak muncul di pilihan saat membuat PO baru, tetapi riwayat PO lama tetap tersimpan. Nonaktifkan, jangan hapus, kalau berhenti bekerja sama.'],

            ['key' => 'kategori_transaksi.tipe', 'title' => 'Tipe Kategori', 'modul' => 'keuangan', 'urutan' => 1,
             'content' => 'Pemasukan = hanya muncul saat mencatat uang masuk (mis. Penjualan). Pengeluaran = hanya untuk uang keluar (mis. Pembelian Bahan, Gaji). Keduanya = bisa dipakai di dua arah (mis. Lain-lain).'],
            ['key' => 'kategori_transaksi.parent', 'title' => 'Kategori Induk', 'modul' => 'keuangan', 'urutan' => 2,
             'content' => 'Kosongkan untuk kategori utama. Pilih induk kalau ini sub-kategori (mis. "Listrik" di bawah "Biaya Operasional"); laporan menjumlahkan sub-kategori ke induknya.'],
            ['key' => 'kategori_transaksi.urutan', 'title' => 'Urutan', 'modul' => 'keuangan', 'urutan' => 3,
             'content' => 'Angka pengurut tampilan di dropdown dan laporan. Angka kecil tampil lebih dulu. Tidak memengaruhi perhitungan.'],
            ['key' => 'kategori_transaksi.kode_akun_coa', 'title' => 'Kode Akun COA', 'modul' => 'keuangan', 'urutan' => 4,
             'content' => 'Memetakan kategori ini ke akun di Chart of Accounts supaya masuk ke pos yang benar di Laba Rugi Formal, Neraca, dan Buku Besar. Kosong = belum dipetakan (laporan akuntansi menandainya). Mengubahnya tidak mengubah transaksi lama secara otomatis.'],
            ['key' => 'kategori_transaksi.tipe_biaya', 'title' => 'Tipe Biaya', 'modul' => 'keuangan', 'urutan' => 5,
             'content' => 'Tetap = biaya yang jumlahnya relatif sama tiap bulan (sewa, gaji tetap). Variabel = berubah mengikuti penjualan (bahan baku, kemasan). Dipakai perhitungan BEP.'],

            ['key' => 'resep_bumbu.jenis_olahan', 'title' => 'Jenis Menu Induk', 'modul' => 'penjualan', 'urutan' => 1,
             'content' => 'Mengelompokkan resep ke jenis menu (mis. Racikan Kopi, Manual Brew, Kitchen). Opsional; hanya untuk pengelompokan.'],
            ['key' => 'resep_bumbu.takaran', 'title' => 'Takaran per Unit', 'modul' => 'penjualan', 'urutan' => 2,
             'content' => 'Jumlah bahan untuk 1 unit produk (mis. 18 untuk 18 gram biji per gelas), dalam satuan yang dipilih di sebelahnya. Sistem mengonversi otomatis ke satuan stok bahan saat memotong stok.'],
            ['key' => 'resep_bumbu.satuan', 'title' => 'Satuan Takaran', 'modul' => 'penjualan', 'urutan' => 3,
             'content' => 'Satuan angka takaran, bukan satuan stok. gram/ml dibagi 1000 (jadi kg/liter), ons dibagi 10, kg dipakai apa adanya. Contoh: susu bersatuan liter, takaran 150 ml = 0,15 liter terpotong.'],
            // Sprint Fix (2026-10-02): kolom "Harga Beli (Modal)" Master Bumbu Pusat.
            ['key' => 'resep_bumbu.harga_beli_modal', 'title' => 'Harga Beli (Modal)', 'modul' => 'penjualan', 'urutan' => 5,
             'content' => 'Harga Beli Terakhir bahan ini di Master Barang (modal produksi) — BUKAN harga jual ke customer. Dipakai untuk hitung biaya resep, bukan harga di POS.'],

            ['key' => 'loyalty.tipe_program', 'title' => 'Tipe Program', 'modul' => 'loyalty', 'urutan' => 1,
             'content' => 'Auto-Track = kemajuan pelanggan dihitung otomatis dari transaksi POS (mis. belanja kumulatif Rp500.000). Event-Based = pelanggan mengklaim manual dengan bukti (mis. posting di media sosial), lalu Owner/Admin Pusat menyetujui; 1x per pelanggan.'],
            ['key' => 'loyalty.target', 'title' => 'Target', 'modul' => 'loyalty', 'urutan' => 2,
             'content' => 'Angka yang harus dicapai pelanggan untuk mendapat hadiah. Satuannya mengikuti Basis Perhitungan (Rp untuk total belanja, atau jumlah transaksi).'],
            ['key' => 'loyalty.nominal_voucher', 'title' => 'Nominal Voucher Default', 'modul' => 'loyalty', 'urutan' => 3,
             'content' => 'Nilai voucher yang terisi otomatis saat klaim disetujui (Event-Based). Bisa diubah per klaim saat approve.'],
            ['key' => 'loyalty.tipe_item', 'title' => 'Tipe Order Dihitung', 'modul' => 'loyalty', 'urutan' => 4,
             'content' => 'Jenis transaksi yang ikut dihitung. Untuk {nama_singkat} pilih Penjualan. Opsi Jasa Giling adalah warisan sistem lama dan tidak dipakai.'],
            ['key' => 'loyalty.sumber_data', 'title' => 'Basis Perhitungan', 'modul' => 'loyalty', 'urutan' => 5,
             'content' => 'Total Belanja (Rp) = jumlah rupiah transaksi pelanggan. Jumlah Transaksi = banyaknya kunjungan/order. Opsi berat gilingan (kg) adalah warisan lama. Menentukan satuan Target.'],

            ['key' => 'transfer_antar_kas.kas_asal', 'title' => 'Kas Asal', 'modul' => 'keuangan', 'urutan' => 1,
             'content' => 'Kas yang saldonya berkurang (mis. Kas Tunai outlet saat menyetor ke bank). Harus satu cabang dengan Kas Tujuan; untuk antar cabang gunakan menu Transfer / Perpindahan Dana.'],
            ['key' => 'transfer_antar_kas.kas_tujuan', 'title' => 'Kas Tujuan', 'modul' => 'keuangan', 'urutan' => 2,
             'content' => 'Kas yang saldonya bertambah (mis. Kas Transfer/Bank). Tidak boleh sama dengan Kas Asal. Saldo kedua kas berubah langsung saat disimpan, tanpa persetujuan.'],

            ['key' => 'transfer_dana.kas_asal', 'title' => 'Kas Asal', 'modul' => 'keuangan', 'urutan' => 1,
             'content' => 'Kas pengirim dana (mis. Kas Tunai Outlet 1 untuk setoran ke pusat). Saldo berkurang saat transfer dibuat.'],
            ['key' => 'transfer_dana.cabang_tujuan', 'title' => 'Cabang Tujuan', 'modul' => 'keuangan', 'urutan' => 2,
             'content' => 'Cabang/kantor penerima dana (mis. {nama_singkat} Pusat). Penerima harus menyetujui dulu; setelah diterima baru saldo Kas Tujuan bertambah.'],
            ['key' => 'transfer_dana.kas_tujuan', 'title' => 'Kas Tujuan', 'modul' => 'keuangan', 'urutan' => 3,
             'content' => 'Kas di cabang tujuan yang akan menerima dana setelah transfer disetujui.'],
            ['key' => 'transfer_dana.keterangan', 'title' => 'Keterangan', 'modul' => 'keuangan', 'urutan' => 4,
             'content' => 'Tujuan transfer yang jelas (mis. "Setoran penjualan 24 Sep OUT001" atau "Modal operasional bulan Oktober") agar mudah diaudit. Wajib diisi; bukti transfer diunggah di bawahnya.'],

            // ===== Polish (2026-09-24): 4 menu yang tadinya di-skip (field disesuaikan form nyata) =====
            ['key' => 'pelanggan.kode_pelanggan', 'title' => 'Kode Pelanggan', 'modul' => 'pelanggan', 'urutan' => 1,
             'content' => 'Kode unik pelanggan (terisi otomatis). Boleh diganti selama belum dipakai pelanggan lain. Dipakai di riwayat order dan program loyalty.'],
            ['key' => 'pelanggan.telepon', 'title' => 'Telepon / WhatsApp', 'modul' => 'pelanggan', 'urutan' => 2,
             'content' => 'Nomor HP atau WhatsApp pelanggan. Opsional, tapi sangat berguna untuk menghubungi pelanggan (info promo, klaim loyalty) dan mengenali pelanggan yang sama saat transaksi berikutnya.'],
            ['key' => 'pelanggan.alamat', 'title' => 'Alamat', 'modul' => 'pelanggan', 'urutan' => 3,
             'content' => 'Opsional. Isi kalau pelanggan sering minta antar atau untuk keperluan pemasaran/pengiriman biji kopi (roasted bean).'],

            ['key' => 'stock_request.catatan', 'title' => 'Catatan Permintaan', 'modul' => 'stok', 'urutan' => 1,
             'content' => 'Opsional. Jelaskan alasan atau urgensi ke Gudang Pusat, mis. "stok susu hampir habis, tolong dikirim sebelum weekend" atau "persiapan event". Permintaan dikirim ke Gudang Pusat untuk disetujui lalu dikirim lewat Transfer Stok.'],
            ['key' => 'stock_request.daftar_item', 'title' => 'Daftar Item yang Diminta', 'modul' => 'stok', 'urutan' => 2,
             'content' => 'Pilih item dan jumlah yang dibutuhkan cabang Anda (mis. roasted curah, susu, cup). Gudang Pusat boleh menyetujui jumlah lebih kecil sesuai stok yang tersedia. Satuan mengikuti master barang.'],

            ['key' => 'pemakaian_perlengkapan.item', 'title' => 'Item Perlengkapan', 'modul' => 'stok', 'urutan' => 1,
             'content' => 'Pilih perlengkapan operasional yang dipakai (mis. sabun cuci, tisu, kain lap). Hanya item berjenis Perlengkapan yang muncul; bahan baku menu terpotong otomatis lewat resep, bukan lewat form ini.'],
            ['key' => 'pemakaian_perlengkapan.cabang', 'title' => 'Cabang', 'modul' => 'stok', 'urutan' => 2,
             'content' => 'Cabang tempat perlengkapan dipakai. Stok cabang inilah yang berkurang.'],
            ['key' => 'pemakaian_perlengkapan.qty', 'title' => 'Qty Dipakai', 'modul' => 'stok', 'urutan' => 3,
             'content' => 'Jumlah yang dipakai, dalam satuan item. Nilainya dicatat untuk laporan pemakaian perlengkapan.'],
            ['key' => 'pemakaian_perlengkapan.tanggal', 'title' => 'Tanggal Pemakaian', 'modul' => 'stok', 'urutan' => 4,
             'content' => 'Tanggal perlengkapan benar-benar dipakai (bukan tanggal input). Menentukan periode di laporan pemakaian.'],
            ['key' => 'pemakaian_perlengkapan.keterangan', 'title' => 'Keterangan', 'modul' => 'stok', 'urutan' => 5,
             'content' => 'Opsional. Contoh: "cleaning mendalam mesin espresso" atau "ganti stok bar". Bantu penelusuran kalau pemakaian terlihat tinggi.'],

            ['key' => 'evaluasi.cabang_periode', 'title' => 'Cabang Periode Penilaian', 'modul' => 'evaluasi', 'urutan' => 10,
             'content' => 'Cabang yang karyawannya dinilai pada periode ini. Periode ini khusus untuk cabang yang dipilih.'],
            ['key' => 'evaluasi.tanggal_mulai', 'title' => 'Tanggal Mulai', 'modul' => 'evaluasi', 'urutan' => 11,
             'content' => 'Awal masa kerja/performa yang dinilai (mis. 1 Juli untuk penilaian Q3). Bukan tanggal pengisian; batas pengisian ada di Deadline.'],
            ['key' => 'evaluasi.tanggal_selesai', 'title' => 'Tanggal Selesai', 'modul' => 'evaluasi', 'urutan' => 12,
             'content' => 'Akhir masa yang dinilai (mis. 30 September). Harus sama atau setelah Tanggal Mulai.'],

            [
                'key'     => 'roastery_profile.susut_percent',
                'title'   => 'Susut Rata-rata (%)',
                'content' => 'Perkiraan berat yang hilang saat roasting (air + kulit ari), dalam persen dari berat green bean. Default: Light 12%, Medium 15%, Dark 18%. Dipakai hanya sebagai estimasi di form batch — angka aktual tetap diinput per batch.',
                'modul'   => 'roastery',
                'urutan'  => 1,
            ],
            [
                'key'     => 'roastery_batch.green_qty',
                'title'   => 'Berat Green Bean (kg)',
                'content' => 'Berat biji mentah yang dimasukkan ke roaster. Stok green bean di Gudang Pusat berkurang sebesar ini saat batch diselesaikan.',
                'modul'   => 'roastery',
                'urutan'  => 2,
            ],
            [
                'key'     => 'roastery_batch.roasted_qty',
                'title'   => 'Berat Roasted Aktual (kg)',
                'content' => 'Berat biji setelah roasting (timbang sungguhan). Tidak boleh melebihi berat green. Stok roasted curah bertambah sebesar ini saat batch diselesaikan.',
                'modul'   => 'roastery',
                'urutan'  => 3,
            ],
            [
                'key'     => 'roastery_batch.waste',
                'title'   => 'Susut / Waste',
                'content' => 'Selisih berat green dikurangi roasted (dihitung otomatis). Termasuk penguapan air, kulit ari, dan biji gosong yang dibuang.',
                'modul'   => 'roastery',
                'urutan'  => 4,
            ],
            [
                'key'     => 'roastery_batch.yield_rate',
                'title'   => 'Yield Rate',
                'content' => 'Persentase roasted terhadap green (roasted ÷ green × 100). Contoh: 5 kg → 4,2 kg = 84%. Makin rendah berarti makin banyak susut.',
                'modul'   => 'roastery',
                'urutan'  => 5,
            ],
            [
                'key'     => 'roastery_batch.cost_per_kg',
                'title'   => 'Cost per kg Roasted',
                'content' => 'Total harga green bean yang dipakai (FIFO) dibagi berat roasted. Biaya gas/listrik/tenaga kerja belum dihitung (versi MVP). Angka ini menjadi harga pokok roasted curah dan pack hasil kemasan.',
                'modul'   => 'roastery',
                'urutan'  => 6,
            ],
            [
                'key'     => 'roastery_batch.pengemasan',
                'title'   => 'Pengemasan',
                'content' => 'Memecah roasted curah menjadi pack retail (RTB). Isi jumlah pack dan gram per pack; total berat tidak boleh melebihi sisa curah batch. Stok pack bertambah di Gudang Pusat.',
                'modul'   => 'roastery',
                'urutan'  => 7,
            ],
            [
                'key'     => 'item.waktu_siap_menit',
                'title'   => 'Estimasi Waktu Siap (E6)',
                'content' => 'Perkiraan menit untuk menyiapkan 1 unit produk ini. Ditampilkan ke pelanggan di halaman order QR ("estimasi X menit") dan dipakai sebagai deadline peringatan (kartu berkedip merah) di Kitchen Display kalau sudah terlewat. Kosongkan kalau tidak ingin ditampilkan.',
                'modul'   => 'item',
                'urutan'  => 7,
            ],

            // ── PEMBELIAN (Purchase Order) ────────────────────────────────────
            [
                'key'     => 'pembelian.supplier_id',
                'title'   => 'Supplier',
                'content' => 'Pilih pemasok/vendor tempat membeli bahan baku. Data supplier dikelola di menu Master › Supplier. Kode supplier tercatat di laporan pembelian untuk rekonsiliasi.',
                'modul'   => 'pembelian',
                'urutan'  => 1,
            ],
            [
                'key'     => 'pembelian.cabang_id',
                'title'   => 'Lokasi Tujuan',
                'content' => 'Stok dari PO ini akan masuk ke lokasi yang dipilih. Untuk alur normal: pilih Gudang Pusat. Untuk pembelian langsung/mendesak: pilih cabang yang butuh bahan.',
                'modul'   => 'pembelian',
                'urutan'  => 2,
            ],
            [
                'key'     => 'pembelian.pembelian_langsung',
                'title'   => 'Pembelian Langsung / Mendesak',
                'content' => 'Centang jika cabang membeli langsung ke vendor tanpa melalui gudang pusat. PO ini akan ditandai "mendesak", butuh approval Manajer/Owner, dan tercatat di laporan pembelian di luar jalur normal.',
                'modul'   => 'pembelian',
                'urutan'  => 3,
            ],
            [
                'key'     => 'pembelian.alasan_langsung',
                'title'   => 'Alasan Mendesak',
                'content' => 'Wajib diisi jika ini adalah pembelian langsung. Jelaskan kenapa harus beli langsung (misal: stok habis mendadak, gudang pusat tidak punya stok). Muncul di laporan untuk evaluasi manajemen.',
                'modul'   => 'pembelian',
                'urutan'  => 4,
            ],
            [
                'key'     => 'pembelian.harga_satuan',
                'title'   => 'Harga Satuan',
                'content' => 'Harga beli per unit dari vendor. Nilai ini direkam sebagai batch FIFO baru saat PO diterima. HPP (Harga Pokok Penjualan) produk dihitung dari urutan batch FIFO tertua → termuda.',
                'modul'   => 'pembelian',
                'urutan'  => 5,
            ],
            [
                'key'     => 'pembelian.unit_input',
                'title'   => 'Unit',
                'content' => 'Kalau item punya Unit Beli (mis. pack), dropdown ini menawarkan pilihan beli dalam unit itu — Qty & Harga yang kamu input dianggap per-unit-beli, sistem otomatis convert ke satuan pakai saat disimpan. Pilih satuan pakai biasa kalau mau input langsung tanpa konversi.',
                'modul'   => 'pembelian',
                'urutan'  => 6,
            ],

            // ── STOK REQUEST ──────────────────────────────────────────────────
            [
                'key'     => 'stock-request.qty_diminta',
                'title'   => 'Qty Diminta',
                'content' => 'Jumlah yang diminta dari Gudang Pusat. Gudang Pusat bisa menyetujui jumlah yang berbeda (Qty Disetujui). Stok cabang bertambah sesuai Qty Disetujui, bukan Qty Diminta.',
                'modul'   => 'stok',
                'urutan'  => 1,
            ],

            // ── STOCK TRANSFER ────────────────────────────────────────────────
            [
                'key'     => 'stock-transfer.dari_lokasi_id',
                'title'   => 'Dari Lokasi',
                'content' => 'Stok dikurangi dari lokasi ini saat status transfer berubah ke "Dikirim". Pastikan ada stok cukup di lokasi asal sebelum mengirim.',
                'modul'   => 'stok',
                'urutan'  => 2,
            ],
            [
                'key'     => 'stock-transfer.ke_lokasi_id',
                'title'   => 'Ke Lokasi',
                'content' => 'Stok ditambahkan ke lokasi ini saat status transfer berubah ke "Diterima". Saat masih "Dikirim", stok tujuan belum bertambah.',
                'modul'   => 'stok',
                'urutan'  => 3,
            ],
            [
                'key'     => 'stock-transfer.stock_request_id',
                'title'   => 'Berdasarkan Permintaan',
                'content' => 'Kaitkan transfer ini dengan Stock Request tertentu dari cabang. Opsional — transfer bisa dibuat tanpa permintaan (pengiriman inisiatif gudang). Jika dikaitkan, status request akan diperbarui otomatis.',
                'modul'   => 'stok',
                'urutan'  => 4,
            ],

            // ── KARYAWAN ──────────────────────────────────────────────────────
            [
                'key'     => 'karyawan.nik',
                'title'   => 'NIK (Nomor Induk Karyawan)',
                'content' => 'Kode identifikasi unik karyawan, format KRY-001. Dikosongkan = sistem auto-generate. Digunakan di slip gaji, absensi, dan laporan HR.',
                'modul'   => 'karyawan',
                'urutan'  => 1,
            ],
            [
                'key'     => 'karyawan.tipe_karyawan',
                'title'   => 'Tipe Karyawan',
                'content' => 'Tetap = karyawan permanen; Kontrak = masa kerja terbatas; Harian = dibayar per hari. Mempengaruhi kebijakan cuti, perhitungan gaji, dan hak karyawan di sistem.',
                'modul'   => 'karyawan',
                'urutan'  => 2,
            ],
            [
                'key'     => 'karyawan.atasan_id',
                'title'   => 'Atasan Langsung',
                'content' => 'Atasan yang bertanggung jawab menilai karyawan ini dalam sistem evaluasi 360°. Atasan otomatis menjadi reviewer dengan bobot penilaian 50%. Bisa dikosongi jika tidak ada atasan.',
                'modul'   => 'karyawan',
                'urutan'  => 3,
            ],
            [
                'key'     => 'karyawan.gaji_pokok',
                'title'   => 'Gaji Pokok',
                'content' => 'Gaji pokok bulanan — menjadi dasar perhitungan tunjangan BPJS, tarif lembur per jam (gaji ÷ 173 × 1,5), dan proporsional hari hadir di slip gaji otomatis.',
                'modul'   => 'karyawan',
                'urutan'  => 4,
            ],
            [
                'key'     => 'karyawan.bpjs_kesehatan_persen',
                'title'   => 'BPJS Kesehatan (%)',
                'content' => 'Persentase potongan BPJS Kesehatan yang ditanggung karyawan dari gaji pokok. Default 1% sesuai regulasi. Nilai ini digunakan sebagai default di slip gaji, bisa di-override per slip.',
                'modul'   => 'karyawan',
                'urutan'  => 5,
            ],
            [
                'key'     => 'karyawan.bpjs_tk_persen',
                'title'   => 'BPJS JHT (%)',
                'content' => 'Persentase potongan BPJS Ketenagakerjaan (Jaminan Hari Tua) yang ditanggung karyawan dari gaji pokok. Default 2% sesuai regulasi. Nilai ini digunakan sebagai default di slip gaji.',
                'modul'   => 'karyawan',
                'urutan'  => 6,
            ],
            [
                'key'     => 'karyawan.buat_akun_login',
                'title'   => 'Buat Akun Login',
                'content' => 'Jika dicentang, karyawan bisa login ke sistem untuk mengakses absensi mandiri, melihat slip gaji, dan mengisi form penilaian 360°. Role menentukan menu apa yang bisa diakses.',
                'modul'   => 'karyawan',
                'urutan'  => 7,
            ],
            [
                'key'     => 'karyawan.user_role',
                'title'   => 'Role Akun',
                'content' => 'Role menentukan hak akses: Kasir = POS & penjualan; Operator = stok & produksi; Manajer = kelola 1 cabang; Admin Gudang = gudang pusat. Owner tidak bisa di-assign ke karyawan biasa.',
                'modul'   => 'karyawan',
                'urutan'  => 8,
            ],

            // ── ASET ──────────────────────────────────────────────────────────
            [
                'key'     => 'aset.kode_aset',
                'title'   => 'Kode Aset',
                'content' => 'Kode unik aset (auto-generate dari sistem, format AST-001). Digunakan di label fisik aset, laporan penyusutan, dan surat perintah mutasi. Bisa diubah tapi harus tetap unik.',
                'modul'   => 'aset',
                'urutan'  => 1,
            ],
            [
                'key'     => 'aset.kategori_aset_id',
                'title'   => 'Kategori Aset',
                'content' => 'Pengelompokan aset: Mesin Produksi, Kendaraan, Peralatan Dapur, Elektronik, Furniture, Bangunan. Digunakan untuk laporan nilai aset per kategori dan penentuan kebijakan penyusutan.',
                'modul'   => 'aset',
                'urutan'  => 2,
            ],
            [
                'key'     => 'aset.lokasi_id',
                'title'   => 'Lokasi Aset',
                'content' => 'Cabang atau gudang pusat tempat aset saat ini berada. Berubah otomatis saat aset dimutasi ke lokasi lain. Penyusutan dihitung per aset, bukan per lokasi.',
                'modul'   => 'aset',
                'urutan'  => 3,
            ],
            [
                'key'     => 'aset.harga_perolehan',
                'title'   => 'Harga Perolehan',
                'content' => 'Harga beli/nilai aset saat pertama kali diperoleh. Menjadi dasar perhitungan penyusutan semua metode. Dicatat juga sebagai beban aset di laporan keuangan.',
                'modul'   => 'aset',
                'urutan'  => 4,
            ],
            [
                'key'     => 'aset.nilai_residu',
                'title'   => 'Nilai Residu',
                'content' => 'Estimasi nilai aset di akhir umur ekonomisnya (nilai sisa setelah habis disusutkan). Digunakan dalam formula: Penyusutan = (Harga - Residu) ÷ Umur Ekonomis. Isi 0 jika tidak ada nilai sisa.',
                'modul'   => 'aset',
                'urutan'  => 5,
            ],
            [
                'key'     => 'aset.kondisi',
                'title'   => 'Kondisi Aset',
                'content' => 'Kondisi fisik aset saat ini: Baik, Rusak Ringan, Rusak Berat, atau Dihapuskan. Digunakan untuk monitoring kebutuhan maintenance dan keputusan disposal aset.',
                'modul'   => 'aset',
                'urutan'  => 6,
            ],
            [
                'key'     => 'aset.metode_penyusutan',
                'title'   => 'Metode Penyusutan',
                'content' => 'Garis Lurus: susut sama setiap bulan (cocok: bangunan, furniture). Saldo Menurun: susut besar di awal (cocok: kendaraan, elektronik). Satuan Produksi: susut per kg output (cocok: mesin giling).',
                'modul'   => 'aset',
                'urutan'  => 7,
            ],
            [
                'key'     => 'aset.umur_ekonomis_bulan',
                'title'   => 'Umur Ekonomis (Bulan)',
                'content' => 'Berapa bulan aset diperkirakan masih bermanfaat secara ekonomis. Contoh: 60 bulan = 5 tahun. Menentukan jumlah periode penyusutan untuk metode Garis Lurus.',
                'modul'   => 'aset',
                'urutan'  => 8,
            ],
            [
                'key'     => 'aset.tarif_penyusutan',
                'title'   => 'Tarif Penyusutan (%/bulan)',
                'content' => 'Khusus metode Saldo Menurun: persentase dari nilai buku yang disusutkan per bulan. Contoh: 2%/bulan = nilai buku dikurangi 2% setiap bulan (makin kecil tiap bulan karena dihitung dari nilai buku yang terus turun).',
                'modul'   => 'aset',
                'urutan'  => 9,
            ],
            [
                'key'     => 'aset.estimasi_produksi_total',
                'title'   => 'Estimasi Total Produksi',
                'content' => 'Khusus metode Satuan Produksi: estimasi total unit/kg yang bisa diproses selama umur ekonomis aset. Penyusutan bulan ini = (Harga - Residu) ÷ Total Estimasi × Produksi Aktual Bulan Ini.',
                'modul'   => 'aset',
                'urutan'  => 10,
            ],

            // ── BEP (Break Even Point) ────────────────────────────────────────
            [
                'key'     => 'bep.periode',
                'title'   => 'Periode BEP',
                'content' => 'Bulan dan tahun yang dianalisis (format YYYY-MM). BEP dihitung ulang setiap bulan karena biaya tetap dan variabel bisa berubah. Satu setting BEP per cabang per bulan.',
                'modul'   => 'bep',
                'urutan'  => 1,
            ],
            [
                'key'     => 'bep.nama_komponen',
                'title'   => 'Nama Komponen Biaya Tetap',
                'content' => 'Nama pengeluaran tetap yang tidak berubah meskipun produksi naik/turun. Contoh: Gaji Kasir Rp 1.5jt, Sewa Tempat Rp 2jt, Listrik Minimum Rp 500rb.',
                'modul'   => 'bep',
                'urutan'  => 2,
            ],
            [
                'key'     => 'bep.kategori_biaya_tetap',
                'title'   => 'Kategori Biaya Tetap',
                'content' => 'Pengelompokan biaya tetap: Gaji, Sewa, Depresiasi (penyusutan aset), Listrik, Asuransi, Lainnya. Digunakan untuk laporan breakdown biaya tetap per kategori.',
                'modul'   => 'bep',
                'urutan'  => 3,
            ],
            [
                'key'     => 'bep.tipe_produk',
                'title'   => 'Tipe (Produk / Jasa Giling)',
                'content' => 'Produk = bakso, sosis, tempura (Berkah Mulyo produksi & jual sendiri). Jasa Giling = pelanggan bawa daging sendiri untuk digiling (tarif per kg). BEP dihitung terpisah per tipe.',
                'modul'   => 'bep',
                'urutan'  => 4,
            ],
            [
                'key'     => 'bep.harga_jual_per_unit',
                'title'   => 'Harga Jual Per Unit',
                'content' => 'Harga jual per kg atau per unit untuk produk/jasa ini. Formula Margin Kontribusi = Harga Jual - Biaya Variabel. BEP Unit = Biaya Tetap ÷ Margin Kontribusi.',
                'modul'   => 'bep',
                'urutan'  => 5,
            ],
            [
                'key'     => 'bep.biaya_variabel_per_unit',
                'title'   => 'Biaya Variabel Per Unit',
                'content' => 'Biaya yang langsung berubah sesuai volume produksi per kg/unit: bahan baku, kemasan, gas/listrik produksi. Semakin tinggi biaya variabel, semakin tinggi BEP yang harus dicapai.',
                'modul'   => 'bep',
                'urutan'  => 6,
            ],
            [
                'key'     => 'bep.target_penjualan_unit',
                'title'   => 'Target Penjualan (Unit)',
                'content' => 'Target penjualan unit per bulan untuk produk ini. Dibandingkan dengan BEP Unit untuk monitoring: jika target > BEP = akan untung, jika target < BEP = akan rugi. Diisi otomatis dari data penjualan aktual bulan sebelumnya.',
                'modul'   => 'bep',
                'urutan'  => 7,
            ],

            // ── KEUANGAN (Transaksi) ──────────────────────────────────────────
            [
                'key'     => 'keuangan.tipe',
                'title'   => 'Tipe Transaksi',
                'content' => 'Pemasukan = uang masuk ke kas (penjualan, piutang cair, dll). Pengeluaran = uang keluar dari kas (pembelian, gaji, sewa, dll). Pilihan ini menentukan kategori apa yang tersedia di bawah.',
                'modul'   => 'keuangan',
                'urutan'  => 1,
            ],
            [
                'key'     => 'keuangan.kategori_id',
                'title'   => 'Kategori Transaksi',
                'content' => 'Kategori menentukan akun di laporan Laba Rugi. Contoh: Pemasukan › Penjualan Produk, Pengeluaran › Bahan Baku, Pengeluaran › Gaji. Penting untuk analisis breakdown pendapatan & pengeluaran.',
                'modul'   => 'keuangan',
                'urutan'  => 2,
            ],
            [
                'key'     => 'keuangan.kas_id',
                'title'   => 'Kas',
                'content' => 'Pilih kas yang terpengaruh oleh transaksi ini. Saldo kas akan otomatis bertambah (pemasukan) atau berkurang (pengeluaran). Kosongkan jika transaksi ini hanya pencatatan akuntansi tanpa aliran kas nyata.',
                'modul'   => 'keuangan',
                'urutan'  => 3,
            ],
            [
                'key'     => 'keuangan.bukti',
                'title'   => 'Bukti Transaksi',
                'content' => 'Upload foto struk, nota, atau scan bukti pembayaran. Penting untuk audit trail dan rekonsiliasi keuangan. Format: JPG, PNG, atau PDF. Maksimal 5MB.',
                'modul'   => 'keuangan',
                'urutan'  => 4,
            ],

            // ── RECURRING (Transaksi Berulang) ────────────────────────────────
            [
                'key'     => 'recurring.tipe',
                'title'   => 'Tipe (Pemasukan/Pengeluaran)',
                'content' => 'Menentukan apakah template ini untuk pemasukan atau pengeluaran. Mempengaruhi kategori yang tersedia dan arah aliran kas saat transaksi di-generate.',
                'modul'   => 'keuangan',
                'urutan'  => 5,
            ],
            [
                'key'     => 'recurring.frekuensi',
                'title'   => 'Frekuensi',
                'content' => 'Bulanan = transaksi di-generate 1x per bulan pada tanggal jatuh tempo. Mingguan = di-generate setiap minggu pada hari yang sama. Sistem generate otomatis via Laravel Scheduler.',
                'modul'   => 'keuangan',
                'urutan'  => 6,
            ],
            [
                'key'     => 'recurring.tanggal_jatuh_tempo',
                'title'   => 'Tanggal Jatuh Tempo',
                'content' => 'Hari dalam bulan (1–28) saat transaksi ini otomatis di-generate. Contoh: isi 1 = transaksi dibuat setiap tanggal 1. Dibatasi sampai 28 agar aman untuk semua bulan (termasuk Februari).',
                'modul'   => 'keuangan',
                'urutan'  => 7,
            ],
            [
                'key'     => 'recurring.auto_approve',
                'title'   => 'Auto-Approve',
                'content' => 'Jika aktif, transaksi yang di-generate otomatis langsung berstatus "Disetujui" tanpa perlu review manual. Nonaktifkan untuk transaksi yang nominal-nya bisa berubah setiap periode (perlu dicek dulu).',
                'modul'   => 'keuangan',
                'urutan'  => 8,
            ],
            [
                'key'     => 'recurring.kas_id',
                'title'   => 'Kas Tujuan',
                'content' => 'Kas yang akan digunakan saat transaksi berulang ini di-generate. Saldo kas ini akan otomatis berkurang/bertambah setiap periode. Pilih kas yang sesuai dengan metode pembayaran transaksi ini.',
                'modul'   => 'keuangan',
                'urutan'  => 9,
            ],

            // ── SHIFT ─────────────────────────────────────────────────────────
            [
                'key'     => 'shift.toleransi_telat_menit',
                'title'   => 'Toleransi Telat (Menit)',
                'content' => 'Batas waktu toleransi keterlambatan. Karyawan yang clock-in setelah jam masuk + toleransi ini dianggap terlambat dan `menit_terlambat` dicatat. Nilai ini mempengaruhi potongan gaji jika ada pengaturan potongan telat.',
                'modul'   => 'absensi',
                'urutan'  => 1,
            ],

            // ── HARI LIBUR ────────────────────────────────────────────────────
            [
                'key'     => 'hari-libur.tipe',
                'title'   => 'Tipe Hari Libur',
                'content' => 'Nasional = berlaku untuk semua cabang (Hari Raya, Kemerdekaan, dll). Khusus Cabang = hanya berlaku di satu cabang tertentu (libur lokal, event khusus). Karyawan yang absen di hari libur tidak dihitung alpha.',
                'modul'   => 'absensi',
                'urutan'  => 2,
            ],

            // ── CUTI ─────────────────────────────────────────────────────────
            [
                'key'     => 'cuti.tipe',
                'title'   => 'Tipe Cuti',
                'content' => 'Cuti Tahunan = hak cuti reguler (biasanya 12 hari/tahun). Izin = tidak hadir dengan alasan valid (dokter, keluarga). Sakit = dengan surat dokter. Cuti Khusus = pernikahan, duka, dll. Mempengaruhi catatan di rekap absensi.',
                'modul'   => 'absensi',
                'urutan'  => 3,
            ],

            // ── EVALUASI 360° ─────────────────────────────────────────────────
            [
                'key'     => 'evaluasi.nama_periode',
                'title'   => 'Nama Periode Penilaian',
                'content' => 'Label periode penilaian 360°, biasanya format "Q1 2026" (Januari–Maret) atau "Triwulan 2 2026" (April–Juni). Digunakan sebagai judul di laporan dan notifikasi ke karyawan.',
                'modul'   => 'evaluasi',
                'urutan'  => 1,
            ],
            [
                'key'     => 'evaluasi.deadline_pengisian',
                'title'   => 'Deadline Pengisian',
                'content' => 'Batas waktu semua penilai (atasan, rekan kerja, self-assessment) harus selesai mengisi form penilaian. Sistem kirim reminder otomatis 3 hari sebelum deadline. Setelah deadline, skor dihitung otomatis.',
                'modul'   => 'evaluasi',
                'urutan'  => 2,
            ],

            // ── PENGGAJIAN (Slip Gaji) ────────────────────────────────────────
            [
                'key'     => 'penggajian.uang_lembur',
                'title'   => 'Uang Lembur',
                'content' => 'Dihitung otomatis: Total Jam Lembur × Tarif Lembur/Jam (dari Pengaturan Penggajian). Edit manual jika tarif berbeda — badge akan berubah jadi "Manual Override". Klik ↺ untuk reset ke nilai otomatis.',
                'modul'   => 'penggajian',
                'urutan'  => 1,
            ],
            [
                'key'     => 'penggajian.potongan_absensi',
                'title'   => 'Potongan Alpha / Absensi',
                'content' => 'Dihitung otomatis: Jumlah Hari Alpha × Tarif Potongan Alpha/Hari (dari Pengaturan Penggajian). Edit manual jika perlu penyesuaian. Klik ↺ untuk reset ke nilai otomatis.',
                'modul'   => 'penggajian',
                'urutan'  => 2,
            ],
            [
                'key'     => 'penggajian.pph21',
                'title'   => 'PPh21 (Pajak Penghasilan)',
                'content' => 'Pajak penghasilan karyawan, dihitung dari total penghasilan bruto setahun. PTKP (Penghasilan Tidak Kena Pajak) TK/0 = Rp 54 juta. Tarif progresif: 5% (s.d. Rp 60jt), 15% (Rp 60–250jt), 25% (Rp 250–500jt), 30% (di atas Rp 500jt).',
                'modul'   => 'penggajian',
                'urutan'  => 3,
            ],
            [
                'key'     => 'penggajian.bpjs_kesehatan',
                'title'   => 'BPJS Kesehatan (Karyawan)',
                'content' => 'Potongan BPJS Kesehatan yang ditanggung karyawan — default 1% dari gaji pokok (sesuai data karyawan). Ubah jika tarif berbeda untuk bulan ini. Nilai ini tidak termasuk porsi yang dibayar perusahaan.',
                'modul'   => 'penggajian',
                'urutan'  => 4,
            ],
            [
                'key'     => 'penggajian.bpjs_ketenagakerjaan',
                'title'   => 'BPJS JHT (Karyawan)',
                'content' => 'Potongan Jaminan Hari Tua (JHT) yang ditanggung karyawan — default 2% dari gaji pokok. Ubah jika tarif berbeda. Nilai ini tidak termasuk porsi JHT yang dibayar perusahaan (3,7%).',
                'modul'   => 'penggajian',
                'urutan'  => 5,
            ],
            [
                'key'     => 'penggajian.tunjangan_kehadiran',
                'title'   => 'Premi Kehadiran',
                'content' => 'Tunjangan kehadiran yang diberikan jika karyawan hadir ≥80% dari hari kerja bulan ini. Isi 0 jika tidak ada premi kehadiran. Dihitung per bulan, bukan per hari.',
                'modul'   => 'penggajian',
                'urutan'  => 6,
            ],
            [
                'key'     => 'penggajian.insentif',
                'title'   => 'Insentif / Komisi Penjualan',
                'content' => 'Komisi atau insentif berdasarkan pencapaian penjualan bulan ini. Isian manual — tidak ada kalkulasi otomatis. Cocok untuk kasir atau sales yang mendapat komisi berdasarkan target omzet.',
                'modul'   => 'penggajian',
                'urutan'  => 7,
            ],

            // ── PENGATURAN PENGGAJIAN ─────────────────────────────────────────
            [
                'key'     => 'pengaturan-gaji.tarif_lembur_per_jam',
                'title'   => 'Tarif Lembur Per Jam',
                'content' => 'Tarif upah lembur global (Rp/jam) yang dipakai otomatis di semua slip gaji. Default Rp 15.000/jam. Bisa di-override per slip gaji individual jika diperlukan. Sistem juga bisa hitung otomatis: Gaji Pokok ÷ 173 × 1,5.',
                'modul'   => 'penggajian',
                'urutan'  => 8,
            ],
            [
                'key'     => 'pengaturan-gaji.potongan_alpa_per_hari',
                'title'   => 'Potongan Alpha Per Hari',
                'content' => 'Potongan gaji per hari tidak hadir tanpa keterangan (alpha). Isi 0 = potongan dihitung proporsional (Gaji Pokok ÷ Hari Kerja Sebulan × Hari Alpha). Isi nilai = potongan tetap per hari alpha.',
                'modul'   => 'penggajian',
                'urutan'  => 9,
            ],
            [
                'key'     => 'pengaturan-gaji.potongan_telat_per_menit',
                'title'   => 'Potongan Telat Per Menit',
                'content' => 'Potongan gaji per menit keterlambatan masuk kerja. Data menit terlambat diambil dari rekap absensi (clock-in vs jam masuk shift + toleransi). Isi 0 untuk menonaktifkan potongan keterlambatan.',
                'modul'   => 'penggajian',
                'urutan'  => 10,
            ],
            [
                'key'     => 'pengaturan-gaji.hari_kerja_per_minggu',
                'title'   => 'Hari Kerja Per Minggu',
                'content' => 'Referensi hari kerja per minggu untuk menghitung total hari kerja efektif sebulan. Default 6 hari (Senin–Sabtu). Dipakai untuk perhitungan gaji proporsional dan potongan alpha proporsional.',
                'modul'   => 'penggajian',
                'urutan'  => 11,
            ],

            // ── USER ──────────────────────────────────────────────────────────
            [
                'key'     => 'user.role',
                'title'   => 'Role User',
                'content' => 'Menentukan hak akses menu dan fitur. Owner/Admin Pusat = semua cabang; Admin Gudang = gudang pusat; Manajer = 1 cabang penuh; Kasir = POS & penjualan; Operator = stok & produksi. Role ini bisa dikombinasikan dengan cabang yang di-assign.',
                'modul'   => 'user',
                'urutan'  => 1,
            ],
            [
                'key'     => 'user.default_cabang_id',
                'title'   => 'Cabang Default',
                'content' => 'Cabang yang langsung aktif saat user login, jika user di-assign ke lebih dari satu cabang. User bisa pindah cabang kapan saja via switcher di navbar tanpa perlu logout. Wajib dipilih jika user di-assign ke 2+ cabang.',
                'modul'   => 'user',
                'urutan'  => 2,
            ],

            // ── ABSENSI (Edit Manual) ─────────────────────────────────────────
            [
                'key'     => 'absensi.status',
                'title'   => 'Status Kehadiran',
                'content' => 'Hadir = masuk kerja; Izin = tidak hadir dengan izin resmi; Sakit = tidak hadir sakit; Alpha = tidak hadir tanpa keterangan (akan kena potongan gaji); Libur = hari libur nasional/cabang; Cuti = sedang cuti yang disetujui.',
                'modul'   => 'absensi',
                'urutan'  => 4,
            ],

            // ── MASTER MEJA (Fase E1, 2026-09-23) ──────────────────────────────
            [
                'key'     => 'master_meja.nomor_meja',
                'title'   => 'Nomor Meja',
                'content' => 'Nomor unik meja per cabang. Boleh angka apa saja, disarankan urut 1, 2, 3, dst.',
                'modul'   => 'master_meja',
                'urutan'  => 1,
            ],
            [
                'key'     => 'master_meja.nama_meja',
                'title'   => 'Nama Meja',
                'content' => "Nama yang muncul di struk & aplikasi. Contoh: 'Meja 5', 'Meja VIP 1', 'Outdoor 2'.",
                'modul'   => 'master_meja',
                'urutan'  => 2,
            ],
            [
                'key'     => 'master_meja.kapasitas',
                'title'   => 'Kapasitas',
                'content' => 'Perkiraan jumlah orang yang muat. Untuk info saja, tidak membatasi order.',
                'modul'   => 'master_meja',
                'urutan'  => 3,
            ],
            [
                'key'     => 'master_meja.lokasi',
                'title'   => 'Lokasi',
                'content' => 'Kategori lokasi meja untuk sortir & filter.',
                'modul'   => 'master_meja',
                'urutan'  => 4,
            ],
            [
                'key'     => 'master_meja.qr_token',
                'title'   => 'Token QR',
                'content' => 'Token unik URL QR code. Dibuat otomatis, jangan dibagikan ke pihak lain.',
                'modul'   => 'master_meja',
                'urutan'  => 5,
            ],
            [
                'key'     => 'master_meja.qr_type',
                'title'   => 'Tipe QR',
                'content' => 'Permanent = sticker permanen di meja. Temporary = untuk event khusus, expired setelah tanggal tertentu.',
                'modul'   => 'master_meja',
                'urutan'  => 6,
            ],

            // ── KASIR — LAYOUT MEJA + ANTRIAN ORDER (Fase E3, 2026-09-23) ──────
            [
                'key'     => 'kasir_queue.reject_reason',
                'title'   => 'Alasan Reject',
                'content' => 'Alasan reject akan disimpan untuk audit. Contoh: bahan habis, pesanan salah, dst.',
                'modul'   => 'kasir_queue',
                'urutan'  => 1,
            ],
            [
                'key'     => 'kasir_meja.transfer',
                'title'   => 'Transfer Meja',
                'content' => 'Bill akan pindah ke meja baru, timer & item ikut. Meja asal jadi kosong.',
                'modul'   => 'kasir_meja',
                'urutan'  => 1,
            ],
            [
                'key'     => 'kasir_bill.payment_mode',
                'title'   => 'Metode Pembayaran',
                'content' => 'Bayar di Kasir = pelanggan bayar saat selesai. Bayar Dulu = QRIS langsung dari HP.',
                'modul'   => 'kasir_bill',
                'urutan'  => 1,
            ],
        ];

        $count = 0;
        foreach ($tooltips as $data) {
            Tooltip::firstOrCreate(
                ['key' => $data['key']],
                array_merge($data, ['aktif' => true])
            );
            $count++;
        }

        $this->command->info("TooltipKontenSeeder: {$count} tooltip berhasil di-seed.");

        // ── POS — updateOrCreate agar konten selalu diperbarui saat re-seed ──
        $posTooltips = [
            [
                'key'     => 'pos.cetak_otomatis',
                'title'   => 'Cetak Otomatis',
                'content' => 'Jika dicentang, modal pratinjau struk akan muncul otomatis setelah PROSES ditekan. Dari modal, kasir bisa cetak langsung tanpa membuka tab baru — aman untuk PWA dan tablet.',
                'modul'   => 'pos',
                'urutan'  => 1,
            ],
            [
                'key'     => 'pos.salinan_struk',
                'title'   => 'Salinan Struk',
                'content' => 'Pilih 1× untuk satu salinan, atau 2× untuk dua salinan sekaligus dalam satu job cetak (dipisah garis potong - - -). Berguna jika kasir dan pelanggan masing-masing perlu menyimpan bukti.',
                'modul'   => 'pos',
                'urutan'  => 2,
            ],
            [
                'key'     => 'pos.mode_tampilan',
                'title'   => 'Mode Tampilan POS',
                'content' => 'Desktop: tampilan penuh dengan sidebar & navbar. Tablet: sembunyikan sidebar & navbar, semua elemen diperkecil agar muat di layar 9–10 inci landscape. Mode disimpan otomatis dan aktif saat buka POS berikutnya.',
                'modul'   => 'pos',
                'urutan'  => 3,
            ],
            [
                'key'     => 'cabang.footer_struk',
                'title'   => 'Footer Struk per Cabang',
                'content' => 'Teks khusus yang tampil di bagian bawah struk POS cabang ini, di bawah garis pemisah. Kosongkan untuk pakai teks default sistem. Bisa berisi ucapan terima kasih, nomor WA, atau info promo. Maks. 500 karakter.',
                'modul'   => 'cabang',
                'urutan'  => 1,
            ],
            [
                'key'     => 'cabang.izinkan_sembunyi_harga_struk',
                'title'   => 'Izinkan Sembunyi Harga per Item',
                'content' => 'Kalau dicentang, kasir di cabang ini akan melihat checkbox tambahan di POS untuk mencetak struk tanpa harga per item (cuma nama, qty, dan TOTAL akhir yang tercetak) — berguna untuk hindari komplain pelanggan soal harga bahan tertentu. Default checkbox di POS: tidak tampil harga. Cabang yang tidak dicentang di sini tidak terpengaruh sama sekali (struk tetap tampil harga penuh seperti biasa).',
                'modul'   => 'cabang',
                'urutan'  => 2,
            ],
            [
                'key'     => 'cabang.kitchen_display_aktif',
                'title'   => 'Kitchen Display',
                'content' => 'Kalau diaktifkan, barista/kitchen di cabang ini bisa buka layar Kitchen Display (menu sidebar) yang menampilkan semua item bill dine-in yang belum ditandai "Siap", diurut per meja & waktu masuk. Interval auto-refresh bisa diatur di bawah (default 10 detik).',
                'modul'   => 'cabang',
                'urutan'  => 3,
            ],
            [
                'key'     => 'pos.tampil_harga_struk',
                'title'   => 'Tampilkan Harga per Item di Struk',
                'content' => 'Checkbox ini cuma muncul kalau Owner sudah mengizinkan di pengaturan cabang. Default TIDAK dicentang — struk akan cetak nama & qty tiap item tanpa harga satuan/subtotal, cuma TOTAL akhir yang tercetak. Centang kalau pelanggan minta lihat rincian harga. Ini murni preferensi cetak, tidak mengubah data order — Riwayat Order tetap selalu tampil harga lengkap.',
                'modul'   => 'pos',
                'urutan'  => 4,
            ],
        ];

        foreach ($posTooltips as $data) {
            Tooltip::updateOrCreate(
                ['key' => $data['key']],
                array_merge($data, ['aktif' => true])
            );
        }

        // ── Master Jenis Menu (nama tampilan; tooltip key tetap "master.jenis_olahan", zero migration) ──
        Tooltip::updateOrCreate(
            ['key' => 'master.jenis_olahan'],
            [
                'key'     => 'master.jenis_olahan',
                'title'   => 'Jenis Menu',
                'content' => 'Kategorisasi referensi untuk mengelompokkan Master Bumbu Pusat (mis. Racikan Kopi, Manual Brew). Tambah jenis baru kapan saja. Nonaktifkan = hilang dari pilihan, tapi data resep yang sudah pakai jenis ini tetap aman. Slug tidak bisa diubah setelah dibuat.',
                'modul'   => 'master',
                'urutan'  => 1,
                'aktif'   => true,
            ]
        );

        // ── Master Varian Produk — LIVE di POS sejak Tahap 3 (2026-09-13),
        //    halaman kelola master-nya sendiri masih menyusul ──
        Tooltip::updateOrCreate(
            ['key' => 'master.item_varian'],
            [
                'key'     => 'master.item_varian',
                'title'   => 'Varian Produk',
                'content' => 'Sudah aktif di POS — produk ber-varian (mis. Size S/M/L) otomatis muncul modal pilih saat kasir klik produknya. Halaman kelola master atribut/varian sendiri masih menyusul, untuk sekarang dikelola lewat Tinker/seeder oleh developer.',
                'modul'   => 'master',
                'urutan'  => 2,
                'aktif'   => true,
            ]
        );

        // ── Tahap 3 D'mentai — Config POS per outlet ──
        $posConfigTooltips = [
            [
                'key'     => 'cabang.dine_in_aktif',
                'title'   => 'Dine-in Aktif',
                'content' => 'Aktifkan/nonaktifkan tipe transaksi Dine-in untuk outlet ini. Kalau nonaktif, tab Dine-in tidak muncul sama sekali di POS outlet ini.',
            ],
            [
                'key'     => 'cabang.nomor_meja_aktif',
                'title'   => 'Input Nomor Meja',
                'content' => 'Kalau aktif, kasir WAJIB isi nomor meja setiap transaksi Dine-in. Cocok dinonaktifkan untuk outlet tanpa sistem nomor meja (mis. konter kecil).',
            ],
            [
                'key'     => 'cabang.take_away_fee',
                'title'   => 'Takeaway Fee',
                'content' => 'Biaya tambahan flat (Rp) yang otomatis ditambahkan ke total setiap transaksi Takeaway di outlet ini. Isi 0 kalau tidak ada biaya tambahan.',
            ],
            [
                'key'     => 'cabang.service_charge_persen',
                'title'   => 'Service Charge (%)',
                'content' => 'Persentase biaya layanan yang otomatis dihitung dari subtotal (setelah diskon) setiap transaksi di outlet ini, apapun tipe transaksinya. Isi 0 kalau tidak ada service charge.',
            ],
        ];

        foreach ($posConfigTooltips as $data) {
            Tooltip::updateOrCreate(['key' => $data['key']], array_merge($data, [
                'modul'  => 'cabang',
                'urutan' => 10,
                'aktif'  => true,
            ]));
        }

        // ── Tahap 7 D'mentai (2026-09-16) — Backfill tooltip Tahap 2.5/3/5/6 ──
        $this->seedMasterProdukJualTooltips();
        $this->seedMasterBahanBakuTooltips();
        $this->seedPosTransaksiTooltips();
        $this->seedSetoranKasirTooltips();
        $this->seedLaporanSetoranKasirTooltips();
        $this->seedDashboardOwnerTooltips();
    }

    private function seedMasterProdukJualTooltips(): void
    {
        $data = [
            [
                'key'     => 'master_produk_jual.foto',
                'title'   => 'Foto Produk',
                'content' => 'Dipakai sebagai gambar di grid POS supaya kasir cepat mengenali produk. Otomatis di-resize ke 800×800px — upload foto asli tanpa perlu edit ukuran sendiri.',
            ],
            [
                'key'     => 'master_produk_jual.resep',
                'title'   => 'Komposisi / Resep',
                'content' => 'Isi kalau produk ini butuh potong stok bahan otomatis saat laku (mis. Roasted Bean, Susu). Kosongkan kalau produk memotong stok dirinya sendiri (mis. minuman kemasan jadi).',
            ],
            [
                'key'     => 'master_produk_jual.kalkulator',
                'title'   => 'Simulasi Produksi',
                'content' => 'Cek cepat total HPP dan kebutuhan bahan mentah kalau produksi sekian pcs sekaligus — berguna sebelum belanja bahan dalam jumlah besar.',
            ],
            [
                'key'     => 'master_produk_jual.import_bumbu',
                'title'   => 'Import dari Bumbu Pusat',
                'content' => 'Pakai ini kalau bumbu/campuran bahan sudah didaftarkan di Master Bumbu Pusat (mis. "Bumbu Kecap Manis Standar" dipakai banyak produk) — hemat waktu input, dan HPP-nya otomatis ikut update kalau komposisi bumbu diubah nanti. Untuk bahan yang cuma dipakai produk ini saja, pakai "Tambah Bahan" manual.',
            ],
            [
                'key'     => 'master_produk_jual.import_bumbu_cost_cabang',
                'title'   => 'Cost per Cabang',
                'content' => 'Cost aktual FIFO dari stok cabang (batch tertua yang masih tersisa). Kalau kosong/belum ada batch di cabang itu (ditandai *), sistem pakai Harga Beli Terakhir global sebagai gantinya. Tabel ini murni pratinjau untuk membantu Owner memutuskan sebelum Import — tidak disimpan.',
            ],
            [
                'key'     => 'master_produk_jual.baris_linked',
                'title'   => 'Baris Terlink',
                'content' => 'Baris ini terlink dari Master Bumbu Pusat, bukan bahan manual. HPP dan potong stok bahan-di-dalamnya dihitung otomatis & selalu ikut komposisi TERBARU di Master Bumbu Pusat — kalau bumbu itu diedit, HPP produk ini ikut berubah tanpa perlu edit di sini.',
            ],
            [
                'key'     => 'master_produk_jual.harga_master_preview',
                'title'   => 'Harga Beli (Preview)',
                'content' => 'Harga Beli Terakhir (modal) bahan ini di Master Bahan Baku saat ini — murni tampilan, TIDAK disimpan. Semua bahan resep selalu dihitung sebagai modal. Takaran gram/ml otomatis dikonversi ke kg/liter (ons ÷10) sebelum dikali harga — sama dengan pemotongan stok di POS. Kalau angka Subtotal terlihat aneh, cek satuan & harga bahan itu di Master Bahan Baku.',
            ],
            [
                'key'     => 'master_produk_jual.punya_varian',
                'title'   => 'Punya Varian?',
                'content' => 'Aktifkan kalau produk ini punya pilihan seperti Size atau Rasa dengan harga berbeda-beda. Kasir akan melihat modal pilihan ini saat klik produk di POS.',
            ],
            [
                'key'     => 'master_produk_jual.cabang_aktif',
                'title'   => 'Ketersediaan Outlet',
                'content' => 'Centang outlet yang boleh menjual produk ini — outlet yang tidak dicentang tidak akan menampilkan produk ini sama sekali di POS-nya. Isi Harga Override kalau harga di outlet itu beda dari harga default.',
            ],
        ];
        foreach ($data as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'master_produk_jual', 'urutan' => 1, 'aktif' => true]));
        }
    }

    private function seedMasterBahanBakuTooltips(): void
    {
        Tooltip::updateOrCreate(['key' => 'master_bahan_baku.stok_awal'], [
            'key'     => 'master_bahan_baku.stok_awal',
            'title'   => 'Stok Awal per Outlet',
            'content' => 'Cuma dipakai sekali saat item baru dibuat, sebagai stok mula-mula. Tercatat di Kartu Stok dengan keterangan Stok awal, nilai per satuan = Harga Beli Terakhir — isi Harga Beli Terakhir dulu supaya stok ini bernilai (modal/HPP benar). Hanya lokasi Anda yang tampil. Untuk menambah/mengurangi stok item yang sudah ada, gunakan menu Penyesuaian Stok, bukan edit item ini.',
            'modul'   => 'master_bahan_baku',
            'urutan'  => 1,
            'aktif'   => true,
        ]);

        // Sprint Unit Family (2026-10-02, porting dari erp-dimsum).
        Tooltip::updateOrCreate(['key' => 'adjustment.unit_input'], [
            'key'     => 'adjustment.unit_input',
            'title'   => 'Unit',
            'content' => 'Kalau item punya Unit Beli (mis. pack), dropdown ini menawarkan pilihan hitung stok fisik dalam unit itu — Qty Stok Fisik yang kamu input dianggap per-unit-beli, sistem otomatis convert ke satuan pakai saat disimpan. Audit trail input asli tercatat di catatan.',
            'modul'   => 'adjustment',
            'urutan'  => 1,
            'aktif'   => true,
        ]);
    }

    private function seedPosTransaksiTooltips(): void
    {
        $data = [
            [
                'key'     => 'pos.tipe_transaksi',
                'title'   => 'Tipe Transaksi',
                'content' => 'Dine-in butuh Nomor Meja (kalau diaktifkan outlet ini), Takeaway kena Takeaway Fee otomatis kalau outlet men-setnya. Cuma tipe yang aktif di outlet ini yang tampil.',
            ],
            [
                'key'     => 'pos.nomor_meja',
                'title'   => 'Nomor Meja',
                'content' => 'Wajib diisi untuk transaksi Dine-in kalau outlet mengaktifkan fitur ini — membantu pelayan mengantar pesanan ke meja yang benar.',
            ],
            [
                'key'     => 'pos.item_tambahan',
                'title'   => 'Item Tambahan',
                'content' => 'Item 1-klik seperti garpu (gratis) atau saus extra (berbayar) — klik langsung masuk keranjang tanpa perlu cari di grid produk utama.',
            ],
            [
                'key'     => 'pos.split_payment',
                'title'   => 'Split Payment',
                'content' => 'Bagi 1 tagihan ke beberapa metode bayar sekaligus, misal sebagian Tunai dan sebagian QRIS — klik "+ Tambah Metode Bayar" untuk menambah baris pembayaran baru.',
            ],
            [
                'key'     => 'pos.bill_tersimpan',
                'title'   => 'Bill Tersimpan',
                'content' => 'Order yang disimpan lewat "Save Bill" (belum bayar, belum potong stok). "Tunai Pas" = bayar cepat tunai sejumlah tagihan. "Bayar..." = pilih metode lain / split payment. Tombol Batalkan (ikon silang merah) hanya muncul untuk user dengan izin "Batalkan Bill Tersimpan".',
            ],
        ];
        foreach ($data as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'pos', 'urutan' => 20, 'aktif' => true]));
        }
    }

    private function seedSetoranKasirTooltips(): void
    {
        $data = [
            [
                'key'     => 'setoran_kasir.total_disetor',
                'title'   => 'Jumlah Uang Tunai yang Diserahkan',
                'content' => 'Isi uang tunai fisik yang kamu serahkan ke HO. Kalau beda dari total sistem, selisihnya otomatis tercatat dan tampil ke HO saat approval.',
            ],
            [
                'key'     => 'setoran_kasir.bukti_foto',
                'title'   => 'Bukti Foto',
                'content' => 'Opsional — foto uang tunai atau catatan hitung fisik, membantu HO verifikasi kalau ada selisih besar.',
            ],
            [
                'key'     => 'setoran_kasir.catatan_kasir',
                'title'   => 'Catatan',
                'content' => 'Jelaskan kalau ada selisih (misal: "kurang Rp5.000 karena kembalian kurang pas") — memudahkan HO memahami tanpa perlu tanya balik.',
            ],
            [
                'key'     => 'setoran_kasir.alasan_reject',
                'title'   => 'Alasan Penolakan',
                'content' => 'Wajib diisi jelas dan spesifik — ini yang akan dibaca kasir untuk tahu apa yang perlu diperbaiki sebelum submit ulang.',
            ],
            [
                'key'     => 'setoran_kasir.catatan_ho',
                'title'   => 'Catatan HO',
                'content' => 'Opsional, cuma tampil ke kasir setelah setoran disetujui — bisa dipakai untuk apresiasi atau catatan administratif ringan.',
            ],
        ];
        foreach ($data as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'setoran_kasir', 'urutan' => 1, 'aktif' => true]));
        }
    }

    private function seedLaporanSetoranKasirTooltips(): void
    {
        $data = [
            [
                'key'     => 'laporan_setoran_kasir.filter_tanggal',
                'title'   => 'Rentang Tanggal',
                'content' => 'Filter berdasarkan tanggal setoran (bukan tanggal kapan disubmit) — default menampilkan bulan berjalan.',
            ],
            [
                'key'     => 'laporan_setoran_kasir.filter_status',
                'title'   => 'Filter Status',
                'content' => 'Menunggu = belum diproses HO, Disetujui = uang sudah masuk Kas HO, Ditolak = kasir perlu revisi & submit ulang.',
            ],
        ];
        foreach ($data as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'laporan_setoran_kasir', 'urutan' => 1, 'aktif' => true]));
        }
    }

    private function seedDashboardOwnerTooltips(): void
    {
        $data = [
            [
                'key'     => 'dashboard_owner.uang_belum_disetor',
                'title'   => 'Uang Belum Disetor',
                'content' => 'Total setoran yang statusnya masih Menunggu atau Ditolak — hari yang kasirnya belum submit sama sekali TIDAK ikut terhitung di sini.',
            ],
            [
                'key'     => 'dashboard_owner.kas_ho',
                'title'   => 'Kas HO Saat Ini',
                'content' => 'Saldo kas tunai di Gudang Pusat — naik otomatis setiap kali Setoran Kasir dari outlet manapun di-approve.',
            ],
        ];
        foreach ($data as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'dashboard_owner', 'urutan' => 1, 'aktif' => true]));
        }

        // Sprint Analytics Dashboard (2026-10-02) — 5 metrik penjualan.
        $analytics = [
            ['key' => 'dashboard_analytics.periode',
             'title' => 'Rentang Waktu',
             'content' => 'Pilih rentang waktu untuk menganalisa 5 metrik di bawah. Keseluruhan = semua data historis. Tahun Berjalan = 1 Januari sampai hari ini. Bulan Ini = tanggal 1 bulan berjalan sampai hari ini. Hari Ini = hanya transaksi hari ini.'],
            ['key' => 'dashboard_analytics.avg_tx_value',
             'title' => 'Rata-rata Nilai per Transaksi',
             'content' => 'Total omzet dibagi jumlah transaksi di rentang waktu terpilih. Menunjukkan nilai belanja rata-rata pelanggan — turun berarti pelanggan cenderung beli lebih sedikit per kunjungan, naik berarti sebaliknya. Order dibatalkan tidak dihitung.'],
            ['key' => 'dashboard_analytics.avg_daily_tx',
             'title' => 'Rata-rata Jumlah Transaksi/Hari',
             'content' => 'Total jumlah transaksi dibagi jumlah hari dalam rentang. Menunjukkan seberapa ramai penjualan harian rata-rata. Untuk Keseluruhan, dihitung dari transaksi pertama sampai hari ini (bukan tahun kalender penuh).'],
            ['key' => 'dashboard_analytics.avg_daily_revenue',
             'title' => 'Rata-rata Omzet Harian',
             'content' => 'Total omzet dibagi jumlah hari dalam rentang. Berguna untuk perencanaan cash flow — kalau bulan ini omzet harian rata-rata Rp5jt, ekspektasi omzet 30 hari sekitar Rp150jt.'],
        ];
        foreach ($analytics as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'dashboard_analytics', 'urutan' => 1, 'aktif' => true]));
        }

        // Sprint Analytics Laporan Penjualan (2026-10-05).
        Tooltip::updateOrCreate(['key' => 'laporan_penjualan.analytics_section'], [
            'key' => 'laporan_penjualan.analytics_section',
            'title' => 'Analytics Penjualan',
            'content' => 'Ringkasan 5 metrik agregat (rata-rata nilai & jumlah transaksi, hari tertinggi, rata-rata omzet harian) — mengikuti filter tanggal & cabang di form di atas. Juga ikut ke Export PDF & Excel. Metrik yang sama ditampilkan di Dashboard Pusat/Cabang.',
            'modul' => 'laporan_penjualan',
            'urutan' => 1,
            'aktif' => true,
        ]);

        // Sprint Closing Periode (2026-10-17).
        $closing = [
            ['key' => 'closing.jenis', 'title' => 'Jenis Closing',
             'content' => 'Label arsip: Harian, Mingguan, Bulanan, atau Custom. Tidak membatasi tanggal — rentang tetap ditentukan oleh kolom Periode. Closing harian dan bulanan boleh mencakup tanggal yang sama.'],
            ['key' => 'closing.periode', 'title' => 'Periode Closing',
             'content' => 'Tanggal bebas (custom), maksimal 366 hari dan tidak boleh melewati hari ini. "Siklus tgl 26" = tanggal 26 bulan lalu s/d 25 bulan ini (angka bisa diganti).'],
            ['key' => 'closing.cakupan', 'title' => 'Cakupan',
             'content' => 'Satu cabang = angka cabang itu saja. Konsolidasi = gabungan semua cabang; setoran antar cabang & penjualan internal Roastery dieliminasi supaya tidak dobel. Konsolidasi Final mengunci semua cabang.'],
            ['key' => 'closing.kunci', 'title' => 'Kunci Closing (Final)',
             'content' => 'Angka dihitung ulang lalu disimpan permanen. Transaksi bertanggal di periode ini (penjualan, transaksi keuangan, setoran, transfer kas) tidak bisa ditambah/diubah/dihapus sampai Owner membuka kuncinya.'],
            ['key' => 'closing.dalam_perjalanan', 'title' => 'Dalam Perjalanan',
             'content' => 'Setoran yang sudah keluar dari kas pengirim tapi belum dikonfirmasi diterima. Belum masuk saldo kas mana pun, jadi ditampilkan terpisah supaya total uang tidak terlihat hilang.'],
            ['key' => 'closing.persediaan', 'title' => 'Pembelian Persediaan & Aset',
             'content' => 'Uang keluar untuk beli bahan/stok (PBB, PO supplier, pembelian internal dari Roastery) dan aset. Tidak dihitung sebagai beban karena biaya bahan sudah masuk lewat HPP saat produk terjual.'],
            ['key' => 'closing.eliminasi', 'title' => 'Eliminasi Penjualan Internal',
             'content' => 'Penjualan Roastery ke outlet sendiri (kanal Internal). Dalam konsolidasi uang & barang hanya pindah di dalam usaha, jadi omzet dan HPP-nya dikeluarkan.'],
            ['key' => 'closing.stok', 'title' => 'Nilai Stok Akhir',
             'content' => 'Posisi stok pada akhir periode, dihitung mundur dari stok sekarang dikurangi pergerakan setelah tanggal selesai. Nilai = qty × rata-rata harga batch FIFO (estimasi). Produk jual tanpa stok fisik tidak termasuk.'],
            ['key' => 'closing.bandingkan', 'title' => 'Bandingkan dengan Data Saat Ini',
             'content' => 'Menghitung ulang periode yang sama dari data sekarang dan menampilkan selisihnya. Snapshot closing tidak berubah — ini hanya untuk melihat apakah ada koreksi setelah closing.'],
        ];
        foreach ($closing as $i => $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'closing', 'urutan' => $i + 1, 'aktif' => true]));
        }

        // Sprint Label Cup (2026-10-19).
        $labelCup = [
            ['key' => 'cabang.label_cup_aktif', 'title' => 'Label Cup',
             'content' => 'Stiker gelas minuman (1 stiker = 1 gelas), dicetak terpisah dari struk: saat Charge takeaway, Save Bill dine-in, dan approve pesanan QR. Matikan kalau outlet ini tidak punya printer label.'],
            ['key' => 'cabang.label_cup_kategori', 'title' => 'Kategori Berlabel',
             'content' => 'Hanya item dari kategori yang dicentang yang dibuatkan label. Default Kopi dan Manual Brew. Kalau semua tidak dicentang, tidak ada label yang tercetak.'],
            ['key' => 'cabang.label_cup_ukuran', 'title' => 'Ukuran Stiker',
             'content' => 'Lebar × tinggi stiker dalam mm (umum: 50×30 atau 40×30). Dipakai untuk ukuran halaman Cetak Browser dan perintah printer label Bluetooth (TSPL).'],
        ];
        foreach ($labelCup as $i => $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'label_cup', 'urutan' => $i + 1, 'aktif' => true]));
        }

        // 2026-10-30 — pilihan Gratis/Pakai Master di komposisi resep dihapus
        // dari form, tooltip lamanya dinonaktifkan (tidak dihapus).
        Tooltip::whereIn('key', ['resep_bumbu.mode_harga', 'master_produk_jual.mode_harga'])->update(['aktif' => false]);

        // Sprint Identitas Usaha (2026-11-03).
        $identitas = [
            ['key' => 'pengaturan_umum.nama_singkat', 'title' => 'Nama Singkat',
             'content' => 'Versi pendek nama usaha untuk tempat sempit: sidebar, judul tab browser, header struk, ikon aplikasi di HP. Maksimal 30 huruf. Kosongkan kalau ingin memakai Nama Usaha lengkap.'],
            ['key' => 'pengaturan_umum.tagline', 'title' => 'Tagline',
             'content' => 'Kalimat singkat di bawah nama usaha (mis. "Coffee Shop & Roastery"). Tampil di sidebar, header laporan PDF, slip gaji, dan footer struk bawaan. Boleh dikosongkan.'],
            ['key' => 'pengaturan_umum.logo', 'title' => 'Logo Usaha',
             'content' => 'Tampil di halaman login, sidebar, laporan PDF, menu QR pelanggan, TV Antrian, dan aplikasi kasir. Favicon & ikon aplikasi (PWA) dibuat otomatis dari logo ini. Paling bagus PNG latar transparan berbentuk persegi/bulat.'],
            ['key' => 'pengaturan_umum.warna', 'title' => 'Warna Tampilan',
             'content' => 'Pilih tema siap pakai atau atur sendiri warna utama, sidebar dan latar. Kosong = warna bawaan program (tampilan tidak berubah). Begitu warna diatur, tombol, ikon, link dan grafik ikut warna utama. Warna yang terlalu terang/gelap sehingga tulisan susah dibaca ditolak. Warna merah/hijau/kuning penanda arti dan struk/label tidak ikut berubah.'],
        ];
        foreach ($identitas as $i => $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'pengaturan', 'urutan' => $i + 1, 'aktif' => true]));
        }

        // 4.49 (porting erp-dimsum 4.46) — Laporan Transaksi / Produk / Kategori (menu Penjualan).
        $laporanKasir = [
            ['key' => 'laporan_transaksi_kasir.pendapatan', 'title' => 'Pendapatan',
             'content' => 'Uang yang dibayar pelanggan: sudah dikurangi diskon, termasuk service charge dan take away fee. Transaksi dibatalkan, dihapus, atau bill belum dibayar tidak dihitung.'],
            ['key' => 'laporan_transaksi_kasir.keuntungan', 'title' => 'Keuntungan',
             'content' => 'Pendapatan dikurangi modal bahan (HPP) setiap order. Gaji, sewa, dan biaya operasional lain tidak ikut dikurangi.'],
            ['key' => 'laporan_transaksi_kasir.rentang', 'title' => 'Rentang tanggal',
             'content' => 'Pilih tanggal awal dan akhir lalu klik Tampilkan. Rentang sampai 3 bulan tampil per hari, lebih panjang tampil per bulan. Klik bulan/hari untuk rincian.'],
            ['key' => 'laporan_transaksi_kasir.tingkat', 'title' => 'Klik untuk rincian',
             'content' => 'Klik batang grafik atau baris tabel untuk turun: tahun → bulan → hari → transaksi → struk. Tombol Kembali naik satu tingkat.'],
            ['key' => 'laporan_transaksi_kasir.internal', 'title' => 'Penjualan Internal Roastery',
             'content' => 'Biji kopi yang dijual Roastery ke outlet sendiri. Di Semua Cabang tidak dihitung supaya pendapatan tidak dobel (outlet juga menjual minumannya). Pilih cabang Roastery di pojok kanan atas untuk melihatnya.'],
            ['key' => 'laporan_produk_kasir.pendapatan', 'title' => 'Pendapatan produk',
             'content' => 'Penjualan produk dikurangi bagian diskon order. Belum termasuk service charge & take away fee (ditampilkan terpisah di bawah tabel).'],
            ['key' => 'laporan_produk_kasir.penjualan', 'title' => 'Penjualan',
             'content' => 'Harga × qty di keranjang, sebelum diskon order.'],
            ['key' => 'laporan_produk_kasir.diskon', 'title' => 'Diskon',
             'content' => 'Diskon order dibagi ke setiap produk di order itu sesuai porsi harganya.'],
            ['key' => 'laporan_kategori_kasir.rincian', 'title' => 'Rincian per kategori',
             'content' => 'Angka kategori = jumlah semua produk di kategori itu. Klik baris kategori untuk melihat produknya; produk tanpa kategori masuk "Tanpa kategori".'],
        ];
        foreach ($laporanKasir as $i => $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'penjualan', 'urutan' => 70 + $i, 'aktif' => true]));
        }

        // Produksi bahan setengah jadi di gudang (2026-11-06)
        $produksi = [
            ['key' => 'produksi.barang_hasil', 'title' => 'Barang hasil',
             'content' => 'Barang setengah jadi yang dibuat, mis. Saus Padang atau Cup Kopi Isi. Daftarkan dulu di Bahan Baku & Kemasan. Satu barang hanya punya satu resep produksi.'],
            ['key' => 'produksi.qty_hasil_resep', 'title' => 'Hasil per resep',
             'content' => 'Berapa yang jadi dari takaran bahan di bawah, dalam satuan barang hasil. Mis. takaran untuk 1 liter Saus Padang → isi 1. Saat produksi 5 liter, takaran dikali 5 otomatis.'],
            ['key' => 'produksi.satuan_takaran', 'title' => 'Satuan takaran',
             'content' => 'Boleh berbeda dengan satuan stok bahan: g/kg/ons dan ml/liter dikonversi otomatis (100 g dari bahan yang stoknya kg = 0,1 kg). Satuan lain (pcs, botol) dipotong apa adanya.'],
            ['key' => 'produksi.qty_rencana', 'title' => 'Rencana dibuat',
             'content' => 'Jumlah yang direncanakan, dalam satuan barang hasil. Bahan dipotong dari stok gudang sebanyak resep × rencana ini.'],
            ['key' => 'produksi.qty_hasil', 'title' => 'Hasil nyata',
             'content' => 'Jumlah yang benar-benar jadi setelah dimasak/dibuat. Angka ini yang menambah stok. Kalau lebih sedikit dari rencana, susutnya ikut dihitung ke modal per unit.'],
            ['key' => 'produksi.modal', 'title' => 'Modal per unit',
             'content' => 'Otomatis = total modal FIFO bahan yang terpakai ÷ hasil nyata. Bisa diisi manual kalau ada biaya lain (gas, tenaga) yang mau dimasukkan. Angka ini menjadi modal stok barang hasil.'],
            ['key' => 'produksi.batalkan', 'title' => 'Batalkan produksi',
             'content' => 'Stok hasil ditarik dan bahan dikembalikan ke gudang dengan modal semula. Hanya bisa kalau hasil produksi ini belum terpakai atau terkirim.'],
        ];
        foreach ($produksi as $i => $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'stok', 'urutan' => 80 + $i, 'aktif' => true]));
        }

        // Kiriman Cabang — gudang/roastery → cabang (2026-11-06). pos.* menimpa teks lama Roastery
        // (dulu stok & kas outlet langsung berubah, sekarang menunggu cabang menekan Terima).
        $kiriman = [
            ['key' => 'pos.customer_type', 'title' => 'Jenis Pembeli', 'modul' => 'penjualan', 'urutan' => 20,
             'content' => 'Retail: pembeli datang langsung. Wholesale: pembeli partai/B2B (dicatat terpisah di laporan). Kirim ke Cabang: dijual ke cabang sendiri — stok keluar sekarang, uang dan stok masuk di cabang baru terjadi saat cabang menekan Terima di menu Kiriman Cabang.'],
            ['key' => 'pos.outlet_tujuan', 'title' => 'Cabang Tujuan', 'modul' => 'penjualan', 'urutan' => 21,
             'content' => 'Cabang yang menerima kiriman. Yang masuk ke stok cabang = bahan di komposisi Produk Jual × jumlah (produk tanpa komposisi dikirim sebagai barang itu sendiri). Kas tunai cabang terpotong senilai kiriman saat Terima.'],
            ['key' => 'cabang.jenis_pembeli_aktif', 'title' => 'Jenis Pembeli di POS', 'modul' => 'cabang', 'urutan' => 30,
             'content' => 'Khusus cabang Gudang Pusat / Roastery. OFF (bawaan): POS cabang ini berjualan biasa (Retail), pilihan Jenis Pembeli tidak tampil. ON: di POS muncul pilihan Retail / Wholesale / Kirim ke Cabang. Nyalakan kalau gudang ini mengirim barang ke cabang lewat POS.'],
            ['key' => 'kiriman.qty_diterima', 'title' => 'Jumlah sampai', 'modul' => 'stok', 'urutan' => 90,
             'content' => 'Isi jumlah yang benar-benar datang. Kalau kurang dari yang dikirim, sisanya otomatis kembali ke stok pengirim dan total yang dibayar cabang ikut turun.'],
            ['key' => 'kiriman.tolak', 'title' => 'Tolak kiriman', 'modul' => 'stok', 'urutan' => 91,
             'content' => 'Semua barang kembali ke stok pengirim dengan modal semula, tidak ada uang yang berpindah. Untuk barang yang sudah diterima, gunakan Retur.'],
            ['key' => 'cabang.qr_ordering_active', 'title' => 'Pesan lewat QR di meja', 'modul' => 'cabang', 'urutan' => 31,
             'content' => 'ON: pelanggan yang memindai QR meja (Master Meja) bisa memilih menu dari HP dan mengirim pesanan; pesanan menunggu disetujui di Penjualan → Antrian Kasir. OFF (bawaan): QR menampilkan "QR ordering belum aktif, silakan pesan lewat kasir". Meja & Layout Meja tetap bisa dipakai kasir.'],
            // Tim IT (porting dimsum 4.53)
            ['key' => 'tim_it.password', 'title' => 'Kata sandi Tim IT', 'modul' => 'lainnya', 'urutan' => 1,
             'content' => 'Minimal 12 karakter, berisi huruf dan angka. Pakai kata sandi yang berbeda di setiap instalasi usaha.'],
            ['key' => 'paket.modul', 'title' => 'Modul aktif', 'modul' => 'lainnya', 'urutan' => 2,
             'content' => 'Modul yang boleh dipakai usaha ini. Modul mati: menu & izin hilang untuk semua user (termasuk Owner), data tetap aman.'],
            // Tahap P porting dimsum (perbaikan bug)
            ['key' => 'master_produk_jual.jenis_menu', 'title' => 'Jenis Menu (opsional)', 'modul' => 'master_produk_jual', 'urutan' => 90,
             'content' => 'Kelompok produk untuk Laporan Laba Rugi pilihan "Per Jenis Menu" (mis. Racikan Kopi, Kitchen). Daftar Jenis Menu diatur di menu Penjualan → Jenis Menu. Tidak mengubah harga, stok, atau tampilan POS.'],
            ['key' => 'penggajian.bayar_kas', 'title' => 'Dibayar dari kas', 'modul' => 'penggajian', 'urutan' => 90,
             'content' => 'Kas yang uangnya dipakai membayar gaji. Saldo kas ini berkurang sebesar total gaji dan tercatat di Kas & Transaksi (kategori Gaji Karyawan). Pilihan: kas cabang karyawan atau kas Gudang Pusat. Salah pilih? Klik Batal Bayar lalu bayar ulang.'],
            ['key' => 'recurring.frekuensi', 'title' => 'Frekuensi', 'modul' => 'keuangan', 'urutan' => 6,
             'content' => 'Harian = setiap hari; Mingguan = setiap hari yang sama dengan Tanggal Mulai; Bulanan = setiap tanggal jatuh tempo (29–31 → hari terakhir bulan pendek); Tahunan = tanggal jatuh tempo di bulan Tanggal Mulai. Dibuat 1 kali per periode — tidak akan dobel.'],
            ['key' => 'recurring.tanggal_jatuh_tempo', 'title' => 'Tanggal Jatuh Tempo', 'modul' => 'keuangan', 'urutan' => 7,
             'content' => 'Untuk frekuensi Bulanan & Tahunan. Kalau hari itu tidak ada yang membuka aplikasi, transaksi tetap dibuat saat aplikasi dibuka berikutnya (bertanggal jatuh tempo).'],
            ['key' => 'paket.aktif_sampai', 'title' => 'Aktif sampai', 'modul' => 'lainnya', 'urutan' => 3,
             'content' => 'Hari terakhir langganan berlaku. Kosong = tanpa batas. Sesudahnya masa tenggang, lalu baca-saja. Tim IT tidak terkena baca-saja.'],
        ];
        foreach ($kiriman as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['aktif' => true]));
        }

        // Label Cup — atur posisi per perangkat (2026-11-06, foto Blueprint terpotong)
        Tooltip::updateOrCreate(['key' => 'label_cup.posisi'], ['title' => 'Atur posisi label', 'modul' => 'penjualan', 'urutan' => 60, 'aktif' => true,
            'content' => 'Kalau tulisan terpotong atau tidak pas di stiker: cetak label uji, lalu geser kiri/kanan atau atas/bawah dalam mm sampai bingkainya pas di tepi stiker. Disimpan di perangkat ini saja.']);

        Tooltip::updateOrCreate(['key' => 'cabang.label_cup_geser'], ['title' => 'Geser posisi label', 'modul' => 'penjualan', 'urutan' => 61, 'aktif' => true,
            'content' => 'Printer & gulungan stiker bisa menggeser isi label beberapa mm. Kiri terlalu lebar dan kanan terpotong → isi minus (mis. -3,5). Kanan terlalu lebar → plus. Berlaku untuk semua HP/tablet cabang ini.']);

        // Retur Cabang (2026-11-06)
        foreach ([
            ['key' => 'retur_cabang.uang_kembali', 'title' => 'Uang dikembalikan?',
             'content' => 'Ya: kas tunai cabang mendapat kembali harga kiriman, pendapatan pengirim turun, rugi ditanggung pengirim. Tidak: barang saja yang dikembalikan, tidak ada uang berpindah, rugi ditanggung cabang ini.'],
            ['key' => 'retur_cabang.koreksi', 'title' => 'Order koreksi',
             'content' => 'Order bernilai minus yang dibuat otomatis di pengirim saat retur dengan uang kembali diterima, supaya pendapatan dan keuntungan di laporan ikut turun. Tidak bisa dibatalkan atau diedit.'],
        ] as $i => $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['modul' => 'stok', 'urutan' => 92 + $i, 'aktif' => true]));
        }

        // 4.64 — Penjualan Offline / Online (harga online)
        foreach ([
            ['key' => 'cabang.penjualan_online_aktif', 'title' => 'Penjualan Online', 'modul' => 'cabang', 'urutan' => 32,
             'content' => 'OFF (bawaan): tidak ada yang berubah. ON: di POS cabang ini muncul pilihan Offline / Online di sebelah tipe transaksi, Produk Jual punya kolom Harga Jual Online, dan Laporan Transaksi / Produk / Kategori punya filter Semua / Offline / Online.'],
            ['key' => 'master_produk_jual.harga_jual_online', 'title' => 'Harga Jual Online', 'modul' => 'master_produk_jual', 'urutan' => 91,
             'content' => 'Harga yang dipakai POS saat kasir memilih Online (pesanan lewat aplikasi online). Kosong = sama dengan Harga Jual. Varian yang punya harga sendiri tetap memakai harga variannya.'],
            ['key' => 'pos.kanal_penjualan', 'title' => 'Offline / Online', 'modul' => 'penjualan', 'urutan' => 23,
             'content' => 'Offline: pembeli datang ke toko, harga = Harga Jual. Online: pesanan lewat aplikasi online, harga = Harga Jual Online (kosong = Harga Jual). Mengganti pilihan langsung mengganti harga di daftar produk dan Item Order. Transaksi tercatat Offline/Online di laporan. Pilihan tetap sampai diganti.'],
            ['key' => 'laporan_kasir.kanal', 'title' => 'Penjualan Offline / Online', 'modul' => 'penjualan', 'urutan' => 24,
             'content' => 'Semua: semua penjualan. Offline / Online: hanya transaksi yang dicatat kasir dengan pilihan itu di POS. Transaksi sebelum fitur ini dinyalakan tercatat Offline.'],
        ] as $d) {
            Tooltip::updateOrCreate(['key' => $d['key']], array_merge($d, ['aktif' => true]));
        }

        // Tooltip lama (firstOrCreate di atas tidak menimpa) yang masih menyebut
        // nama Kopi Drip → penanda, ditampilkan sesuai Pengaturan Umum.
        Tooltip::where('content', 'like', '%Kopi Drip%')->get()->each(function (Tooltip $t) {
            $t->update(['content' => str_replace(['Kopi Drip Sidikalang', 'Kopi Drip'], ['{nama_usaha}', '{nama_singkat}'], $t->content)]);
        });
    }
}
