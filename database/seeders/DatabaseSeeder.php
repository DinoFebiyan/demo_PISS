<?php

namespace Database\Seeders;

use App\Models\Berita;
use App\Models\Event;
use App\Models\Galeri;
use App\Models\Katalog;
use App\Models\PengaturanSistem;
use App\Models\Personel;
use App\Models\ProfilSanggar;
use App\Models\ReferensiTari;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    private function copyDemoImage(string $srcPublicRelative, string $destStorageRelative): string
    {
        $src = public_path($srcPublicRelative);

        if (File::exists($src)) {
            Storage::disk('public')->put($destStorageRelative, file_get_contents($src));
            return $destStorageRelative;
        }

        return $srcPublicRelative;
    }

    /**
     * Helper untuk mengambil .env dan melempar error jika kosong.
     */
    private function getEnvOrThrow(string $key): string
    {
        $value = env($key);
        if (empty($value)) {
            throw new Exception("Seeder Gagal: Variabel {$key} tidak ditemukan atau kosong di file .env!");
        }
        return $value;
    }

    public function run(): void
    {
        // ====================================================================
        // 1. CEK ENVIRONMENT
        // ====================================================================
        // Mengambil nilai APP_ENV dari .env (bisa 'local', 'staging', 'production')
        $environment = app()->environment();
        $this->command->info("Menjalankan Seeder di Environment: " . strtoupper($environment));

        // ====================================================================
        // 2. SEEDER DATA INTI (Dijalankan di semua environment)
        // ====================================================================

        // Ambil data dari .env secara ketat (tanpa default/fallback hardcode)
        $superAdmin = User::updateOrCreate([
            'email' => $this->getEnvOrThrow('SUPERADMIN_EMAIL'),
        ], [
            'name' => $this->getEnvOrThrow('SUPERADMIN_NAME'),
            'password' => Hash::make($this->getEnvOrThrow('SUPERADMIN_PASSWORD')),
            'peran' => 'superadmin',
            'no_handphone' => '081234567890',
            'status' => 'aktif',
        ]);

        $admin = User::updateOrCreate([
            'email' => $this->getEnvOrThrow('ADMIN_EMAIL'),
        ], [
            'name' => $this->getEnvOrThrow('ADMIN_NAME'),
            'password' => Hash::make($this->getEnvOrThrow('ADMIN_PASSWORD')),
            'peran' => 'admin',
            'no_handphone' => '081298765432',
            'status' => 'aktif',
        ]);

        User::updateOrCreate([
            'email' => $this->getEnvOrThrow('OTP_EMAIL'),
        ], [
            'name' => $this->getEnvOrThrow('OTP_NAME'),
            'password' => Hash::make($this->getEnvOrThrow('OTP_PASSWORD')),
            'peran' => 'superadmin',
            'no_handphone' => '081234567890',
            'status' => 'aktif',
        ]);

        if (PengaturanSistem::count() === 0) {
            PengaturanSistem::create([
                'link_maps' => 'https://maps.app.goo.gl/gYaB32Nd5wr9o83h8',
                'link_wa' => '6282232505355',
                'link_email' => 'mustikasadida@gmail.com',
                'link_instagram' => 'https://www.instagram.com/jiwaetnikblambangan',
                'link_tiktok' => 'https://www.tiktok.com/@jiwaetnikblambangan',
            ]);
        }

        // ====================================================================
        // SEEDER PROFIL SANGGAR (Idempoten, berlaku di semua environment)
        // ====================================================================
        $pathLogo = $this->copyDemoImage('img/images-landing-page/galeri/logo-jeb.jpg', 'galeri/logo-jeb.jpg');
        $pathPembina = $this->copyDemoImage('img/images-landing-page/galeri/foto_pembina.jpeg', 'galeri/foto_pembina.jpeg');

        $galeriLogo = Galeri::updateOrCreate(
            ['kategori' => 'logo'],
            [
                'sumber_id' => 0,
                'path' => $pathLogo,
                'nama_file' => 'logo-jeb.jpg',
                'is_watermark' => false,
            ]
        );

        $galeriPembina = Galeri::updateOrCreate(
            ['kategori' => 'pembina'],
            [
                'sumber_id' => 0,
                'path' => $pathPembina,
                'nama_file' => 'foto_pembina.jpeg',
                'is_watermark' => false,
            ]
        );

        // Profil sanggar bersifat singleton: atribut kosong akan mengambil baris
        // pertama bila sudah ada, atau membuat baris baru dengan id otomatis.
        $profil = ProfilSanggar::updateOrCreate(
            [],
            [
                'deskripsi' => 'Sanggar Seni Jiwa Etnik Blambangan (JEB) merupakan sanggar seni tradisional yang berkedudukan di Dusun Pasinan Barat, Desa Singojuruh, Kecamatan Singojuruh, Kabupaten Banyuwangi, Jawa Timur. JEB berfokus pada pelestarian dan pengembangan seni tari tradisional serta budaya khas Blambangan, mulai dari Tari Gandrung, tari ritual Osing, hingga tari kreasi baru. Sanggar membina generasi muda melalui latihan rutin, pentas seni, dan kegiatan budaya.'
                    ."\n\nAlamat: Dusun Pasinan Barat, Singojuruh, Banyuwangi, Jawa Timur."
                    ."\nWhatsApp: 0822-3250-5355"
                    ."\nEmail: mustikasadida@gmail.com"
                    ."\nMedia Sosial: Instagram @jiwaetnikblambangan | TikTok @jiwaetnikblambangan",
                'visi' => 'Menjadi sanggar seni terdepan dalam melestarikan warisan budaya tari Blambangan serta membangun generasi muda yang berkarakter, kreatif, dan bangga terhadap seni tradisional Banyuwangi di tingkat nasional maupun internasional.',
                'misi' => '<ul>'
                    .'<li>Menghidupkan dan melestarikan seni tari tradisional khas Banyuwangi, khususnya budaya Blambangan.</li>'
                    .'<li>Membina anggota secara disiplin, terarah, dan berkelanjutan dalam olah gerak, musik, dan tata rias.</li>'
                    .'<li>Menyajikan pertunjukan seni yang berkualitas melalui pentas, festival, dan kegiatan budaya.</li>'
                    .'<li>Menumbuhkan rasa cinta dan bangga generasi muda terhadap warisan seni leluhur.</li>'
                    .'<li>Membangun kerja sama dengan institusi pendidikan, komunitas seni, dan masyarakat.</li>'
                    .'</ul>',
                'sejarah' => 'Sanggar Seni Jiwa Etnik Blambangan (JEB) didirikan atas kepedulian terhadap kelestarian seni tradisional Banyuwangi. Berangkat dari kegiatan latihan sederhana bersama para penari muda di Dusun Pasinan Barat, Singojuruh, JEB tumbuh menjadi wadah pembinaan seni yang aktif mengikuti pentas, festival, dan acara budaya. Seiring waktu, JEB mengembangkan ragam tarian tradisional dan kreasi yang berpijak pada akar budaya Blambangan.'
                    ."\n\nAlamat Sekretariat: Dusun Pasinan Barat, Desa Singojuruh, Kecamatan Singojuruh, Kabupaten Banyuwangi, Jawa Timur."
                    ."\nKontak/WhatsApp: 0822-3250-5355"
                    ."\nEmail: mustikasadida@gmail.com"
                    ."\nInstagram: @jiwaetnikblambangan"
                    ."\nTikTok: @jiwaetnikblambangan",
                'sambutan_pembina' => 'Selamat datang di Sanggar Seni Jiwa Etnik Blambangan. Tari tradisional adalah jiwa dari identitas budaya kita. Mari bersama-sama melestarikan dan merayakan kekayaan seni Nusantara, khususnya budaya Blambangan, agar tetap hidup dan dikenal lintas generasi.',
                'logo_id' => $galeriLogo->id,
                'foto_pembina_id' => $galeriPembina->id,
            ]
        );

        $galeriLogo->update(['sumber_id' => $profil->id]);
        $galeriPembina->update(['sumber_id' => $profil->id]);

        // ====================================================================
        // 3. SEEDER DATA DUMMY (Local & Production/Demo via Render)
        // ====================================================================

        if (app()->environment(['local', 'production'])) {
            $this->command->info("Environment Local/Production terdeteksi: Melakukan seeding data dummy (Katalog, Berita, Event, Galeri)...");

            // SEEDER KATALOG DUMMY
            for ($i = 1; $i <= 10; $i++) {
                $katalog = Katalog::updateOrCreate(
                    ['nama_katalog' => 'Kostum Tari '.$i],
                    [
                        'kategori' => 'Kostum',
                        'stok' => 5,
                        'deskripsi' => 'Deskripsi kostum tari ke-'.$i.'.',
                        'status' => 'tersedia',
                        'user_id' => $superAdmin->id,
                    ]
                );

                $pathKatalog = $this->copyDemoImage("img/images-landing-page/katalog/katalog_{$i}.jpeg", "katalog/katalog_{$i}.jpeg");
                Galeri::updateOrCreate(
                    ['sumber_id' => $katalog->id, 'kategori' => 'katalog'],
                    ['path' => $pathKatalog, 'nama_file' => uniqid()."_katalog_{$i}.jpeg", 'is_watermark' => false]
                );
            }

            // SEEDER BERITA DUMMY
            for ($i = 1; $i <= 10; $i++) {
                $berita = Berita::updateOrCreate(
                    ['judul' => 'Update Berita Seni #'.$i],
                    [
                        'isi_berita' => 'Konten berita ke-'.$i.' tentang kegiatan sanggar.',
                        'jenis_berita' => 'Event',
                        'status' => 'tayang',
                        'user_id' => $admin->id,
                    ]
                );

                $pathBerita = $this->copyDemoImage("img/images-landing-page/berita/berita_{$i}.jpeg", "berita/berita_{$i}.jpeg");
                Galeri::updateOrCreate(
                    ['sumber_id' => $berita->id, 'kategori' => 'berita'],
                    ['path' => $pathBerita, 'nama_file' => uniqid()."_berita_{$i}.jpeg", 'is_watermark' => false]
                );
            }

            // SEEDER EVENT DUMMY
            for ($i = 1; $i <= 10; $i++) {
                $event = Event::updateOrCreate(
                    ['nama' => 'Pentas Seni #'.$i],
                    [
                        'tanggal' => Carbon::now()->startOfMonth()->addDays($i + 10),
                        'jam' => '19:00:00',
                        'lokasi' => 'Pendopo Sabha Swagata Blambangan',
                        'deskripsi' => 'Penampilan dalam rangka Hari Jadi Kabupaten Banyuwangi...',
                        'kategori' => 'Latihan',
                        'status' => 'belum selesai',
                        'user_id' => $admin->id,
                    ]
                );

                $pathEvent = $this->copyDemoImage("img/images-landing-page/event/event_{$i}.jpeg", "event/event_{$i}.jpeg");
                Galeri::updateOrCreate(
                    ['sumber_id' => $event->id, 'kategori' => 'event'],
                    ['path' => $pathEvent, 'nama_file' => uniqid()."_event_{$i}.jpeg", 'is_watermark' => false]
                );
            }

            // SEEDER REFERENSI AI (TARI, EVENT, BUSANA/PROPERTI)
            $referensiTari = [
                [
                    'nama_tari' => 'Tari Jejer Gandrung',
                    'kategori' => 'tari',
                    'nama_busana' => 'Busana khas Tari Jejer Gandrung dengan omprog keemasan, kemben beludru hitam, kain batik Gajah Oling, selendang (sampur), dan properti kipas.',
                    'gerakan_khas' => 'Gerakan kipas dan selendang yang lembut, langkah jinjit (jengket), serta olah tubuh anggun mengikuti tempo gending Gandrung.',
                    'filosofi' => 'Menyimbolkan rasa syukur, keramahan, dan kegigihan masyarakat Banyuwangi; Gandrung menjadi bagian tradisi penyambutan tamu dan petik laut.',
                    'gambar_referensi' => null,
                ],
                [
                    'nama_tari' => 'Tari Seblang Olehsari',
                    'kategori' => 'tari',
                    'nama_busana' => 'Mahkota bunga segar warna-warni beruntaian janur hijau penutup wajah, dilengkapi busana adat dan selendang khas penari Seblang.',
                    'gerakan_khas' => 'Gerakan yang mengikuti irama gending Seblang dengan pola langkah khas ritual adat.',
                    'filosofi' => 'Ritual sakral masyarakat Osing di Desa Olehsari sebagai bentuk syukur dan permohonan keselamatan serta kesuburan.',
                    'gambar_referensi' => null,
                ],
                [
                    'nama_tari' => 'Tari Sorote Lintang',
                    'kategori' => 'tari',
                    'nama_busana' => 'Busana tari kreasi Banyuwangi bernuansa gemerlap cahaya bintang dengan aksen payet dan riasan panggung.',
                    'gerakan_khas' => 'Gerakan lincah dan dinamis dengan permainan properti serta formasi kelompok yang rapi.',
                    'filosofi' => 'Menggambarkan cahaya bintang sebagai harapan, semangat muda, dan keindahan seni tari kreasi Banyuwangi.',
                    'gambar_referensi' => null,
                ],
                [
                    'nama_tari' => 'Festival Joget Gandrung',
                    'kategori' => 'event',
                    'nama_busana' => 'Busana lengkap Tari Gandrung Banyuwangi (omprog keemasan, kemben beludru hitam, sampur merah/kuning, kain batik Gajah Oling).',
                    'gerakan_khas' => 'Kompetisi tari kategori Individu dan Kelompok untuk jenjang TK (Seblang Lukinto), SD A & B (Jejer Jaran Dawuk / Seblang Lukinto), serta SMP & SMA/Umum (Gurit Mangir / Kembang Dermo).',
                    'filosofi' => 'Ajang pelestarian dan regenerasi seni tari tradisional Banyuwangi yang diselenggarakan Sanggar Seni Jiwa Etnik Blambangan untuk menumbuhkan kecintaan generasi muda terhadap budaya Gandrung.',
                    'gambar_referensi' => null,
                ],
                [
                    'nama_tari' => 'Mahkota Omprog Gandrung',
                    'kategori' => 'busana',
                    'nama_busana' => 'Mahkota khas penari Gandrung Banyuwangi terbuat dari kulit kerbau/sapi bertatahkan ornamen ukiran rumit berlapis warna emas, merah, dan hijau dengan hiasan bunga serta untaian manik-manik.',
                    'gerakan_khas' => 'Digunakan sebagai mahkota utama pada pementasan Tari Jejer Gandrung, Gandrung Terop, maupun tari kreasi Blambangan.',
                    'filosofi' => 'Melambangkan keagungan, kehormatan, serta karakter kuat perempuan Blambangan dalam tradisi seni pertunjukan Banyuwangi.',
                    'gambar_referensi' => null,
                ],
                [
                    'nama_tari' => 'Set Busana Gandrung Banyuwangi',
                    'kategori' => 'busana',
                    'nama_busana' => 'Satu set kostum tari adat Banyuwangi terdiri dari kemben beludru hitam berhias ornamen bordir emas, ilat-ilat, kain batik motif Gajah Oling, selendang (sampur) merah menyala, serta kelat bahu.',
                    'gerakan_khas' => 'Dirancang nyaman untuk gerak tari dinamis, kibasan sampur, dan olah tubuh panggung.',
                    'filosofi' => 'Memadukan keberanian (merah), keteguhan (hitam), dan kemuliaan budaya (emas) khas masyarakat Osing Banyuwangi.',
                    'gambar_referensi' => null,
                ],
            ];

            foreach ($referensiTari as $data) {
                ReferensiTari::updateOrCreate(['nama_tari' => $data['nama_tari']], $data);
            }

            // SEEDER PERSONEL (PENGURUS & PELATIH/SENIMAN)
            $personelData = [
                [
                    'nia' => 'JEB-P001',
                    'nama' => 'Mustika Sadida',
                    'jabatan' => 'Pembina & Pimpinan Sanggar',
                    'no_handphone' => '082232505355',
                    'instagram' => '@jiwaetnikblambangan',
                    'peran' => 'pengurus',
                    'status' => 'aktif',
                    'deskripsi' => 'Membina, mengarahkan, dan menjaga arah kesenian Sanggar Seni Jiwa Etnik Blambangan.',
                    'prestasi' => 'Pendiri dan pembina Sanggar Tari JEB.',
                    'masa_bakti' => '2010 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pengurus.jpg',
                    'foto_tujuan' => 'personel/jeb-p001.jpg',
                ],
                [
                    'nia' => 'JEB-P002',
                    'nama' => 'Bagus Setiawan',
                    'jabatan' => 'Penata Busana & Rias',
                    'no_handphone' => '081234567802',
                    'instagram' => '@bagus.setiawan',
                    'peran' => 'pengurus',
                    'status' => 'aktif',
                    'deskripsi' => 'Bertanggung jawab atas tata busana, aksesori, dan rias penari pada setiap pentas.',
                    'prestasi' => 'Penata busana pada berbagai festival tari daerah Banyuwangi.',
                    'masa_bakti' => '2015 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pengurus.jpg',
                    'foto_tujuan' => 'personel/jeb-p002.jpg',
                ],
                [
                    'nia' => 'JEB-P003',
                    'nama' => 'Nadia Puspita',
                    'jabatan' => 'Koordinator Kreatif & Publikasi',
                    'no_handphone' => '081234567803',
                    'instagram' => '@nadia.puspita',
                    'peran' => 'pengurus',
                    'status' => 'aktif',
                    'deskripsi' => 'Mengembangkan konsep pertunjukan serta mengelola publikasi dan dokumentasi kegiatan sanggar.',
                    'prestasi' => 'Mengelola dokumentasi dan promosi pentas budaya JEB.',
                    'masa_bakti' => '2018 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pengurus.jpg',
                    'foto_tujuan' => 'personel/jeb-p003.jpg',
                ],
                [
                    'nia' => 'JEB-L001',
                    'nama' => 'Raka Dwi Pramudya',
                    'jabatan' => 'Koordinator Pelatih Tari',
                    'no_handphone' => '081234567804',
                    'instagram' => '@raka.dwi',
                    'peran' => 'pelatih',
                    'status' => 'aktif',
                    'deskripsi' => 'Mengoordinasikan jadwal latihan dan membina teknik olah gerak penari tradisional maupun kreasi.',
                    'prestasi' => 'Pelatih pada pentas Gandrung dan festival seni budaya.',
                    'masa_bakti' => '2013 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-l001.jpg',
                ],
                [
                    'nia' => 'JEB-L002',
                    'nama' => 'Ayu Lestari',
                    'jabatan' => 'Penata Musik & Pengrawit Gamelan',
                    'no_handphone' => '081234567805',
                    'instagram' => '@ayu.lestari',
                    'peran' => 'pelatih',
                    'status' => 'aktif',
                    'deskripsi' => 'Mengiringi tarian dengan gamelan dan menjaga keselarasan gending dengan gerak penari.',
                    'prestasi' => 'Pengrawit pada pertunjukan seni tradisi Banyuwangi.',
                    'masa_bakti' => '2016 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-l002.jpg',
                ],
                [
                    'nia' => 'JEB-L003',
                    'nama' => 'Fajar Ramadhan',
                    'jabatan' => 'Pelatih Tari Kreasi',
                    'no_handphone' => '081234567806',
                    'instagram' => '@fajar.ramadhan',
                    'peran' => 'pelatih',
                    'status' => 'aktif',
                    'deskripsi' => 'Melatih tari kreasi baru yang berpijak pada akar budaya Blambangan untuk penari muda.',
                    'prestasi' => 'Koreografer tari kreasi pada acara budaya daerah.',
                    'masa_bakti' => '2019 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-l003.jpg',
                ],
                [
                    'nia' => 'JEB-A001',
                    'nama' => 'Dewi Anggraini',
                    'jabatan' => 'Anggota',
                    'no_handphone' => '081234567807',
                    'instagram' => '@dewi.anggraini',
                    'peran' => 'anggota',
                    'status' => 'aktif',
                    'deskripsi' => 'Anggota penari tradisional yang mendalami Tari Gandrung.',
                    'prestasi' => 'Penari pada pentas budaya dan festival daerah.',
                    'masa_bakti' => '2020 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-a001.jpg',
                ],
                [
                    'nia' => 'JEB-A002',
                    'nama' => 'Putri Maharani',
                    'jabatan' => 'Anggota',
                    'no_handphone' => '081234567808',
                    'instagram' => '@putri.maharani',
                    'peran' => 'anggota',
                    'status' => 'aktif',
                    'deskripsi' => 'Anggota penari yang mendalami tari ritual Osing dan tari tradisional Banyuwangi.',
                    'prestasi' => 'Penari pada acara adat dan kegiatan budaya desa.',
                    'masa_bakti' => '2021 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-a002.jpg',
                ],
                [
                    'nia' => 'JEB-A003',
                    'nama' => 'Rizky Pratama',
                    'jabatan' => 'Anggota',
                    'no_handphone' => '081234567809',
                    'instagram' => '@rizky.pratama',
                    'peran' => 'anggota',
                    'status' => 'aktif',
                    'deskripsi' => 'Anggota pengrawit muda yang membantu iringan gamelan pada latihan dan pentas.',
                    'prestasi' => 'Pengrawit pendamping pada pertunjukan tari sanggar.',
                    'masa_bakti' => '2021 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-a003.jpg',
                ],
                [
                    'nia' => 'JEB-A004',
                    'nama' => 'Salsabila Zahra',
                    'jabatan' => 'Anggota',
                    'no_handphone' => '081234567810',
                    'instagram' => '@salsabila.zahra',
                    'peran' => 'anggota',
                    'status' => 'aktif',
                    'deskripsi' => 'Anggota penari kreasi yang aktif pada formasi kelompok dan pentas sekolah.',
                    'prestasi' => 'Penari pada lomba tari kreasi tingkat kabupaten.',
                    'masa_bakti' => '2022 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-a004.jpg',
                ],
                [
                    'nia' => 'JEB-A005',
                    'nama' => 'Dimas Arya',
                    'jabatan' => 'Anggota',
                    'no_handphone' => '081234567811',
                    'instagram' => '@dimas.arya',
                    'peran' => 'anggota',
                    'status' => 'aktif',
                    'deskripsi' => 'Anggota yang membantu bagian properti dan persiapan panggung.',
                    'prestasi' => 'Tim panggung pada pentas seni budaya JEB.',
                    'masa_bakti' => '2022 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-a005.jpg',
                ],
                [
                    'nia' => 'JEB-A006',
                    'nama' => 'Intan Permata',
                    'jabatan' => 'Anggota',
                    'no_handphone' => '081234567812',
                    'instagram' => '@intan.permata',
                    'peran' => 'anggota',
                    'status' => 'aktif',
                    'deskripsi' => 'Anggota penari sekaligus membantu tata rias dan busana penampilan.',
                    'prestasi' => 'Penari dan penata rias pada kegiatan budaya sanggar.',
                    'masa_bakti' => '2023 - sekarang',
                    'foto_sumber' => 'img/images-landing-page/personel/dummy-pelatih.jpg',
                    'foto_tujuan' => 'personel/jeb-a006.jpg',
                ],
            ];

            foreach ($personelData as $data) {
                $personel = Personel::updateOrCreate(
                    ['nia' => $data['nia']],
                    collect($data)->except(['foto_sumber', 'foto_tujuan'])->all()
                );

                $pathFoto = $this->copyDemoImage($data['foto_sumber'], $data['foto_tujuan']);

                if (Storage::disk('public')->exists($pathFoto)) {
                    Galeri::updateOrCreate(
                        ['sumber_id' => $personel->id, 'kategori' => 'profil'],
                        [
                            'path' => $pathFoto,
                            'nama_file' => basename($data['foto_tujuan']),
                            'is_watermark' => false,
                        ]
                    );
                }
            }
        } else {
            // Jika di Staging atau environment lain, skip data dummy
            $this->command->warn("Environment bukan Local/Production: Melewati seeding data dummy untuk menjaga database tetap bersih.");
        }
    }
}