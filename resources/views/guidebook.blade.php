@extends('layouts.app')

@section('title', 'Guidebook — Muscle Verse')
@section('description', 'Panduan lengkap bermain Muscle Verse: komponen, persiapan, alur permainan, kartu, resource, gerbang level, Recovery Zone, dan Battle.')
@section('body_class', 'page-guide')

@php
    $toc = [
        'pengenalan' => 'Pengenalan',
        'komponen'   => 'Komponen',
        'persiapan'  => 'Persiapan',
        'alur'       => 'Alur Permainan',
        'kartu'      => 'Jenis Kartu',
        'resource'   => 'Resource',
        'gerbang'    => 'Gerbang Level',
        'recovery'   => 'Recovery Zone',
        'battle'     => 'Battle',
        'akhir'      => 'Akhir Permainan',
        'aplikasi'   => 'Menggunakan Aplikasi',
        'glosarium'  => 'Glosarium',
    ];
@endphp

@section('content')
<section class="guide-hero">
    <div class="container">
        <span class="pill">Guidebook · Draf v0.1</span>
        <h1>Panduan Bermain Muscle Verse</h1>
        <p>Semua yang perlu kamu tahu untuk memulai, dari membuka kotak sampai menamatkan Level 3.</p>
        <div class="hero__cta">
            <button type="button" class="btn btn--cream" data-print><x-icon name="printer" :size="20" /> Cetak / Simpan PDF</button>
        </div>
    </div>
</section>

<div class="container guide">
    <aside class="guide__toc" aria-label="Daftar isi">
        <b>Daftar Isi</b>
        <ol>
            @foreach ($toc as $id => $label)
                <li><a href="#{{ $id }}">{{ $label }}</a></li>
            @endforeach
        </ol>
    </aside>

    <article class="guide__body">

        <section id="pengenalan">
            <h2><span>1</span> Pengenalan</h2>
            <p>
                <b>Muscle Verse: Muscle Foundation</b> adalah boardgame edukasi tentang fisiologi otot rangka.
                Pemain memilih salah satu karakter (Aktin, Miosin, Titin, atau Troponin) lalu menjelajahi tiga level: <b>Struktur Otot</b>, <b>Kontraksi Otot</b>,
                serta <b>Energi dan Kelelahan Otot</b>. Selama perjalanan, pemain mengumpulkan resource
                (ATP, Ca²⁺, Glukosa) untuk membuka gerbang menuju level berikutnya.
            </p>
            <div class="facts">
                <div><b>2–4</b><span>pemain</span></div>
                <div><b>3</b><span>level</span></div>
                <div><b>1 HP</b><span>per pemain</span></div>
                <div><b>30–45</b><span>menit (3 level)</span></div>
                <div><b>15+</b><span>tahun ke atas</span></div>
            </div>
            <p><b>Tujuan:</b> menamatkan ketiga level dengan skor akhir setinggi mungkin.</p>
        </section>

        <section id="komponen">
            <h2><span>2</span> Komponen</h2>
            <table class="table table--compact">
                <thead><tr><th>Komponen</th><th>Jumlah</th></tr></thead>
                <tbody>
                    <tr><td>Papan permainan</td><td>1</td></tr>
                    <tr><td>Pion karakter: Aktin, Miosin, Titin, Troponin</td><td>4</td></tr>
                    <tr><td>Dadu</td><td>1</td></tr>
                    <tr><td>Kartu Materi Pembuka (satu per level)</td><td>3</td></tr>
                    <tr><td>Kartu Pengetahuan</td><td>12</td></tr>
                    <tr><td>Kartu Tantangan</td><td>12</td></tr>
                    <tr><td>Kartu Kejadian</td><td>8</td></tr>
                    <tr><td>Kartu Recovery</td><td>4</td></tr>
                    <tr><td>Buku panduan</td><td>1</td></tr>
                </tbody>
            </table>
            <p>Isi setiap kartu diundi oleh server berdasarkan kode kartunya, jadi satu kartu fisik bisa memunculkan soal atau materi yang berbeda di tiap permainan.</p>
            @php($photoMain = \App\Support\BoardgamePhotos::all()['main'])
            @if ($photoMain)
                <figure class="photo-main photo-main--guide">
                    <img src="{{ $photoMain['url'] }}" alt="Isi kotak boardgame Muscle Verse" width="{{ $photoMain['width'] }}" height="{{ $photoMain['height'] }}" loading="lazy">
                    <figcaption>Isi kotak Muscle Verse</figcaption>
                </figure>
            @else
                <p class="todo">Foto isi kotak menyusul.</p>
            @endif
        </section>

        <section id="persiapan">
            <h2><span>3</span> Persiapan</h2>
            <ol class="numbered">
                <li>Letakkan papan di tengah meja. Kocok setiap jenis kartu dan tumpuk sesuai levelnya.</li>
                <li>Setiap pemain memasang aplikasi Muscle Verse dan masuk ke akunnya.</li>
                <li>Satu pemain menjadi <b>host</b>: pilih <i>Masuk Room → Buat Room</i>. Aplikasi menampilkan kode room (contoh: <code>MV-4748</code>) di Lobi Room.</li>
                <li>Pemain lain memilih <i>Gabung Room</i>, lalu memasukkan kode room dan menekan <b>Gabung</b>. Satu room maksimal 4 pemain.</li>
                <li>Setiap pemain memilih karakter (Aktin, Miosin, Titin, atau Troponin), lalu menekan <b>Siap</b>. Setelah semua siap, host menekan <b>Mulai Permainan</b>.</li>
                <li>Letakkan pion di petak awal Level 1.</li>
            </ol>
        </section>

        <section id="alur">
            <h2><span>4</span> Alur Permainan</h2>
            <p>Setiap level dimainkan dengan urutan berikut:</p>
            <div class="flow">
                <div class="flow__step"><x-icon name="book" :size="26" /><b>Materi Pembuka</b><small>Scan kartu materi level</small></div>
                <div class="flow__step"><x-icon name="layers" :size="26" /><b>Jelajahi papan</b><small>Scan kartu yang didapat</small></div>
                <div class="flow__step"><x-icon name="atp" :size="26" /><b>Kumpulkan resource</b><small>ATP, Ca²⁺, Glukosa</small></div>
                <div class="flow__step"><x-icon name="gate" :size="26" /><b>Gerbang Level</b><small>Cek syarat naik level</small></div>
            </div>
            <h3>Giliran pemain</h3>
            <p>Setiap pemain memulai Level 1 dengan memindai <b>kartu Materi Pembuka</b>. Setelah itu giliran berjalan searah jarum jam: lempar dadu, maju sesuai angka, lalu jalankan efek petak tempat pion berhenti.</p>
            <table class="table">
                <thead><tr><th>Petak</th><th>Yang dilakukan</th></tr></thead>
                <tbody>
                    <tr><td><b>Pengetahuan</b></td><td>Pindai kartu Pengetahuan untuk mendapat resource.</td></tr>
                    <tr><td><b>Tantangan</b></td><td>Pindai kartu Tantangan dan jawab soalnya. Jawaban benar memberi resource.</td></tr>
                    <tr><td><b>Kejadian</b></td><td>Pindai kartu Kejadian untuk efek acak: tambah atau kurang resource, maju atau mundur, atau buff.</td></tr>
                    <tr><td><b>Recovery</b></td><td>Masuk Recovery Zone untuk mengerjakan quiz.</td></tr>
                    <tr><td><b>Gerbang</b></td><td>Pindai gerbang untuk mengecek apakah syarat naik level sudah terpenuhi.</td></tr>
                </tbody>
            </table>
        </section>

        <section id="kartu">
            <h2><span>5</span> Jenis Kartu</h2>
            <div class="rule-cards">
                <div class="rule-card rule-card--book">
                    <h3><x-icon name="book" :size="22" /> Materi Pembuka</h3>
                    <p>Dipindai di awal level. Aplikasi menampilkan model AR (misalnya tulang, otot rangka, dan tendon) beserta penjelasan singkat dalam beberapa langkah.</p>
                </div>
                <div class="rule-card rule-card--blue">
                    <h3><x-icon name="info" :size="22" /> Pengetahuan</h3>
                    <p>Menampilkan model AR dengan titik-titik bernomor. Ketuk titik untuk membaca detail, lalu tekan <b>Ambil hadiah</b> untuk mendapat resource (contoh: +2 ATP).</p>
                </div>
                <div class="rule-card rule-card--yellow">
                    <h3><x-icon name="trophy" :size="22" /> Tantangan</h3>
                    <p>Soal pilihan ganda A–D. Jawaban benar memberi resource (contoh: +2 ATP) disertai pembahasan. Jawaban salah dicatat sebagai <i>Coba lagi</i> di Pustaka Materi.</p>
                </div>
                <div class="rule-card rule-card--red">
                    <h3><x-icon name="warning" :size="22" /> Kejadian</h3>
                    <p>Peristiwa dalam tubuh yang langsung berpengaruh pada resource. Contoh: <i>Kelelahan Otot</i>, asam laktat menumpuk dan ATP terkuras (−1 ATP).</p>
                </div>
            </div>
            <p>Setiap kartu yang sudah dipindai tersimpan di <b>Pustaka Materi</b> sehingga bisa dibaca ulang kapan saja.</p>
        </section>

        <section id="resource">
            <h2><span>6</span> Resource</h2>
            <table class="table table--resource">
                <thead><tr><th>Resource</th><th>Arti dalam tubuh</th><th>Cara mendapat</th><th>Bisa berkurang karena</th></tr></thead>
                <tbody>
                    <tr><td><x-icon name="atp" :size="18" /> <b>ATP</b></td><td>Energi untuk siklus jembatan silang aktin–miosin</td><td>Tantangan dijawab benar (+2), Pengetahuan (+1), quiz Recovery Zone (+2/+3/+4, salah tetap +1), Kejadian <i>Cukup Istirahat</i> (+1)</td><td>Kejadian <i>Kelelahan Otot</i> (−1), <i>Olahraga Berlebihan</i> (−2)</td></tr>
                    <tr><td><x-icon name="ca" :size="18" /> <b>Ca²⁺</b></td><td>Pemicu kontraksi, berikatan dengan troponin</td><td>Pengetahuan (+1), sebagian kartu Tantangan (+1), buff <i>Cadangan Ca²⁺</i> dari kartu Kejadian</td><td>–</td></tr>
                    <tr><td><x-icon name="glukosa" :size="18" /> <b>Glukosa</b></td><td>Bahan bakar yang diolah menjadi ATP</td><td>Pengetahuan (+1), Kejadian <i>Sarapan Bergizi</i> (+1)</td><td>Kejadian <i>Lupa Makan Siang</i> (−1)</td></tr>
                </tbody>
            </table>
            <p>Resource setiap pemain dicatat otomatis oleh aplikasi dan terlihat di bagian atas layar level.</p>
        </section>

        <section id="gerbang">
            <h2><span>7</span> Gerbang Level</h2>
            <p>Di akhir level, pindai gerbang dengan aplikasi. Kamu bisa naik level jika <b>semua</b> syarat resource terpenuhi. Resource hanya dicek, <b>tidak dipotong</b>, jadi tetap terbawa ke level berikutnya.</p>
            <table class="table">
                <thead><tr><th>Gerbang</th><th>ATP</th><th>Ca²⁺</th><th>Glukosa</th></tr></thead>
                <tbody>
                    <tr><td>Level 1 → Level 2</td><td>8</td><td>3</td><td>2</td></tr>
                    <tr><td>Level 2 → Level 3</td><td>10</td><td>5</td><td>3</td></tr>
                    <tr><td>Level 3 → Selesai</td><td>12</td><td>5</td><td>5</td></tr>
                </tbody>
            </table>
            <p>Lolos gerbang <b>Level 3 → Selesai</b> berarti pemain sudah menamatkan permainan.</p>
            <div class="callout">
                <b>Contoh:</b> Rani memiliki ATP 6, Ca²⁺ 3, Glukosa 2. Ia masih kurang 2 ATP, sehingga harus masuk
                <b>Recovery Zone</b> sebelum bisa mencoba gerbang lagi.
            </div>
            <p>Pemain yang resource-nya sudah cukup tetap boleh masuk Recovery Zone, tetapi level berikutnya baru terbuka setelah ia keluar.</p>
        </section>

        <section id="recovery">
            <h2><span>8</span> Recovery Zone</h2>
            <p>Tempat memulihkan energi ketika resource belum cukup. Pilih salah satu mode:</p>
            <h3>Mode Sendiri</h3>
            <p>Jawab soal pilihan ganda. Pilih tingkat kesulitan sebelum mulai:</p>
            <table class="table table--compact">
                <thead><tr><th>Tingkat</th><th>Hadiah jika benar</th></tr></thead>
                <tbody>
                    <tr><td>Mudah</td><td>+2 ATP</td></tr>
                    <tr><td>Sedang</td><td>+3 ATP</td></tr>
                    <tr><td>Sulit</td><td>+4 ATP</td></tr>
                </tbody>
            </table>
            <p>Jawaban salah tetap memberi <b>+1 ATP</b>.</p>
            <p>Setelah ATP cukup, kembali ke gerbang dan pindai lagi.</p>
        </section>

        <section id="battle">
            <h2><span>9</span> Battle</h2>
            <p>Mode Recovery Zone untuk melawan pemain lain di room yang sama.</p>
            <div class="callout"><b>Catatan:</b> fitur Battle belum aktif di aplikasi. Aturan di bawah ini akan berlaku setelah fitur dibuka.</div>
            <ol class="numbered">
                <li>Pilih <b>Battle</b>, lalu pindai QR untuk bergabung dengan lawan.</li>
                <li>Masing-masing pemain menentukan <b>taruhan</b> berupa resource yang sejenis (misalnya sama-sama ATP), <b>maksimal 3</b> dan tidak boleh melebihi yang dimiliki. Taruhan dirahasiakan sampai kedua pemain menekan <i>Kunci taruhan</i>.</li>
                <li>Pilih tingkat soal: Mudah, Sedang, atau Sulit.</li>
                <li>Kedua pemain menjawab soal yang sama.</li>
            </ol>
            <table class="table table--compact">
                <thead><tr><th>Hasil</th><th>Yang terjadi</th></tr></thead>
                <tbody>
                    <tr><td><b>Menang</b> (hanya satu yang benar)</td><td>Pemenang mengambil taruhan lawan.</td></tr>
                    <tr><td><b>Seri</b> (keduanya benar atau keduanya salah)</td><td>Ada satu soal penentu. Jika masih seri, taruhan dikembalikan.</td></tr>
                </tbody>
            </table>
            <p>Pemain yang punya buff <i>Perisai Sarkolema</i> tidak bisa ditantang.</p>
        </section>

        <section id="akhir">
            <h2><span>10</span> Akhir Permainan</h2>
            <p>Permainan selesai ketika pemain melewati gerbang terakhir di Level 3. Aplikasi menampilkan:</p>
            <ul class="checklist">
                <li>Skor akhir dan urutan selesai di room</li>
                <li>Jumlah kartu tantangan yang dijawab benar</li>
                <li>Sisa ATP</li>
                <li>Waktu bermain</li>
            </ul>

            <h3>Juara dan poin leaderboard</h3>
            <p>Juara sebuah room adalah pemain yang <b>pertama lolos gerbang Level 3</b>. Urutan selesai (1, 2, 3, ...) langsung dicatat server, jadi tidak perlu menunggu pemain lain selesai. Hasil setiap permainan menambah poin di leaderboard:</p>
            <table class="table table--compact">
                <thead><tr><th>Pencapaian</th><th>Poin</th></tr></thead>
                <tbody>
                    <tr><td>Juara 1 di sebuah room</td><td>10</td></tr>
                    <tr><td>Juara 2</td><td>6</td></tr>
                    <tr><td>Juara 3</td><td>4</td></tr>
                    <tr><td>Selesai di urutan 4 dan seterusnya</td><td>2</td></tr>
                    <tr><td>Menang battle</td><td>1 per kemenangan</td></tr>
                </tbody>
            </table>
            <ul class="checklist">
                <li>Hanya room yang sudah dimulai dan berisi <b>minimal 2 pemain</b> yang dihitung.</li>
                <li>Jika poin sama, yang lebih banyak juara 1 berada di atas, lalu yang lebih banyak jawaban benar.</li>
            </ul>
            <p>Nilai poin bisa diubah oleh server. Nilai yang sedang berlaku, peringkat semua pemain, dan hasil per room bisa dilihat di halaman <a href="{{ route('leaderboard') }}">Leaderboard</a>.</p>
        </section>

        <section id="aplikasi">
            <h2><span>11</span> Menggunakan Aplikasi</h2>
            <div class="grid grid--2 guide-app">
                <div>
                    <h3>Menu utama</h3>
                    <ul class="checklist">
                        <li><b>Masuk Room</b>: buat room (jadi host) atau gabung pakai kode room</li>
                        <li><b>Lanjutkan</b>: kembali ke room yang masih berjalan</li>
                        <li><b>Cara Bermain</b>: tutorial singkat</li>
                        <li><b>Pustaka Materi</b>: koleksi kartu yang sudah dibuka</li>
                        <li><b>Pengaturan</b>: ubah nama tampilan, alamat server, dan izin kamera</li>
                    </ul>
                </div>
                <div>
                    <h3>Tips scan AR</h3>
                    <ul class="checklist">
                        <li>Izinkan akses kamera saat diminta</li>
                        <li>Pastikan ruangan cukup terang</li>
                        <li>Letakkan kartu rata di meja, arahkan kamera tegak lurus</li>
                        <li>Jaga jarak sekitar 20–30 cm dari kartu</li>
                    </ul>
                </div>
            </div>
            <p>Room tanpa aktivitas selama 14 hari berakhir otomatis. Lupa password? Minta guru atau admin untuk mereset.</p>
        </section>

        <section id="glosarium">
            <h2><span>12</span> Glosarium</h2>
            <dl class="glossary">
                <dt>Otot rangka</dt><dd>Otot yang melekat pada tulang melalui tendon dan dapat digerakkan secara sadar.</dd>
                <dt>Tendon</dt><dd>Jaringan ikat kuat yang menghubungkan otot dengan tulang.</dd>
                <dt>Sarkomer</dt><dd>Unit kontraksi terkecil pada serabut otot, dibatasi oleh dua garis Z.</dd>
                <dt>Aktin</dt><dd>Filamen tipis yang bergeser di antara filamen miosin saat kontraksi.</dd>
                <dt>Miosin</dt><dd>Filamen tebal dengan kepala yang menarik aktin menggunakan energi ATP.</dd>
                <dt>Troponin</dt><dd>Protein pada aktin yang mengikat Ca²⁺ dan memicu pergeseran tropomiosin.</dd>
                <dt>Tropomiosin</dt><dd>Protein yang menutupi sisi ikat aktin saat otot beristirahat.</dd>
                <dt>ATP</dt><dd>Adenosin trifosfat, molekul pembawa energi untuk kontraksi otot.</dd>
                <dt>Asam laktat</dt><dd>Hasil respirasi anaerob yang menumpuk saat otot bekerja berat dengan oksigen terbatas.</dd>
            </dl>
        </section>

    </article>
</div>
@endsection
