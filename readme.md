# Masmonseo Content Generator

Plugin WordPress untuk otomatisasi dan pembuatan konten massal dengan antarmuka pengguna yang modern. Plugin ini dirancang untuk membantu Anda membuat banyak postingan, halaman, atau jenis postingan khusus lainnya secara efisien dari satu set data.

## Fitur Utama

- **Generator Konten Massal**: Buat ratusan artikel dari satu template dengan menggunakan data dinamis.
- **Dukungan Spintax**: Buat variasi judul dan konten yang unik dan acak menggunakan format `{kata1|kata2|kata3}` untuk meningkatkan SEO dan menghindari konten duplikat.
- **Dukungan Advanced Custom Fields (ACF)**: Petakan data dari sumber Anda langsung ke bidang ACF untuk konten yang lebih kaya dan terstruktur.
- **Manajer Preset**: Simpan dan muat konfigurasi generator Anda. Tidak perlu lagi mengatur ulang semuanya dari awal setiap kali Anda ingin membuat konten.
- **Smart Delay**: Secara otomatis menyesuaikan jeda waktu antar pembuatan postingan untuk memastikan kinerja server yang optimal dan menghindari pemblokiran oleh host.
- **Pemetaan Data Fleksibel**: Gunakan data dari textarea dengan format `[placeholder]` (misalnya, `[kota]`, `[provinsi]`) untuk menyisipkan data secara dinamis ke dalam judul, konten, dan bidang ACF.
- **Dukungan Taksonomi**: Tetapkan kategori atau taksonomi khusus lainnya ke postingan yang dibuat secara otomatis.
- **Gambar Unggulan Acak**: Pilih beberapa gambar dari Media Library Anda, dan plugin akan secara acak menetapkannya sebagai gambar unggulan untuk setiap postingan baru.
- **Pembuatan Tag Otomatis**: Secara otomatis menghasilkan dan menetapkan tag acak ke postingan yang baru dibuat.
- **Antarmuka Pengguna Modern**: Antarmuka yang bersih dan mudah digunakan terintegrasi dengan dasbor WordPress Anda.

## Cara Penggunaan

1.  **Instal dan Aktifkan** plugin.
2.  Buka menu **Masmonseo Gen** di dasbor WordPress Anda.
3.  **Konfigurasi Post**:
    *   Pilih **Post Type** yang diinginkan (misalnya, Post, Page, atau Custom Post Type lainnya).
    *   Pilih **Kategori** atau taksonomi lain yang relevan.
4.  **Konten Artikel**:
    *   Tulis **Judul Post**. Anda bisa menggunakan Spintax (contoh: `{Jasa|Layanan} Pembuatan Website di [kota]`) dan placeholder.
    *   Tulis **Isi Artikel** di editor. Anda juga bisa menggunakan Spintax dan placeholder di sini.
5.  **Data Source**:
    *   Isi **Target Loop Data**. Setiap baris mewakili satu postingan, dan kolom dipisahkan oleh tanda pipa (`|`). Contoh:
        ```
        Jakarta|DKI Jakarta|Jl. Sudirman|12190
        Surabaya|Jawa Timur|Jl. Basuki Rahmat|60261
        ```
    *   (Opsional) Isi **ACF Field Mapping** jika Anda menggunakan Advanced Custom Fields. Setiap baris memetakan nama bidang ke placeholder. Contoh:
        ```
        nama_kota=[kota]
        kode_pos=[kodepos]
        ```
6.  **Media & Tags**:
    *   Klik tombol **Pilih Gambar** untuk memilih satu atau lebih gambar dari Media Library yang akan digunakan sebagai gambar unggulan secara acak.
    *   Centang **Auto Generate Tags** jika Anda ingin tag dibuat secara otomatis.
7.  **(Opsional) Simpan Konfigurasi**:
    *   Jika Anda ingin menggunakan pengaturan ini lagi nanti, masukkan nama di bawah **Simpan Konfigurasi Saat Ini** dan klik **Save**.
8.  **Mulai Generate**:
    *   Klik tombol **Start Generate Posts**. Plugin akan mulai membuat postingan sesuai dengan konfigurasi Anda dengan jeda "pintar" untuk menjaga stabilitas.

## Placeholder Data

Plugin menggunakan placeholder berikut berdasarkan data di "Target Loop Data":

-   `[kota]`: Mengambil data dari kolom pertama.
-   `[provinsi]`: Mengambil data dari kolom kedua.
-   `[alamat]`: Mengambil data dari kolom ketiga.
-   `[kodepos]`: Mengambil data dari kolom keempat.

Anda dapat menggunakan placeholder ini di Judul, Konten, dan pemetaan ACF.

---
Dibuat oleh **Masmonseo Engineer**.
