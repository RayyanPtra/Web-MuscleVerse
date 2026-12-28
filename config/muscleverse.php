<?php

/*
|--------------------------------------------------------------------------
| Model 3D per level
|--------------------------------------------------------------------------
| Setiap model berisi:
|  - file   : path FBX relatif terhadap folder public/
|  - camera : (opsional) arah kamera awal [x, y, z], misalnya [1, 0.2, 0.3]
|             untuk melihat dari samping kanan. Default [0.45, 0.3, 1].
|  - pose   : (opsional) detik animasi yang dipakai sebagai pose awal, mis. 0 untuk model bertulang yang pose bawaannya terlipat.
|  - zoom   : (opsional) perbesaran awal, mis. 1.5 bila model tampak terlalu kecil.
|  - textures : (opsional) ganti nama file tekstur, mis. ['Image_0_003' => 'Image_0_003.jpg'].
|             File tekstur diletakkan di folder yang sama dengan file FBX.
|  - animation : (opsional) 'type' = jenis animasi di public/js/viewer3d.js,
|             'steps' = teks keterangan tiap langkah animasi (urutan penting).
|  - parts  : daftar bagian yang bisa diketuk. 'meshes' = nama objek di file
|             FBX (lihat Outliner di Blender). Satu bagian boleh berisi
|             beberapa mesh, misalnya Aktin kiri dan kanan.
| Level tanpa model ('models' => []) ditampilkan sebagai "menyusul".
| Model Level 3 ditambahkan di bagian bawah file (memakai ulang model Level 1).
*/

$config = [

    // Link unduhan APK Android (Google Drive / GitHub Releases). Kosong = tombol "Segera Hadir".
    'apk' => [
        'url' => env('MUSCLEVERSE_APK_URL'),
        'versi' => env('MUSCLEVERSE_APK_VERSI', 'v0.3'),
    ],

    'materials' => [
        'M_Pita_Gelap_A'  => 'Pita A (gelap): daerah filamen miosin. Panjangnya tetap saat kontraksi.',
        'M_Pita_Terang_I' => 'Pita I (terang): daerah yang hanya berisi aktin. Memendek saat kontraksi.',
        'M_Zona_H'        => 'Zona H: bagian tengah pita A yang hanya berisi miosin. Menyempit saat kontraksi.',
        'M_Garis_Z'       => 'Garis Z: batas antara dua sarkomer.',
        'M_Garis_M'       => 'Garis M: garis tengah sarkomer.',

        // Level 2: serabut otot & sarkomer
        'Pita_A_Gelap'  => 'Pita A (gelap): daerah filamen miosin. Panjangnya tetap saat kontraksi.',
        'Pita_I_Terang' => 'Pita I (terang): daerah yang hanya berisi aktin. Memendek saat kontraksi.',
        'Zona_H'        => 'Zona H: bagian tengah pita A yang hanya berisi miosin. Menyempit saat kontraksi.',
        'Garis_Z'       => 'Garis Z: batas antara dua sarkomer, tempat berlabuhnya filamen aktin.',
        'Garis_M'       => 'Garis M: garis tengah sarkomer, tempat berlabuhnya filamen miosin.',

        // Level 2: anatomi kaki (satu mesh, dibedakan per material)
        'Leg_Musculature_Material01_web' => 'Otot rangka kaki. Setiap otot melekat pada tulang lewat tendon dan menggerakkan sendi saat berkontraksi.',
        'Leg_Musculature_Material02_web' => 'Otot rangka kaki. Setiap otot melekat pada tulang lewat tendon dan menggerakkan sendi saat berkontraksi.',
        'Leg_Musculature_Material03_web' => 'Otot rangka kaki. Setiap otot melekat pada tulang lewat tendon dan menggerakkan sendi saat berkontraksi.',
        'Leg_Musculature_Material04_web' => 'Otot rangka kaki. Setiap otot melekat pada tulang lewat tendon dan menggerakkan sendi saat berkontraksi.',
        'Knee_Anatomy_Material01_web'    => 'Tulang dan sendi lutut: tulang paha (femur), tulang kering (tibia), serta ligamen yang menstabilkan lutut.',
        'Knee_Anatomy_Material02_web'    => 'Tulang dan sendi lutut: tulang paha (femur), tulang kering (tibia), serta ligamen yang menstabilkan lutut.',
        'Knee_Anatomy_Material03_web'    => 'Tulang dan sendi lutut: tulang paha (femur), tulang kering (tibia), serta ligamen yang menstabilkan lutut.',
    ],

    'levels' => [

        1 => [
            'title' => 'Struktur Otot',
            'models' => [

                [
                    'id' => 'biseps',
                    'file' => 'assets/level1/biceps.fbx',
                    'camera' => [1, 0.2, 0.3],
                    'animation' => [
                        'type' => 'fleksi-siku',
                        'steps' => [
                            'Kontraksi: biseps memendek dan menggembung, tendon distal menarik radius sehingga siku menekuk (fleksi).',
                            'Relaksasi: biseps memanjang kembali dan lengan bawah turun (ekstensi), dibantu otot trisep di belakang lengan.',
                        ],
                    ],
                    'title' => 'Otot Biseps & Tendon',
                    'desc' => 'Otot rangka melekat pada tulang melalui tendon. Saat biseps berkontraksi, tendon distal menarik tulang radius sehingga siku menekuk.',
                    'parts' => [
                        ['label' => 'Biseps kepala panjang', 'meshes' => ['Biseps_Kepala_Panjang'], 'desc' => 'Salah satu dari dua kepala biseps. Berpangkal di atas sendi bahu pada skapula.'],
                        ['label' => 'Biseps kepala pendek', 'meshes' => ['Biseps_Kepala_Pendek'], 'desc' => 'Kepala biseps yang berpangkal pada prosesus korakoid skapula.'],
                        ['label' => 'Tendon proksimal', 'meshes' => ['Tendon_Kepala_Panjang', 'Tendon_Kepala_Pendek'], 'desc' => 'Tendon yang menghubungkan kedua kepala biseps ke tulang belikat (skapula).'],
                        ['label' => 'Tendon distal', 'meshes' => ['Tendon_Distal'], 'desc' => 'Menghubungkan biseps ke tulang radius. Tarikan pada tendon ini membuat siku menekuk.'],
                        ['label' => 'Skapula', 'meshes' => ['Skapula'], 'desc' => 'Tulang belikat, tempat melekatnya pangkal otot biseps.'],
                        ['label' => 'Humerus', 'meshes' => ['Humerus'], 'desc' => 'Tulang lengan atas.'],
                        ['label' => 'Radius', 'meshes' => ['Radius'], 'desc' => 'Tulang lengan bawah di sisi ibu jari, tempat melekatnya tendon distal biseps.'],
                        ['label' => 'Ulna', 'meshes' => ['Ulna'], 'desc' => 'Tulang lengan bawah di sisi kelingking.'],
                    ],
                ],

                [
                    'id' => 'hierarki',
                    'file' => 'assets/level1/Otot bertingkat.fbx',
                    'title' => 'Tingkatan Struktur Otot',
                    'desc' => 'Dari otot utuh hingga molekul: otot → fasikulus → serabut otot → miofibril → miofilamen aktin dan miosin.',
                    'animation' => [
                        'type' => 'tur-tingkatan',
                        'steps' => [
                            '1 · Otot: dibungkus epimisium dan tersambung ke tulang melalui tendon.',
                            '2 · Fasikulus: berkas serabut otot yang dibungkus perimisium.',
                            '3 · Serabut otot: satu sel otot panjang berinti banyak, dibungkus sarkolema.',
                            '4 · Miofibril: untaian di dalam serabut dengan pola pita gelap–terang (sarkomer).',
                            '5 · Miofilamen: aktin dan miosin, protein yang saling menarik saat kontraksi.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Otot (epimisium)', 'meshes' => ['Otot_Biseps'], 'desc' => 'Otot utuh yang dibungkus jaringan ikat bernama epimisium.'],
                        ['label' => 'Tendon', 'meshes' => ['Tendon'], 'desc' => 'Jaringan ikat kuat yang menghubungkan otot dengan tulang.'],
                        ['label' => 'Fasikulus', 'meshes' => ['Fasikulus_dalam_Otot'], 'desc' => 'Berkas-berkas serabut otot di dalam otot.'],
                        ['label' => 'Perimisium', 'meshes' => ['Fasikulus_Perimisium'], 'desc' => 'Jaringan ikat yang membungkus setiap fasikulus.'],
                        ['label' => 'Serabut otot', 'meshes' => ['Serabut_dalam_Fasikulus', 'Serabut_Otot_Sarkolema'], 'desc' => 'Satu sel otot yang panjang. Membran selnya disebut sarkolema.'],
                        ['label' => 'Inti sel', 'meshes' => ['Inti_Sel'], 'desc' => 'Serabut otot rangka memiliki banyak inti (multinukleat) yang terletak di tepi sel.'],
                        ['label' => 'Miofibril', 'meshes' => ['Miofibril_dalam_Serabut', 'Miofibril'], 'desc' => 'Untaian panjang di dalam serabut otot. Pola pita gelap dan terangnya membentuk sarkomer.'],
                        ['label' => 'Miofilamen', 'meshes' => ['Miofilamen_Ujung'], 'desc' => 'Filamen protein penyusun miofibril: aktin (tipis) dan miosin (tebal).'],
                        ['label' => 'Aktin', 'meshes' => ['Aktin'], 'desc' => 'Filamen tipis yang ditarik oleh kepala miosin saat kontraksi.'],
                        ['label' => 'Miosin', 'meshes' => ['Miosin_Batang', 'Miosin_Kepala'], 'desc' => 'Filamen tebal. Kepalanya membentuk jembatan silang dengan aktin menggunakan energi ATP.'],
                        ['label' => 'Tropomiosin', 'meshes' => ['Tropomiosin'], 'desc' => 'Protein yang menutupi sisi ikat miosin pada aktin saat otot beristirahat.'],
                    ],
                ],

                [
                    'id' => 'sarkomer',
                    'file' => 'assets/level1/Sarkomer.fbx',
                    'title' => 'Sarkomer',
                    'desc' => 'Unit kontraksi terkecil otot. Saat kontraksi, aktin bergeser ke arah garis M sehingga sarkomer memendek.',
                    'animation' => [
                        'type' => 'kontraksi-sarkomer',
                        'steps' => [
                            'Ca²⁺ berikatan dengan troponin, tropomiosin bergeser, dan sisi ikat pada aktin terbuka.',
                            'Kepala miosin menarik aktin ke arah garis M memakai energi ATP. Garis Z saling mendekat.',
                            'Kontraksi penuh: sarkomer memendek, zona H dan pita I menyempit, panjang pita A tetap.',
                            'Relaksasi: Ca²⁺ dipompa kembali, aktin bergeser ke posisi semula dan sarkomer memanjang.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Aktin', 'meshes' => ['Aktin_Kiri', 'Aktin_Kanan'], 'desc' => 'Filamen tipis yang berlabuh pada garis Z dan bergeser saat kontraksi.'],
                        ['label' => 'Kepala miosin', 'meshes' => ['Miosin_Kepala'], 'desc' => 'Membentuk jembatan silang dengan aktin lalu menariknya. Proses ini menggunakan ATP.'],
                        ['label' => 'Batang miosin', 'meshes' => ['Miosin_Batang'], 'desc' => 'Bagian filamen tebal yang berlabuh pada garis M.'],
                        ['label' => 'Troponin', 'meshes' => ['Troponin_Kiri', 'Troponin_Kanan'], 'desc' => 'Mengikat ion Ca²⁺, lalu menggeser tropomiosin sehingga aktin terbuka untuk miosin.'],
                        ['label' => 'Tropomiosin', 'meshes' => ['Tropomiosin_Kiri', 'Tropomiosin_Kanan'], 'desc' => 'Menutupi sisi ikat miosin pada aktin saat otot beristirahat.'],
                        ['label' => 'Garis Z', 'meshes' => ['Garis_Z_Kiri', 'Garis_Z_Kanan'], 'desc' => 'Batas kedua ujung sarkomer, tempat berlabuhnya aktin.'],
                        ['label' => 'Garis M', 'meshes' => ['Garis_M'], 'desc' => 'Garis tengah sarkomer, tempat berlabuhnya miosin.'],
                        ['label' => 'Titin', 'meshes' => ['Titin_Kiri', 'Titin_Kanan'], 'desc' => 'Protein elastis raksasa dari garis Z ke garis M. Menjaga posisi miosin dan membuat otot lentur.'],
                    ],
                ],

                [
                    'id' => 'retikulum',
                    'file' => 'assets/level1/retikulum sarkoplasma.fbx',
                    'title' => 'Retikulum Sarkoplasma',
                    'desc' => 'Jaringan membran di sekitar miofibril yang menyimpan Ca²⁺. Sinyal dari tubulus T membuatnya melepaskan Ca²⁺ untuk memicu kontraksi.',
                    'animation' => [
                        'type' => 'sinyal-kalsium',
                        'steps' => [
                            'Potensial aksi merambat dari sarkolema masuk ke dalam serabut melalui tubulus T.',
                            'Sinyal diteruskan ke sisterna terminal yang berada di samping tubulus T.',
                            'Sisterna terminal melepaskan Ca²⁺ ke sekitar miofibril.',
                            'Ca²⁺ berikatan dengan troponin sehingga miofibril berkontraksi.',
                            'Ca²⁺ dipompa kembali ke retikulum sarkoplasma (memakai ATP), lalu otot relaksasi.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Retikulum sarkoplasma', 'meshes' => ['SR_Tubulus_Longitudinal'], 'desc' => 'Saluran membran yang membungkus miofibril dan menyimpan ion kalsium.'],
                        ['label' => 'Sisterna terminal', 'meshes' => ['SR_Sisterna_Terminal'], 'desc' => 'Ujung retikulum sarkoplasma yang melebar di samping tubulus T. Dari sinilah Ca²⁺ dilepaskan.'],
                        ['label' => 'Bagian tengah SR', 'meshes' => ['SR_Kolar_Tengah'], 'desc' => 'Bagian retikulum sarkoplasma yang melingkari bagian tengah sarkomer.'],
                        ['label' => 'Tubulus T', 'meshes' => ['Tubulus_T'], 'desc' => 'Lekukan sarkolema ke dalam sel yang menghantarkan sinyal listrik (potensial aksi) ke bagian dalam serabut otot.'],
                        ['label' => 'Sarkolema', 'meshes' => ['Sarkolema'], 'desc' => 'Membran sel serabut otot.'],
                        ['label' => 'Ca²⁺ tersimpan', 'meshes' => ['Ca2_Tersimpan'], 'desc' => 'Ion kalsium yang disimpan di retikulum sarkoplasma dan dilepas saat ada rangsangan.'],
                        ['label' => 'Miofibril', 'meshes' => ['Miofibril'], 'desc' => 'Untaian kontraktil yang dikelilingi retikulum sarkoplasma.'],
                    ],
                ],

                [
                    'id' => 'molekul',
                    'file' => 'assets/level1/Molekul.fbx',
                    'title' => 'Molekul ATP, ADP & Ca²⁺',
                    'desc' => 'ATP dipecah menjadi ADP dan fosfat (Pi) sambil melepaskan energi untuk kontraksi. Ion Ca²⁺ menjadi pemicu kontraksi.',
                    'animation' => [
                        'type' => 'hidrolisis-atp',
                        'steps' => [
                            'ATP tersusun dari adenin, ribosa, dan tiga gugus fosfat (alfa, beta, gamma).',
                            'Ikatan fosfat gamma diputus dan energi dilepaskan untuk kerja kepala miosin.',
                            'Hasilnya: ADP + fosfat anorganik (Pi).',
                            'ADP dan Pi dirangkai kembali menjadi ATP memakai energi dari respirasi glukosa.',
                            'Ion Ca²⁺ memicu kontraksi, sedangkan ATP menyediakan energinya.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'ATP', 'meshes' => ['ATP_Adenin', 'ATP_Ribosa', 'ATP_Fosfat_Alfa', 'ATP_Fosfat_Beta', 'ATP_Fosfat_Gamma'], 'desc' => 'Adenosin trifosfat: adenin + ribosa + tiga gugus fosfat. Molekul pembawa energi sel.'],
                        ['label' => 'Fosfat gamma (ATP)', 'meshes' => ['ATP_Fosfat_Gamma'], 'desc' => 'Fosfat terluar. Ikatannya dipecah untuk melepaskan energi.'],
                        ['label' => 'Adenin', 'meshes' => ['ATP_Adenin', 'ADP_Adenin'], 'desc' => 'Basa nitrogen penyusun ATP dan ADP.'],
                        ['label' => 'Ribosa', 'meshes' => ['ATP_Ribosa', 'ADP_Ribosa'], 'desc' => 'Gula lima karbon penyusun ATP dan ADP.'],
                        ['label' => 'ADP', 'meshes' => ['ADP_Adenin', 'ADP_Ribosa', 'ADP_Fosfat_Alfa', 'ADP_Fosfat_Beta'], 'desc' => 'Adenosin difosfat: ATP yang sudah kehilangan satu fosfat.'],
                        ['label' => 'Fosfat (Pi)', 'meshes' => ['Pi'], 'desc' => 'Fosfat anorganik yang terlepas ketika ATP dipecah menjadi ADP.'],
                        ['label' => 'Ion Ca²⁺', 'meshes' => ['Ca2'], 'desc' => 'Ion kalsium, pemicu kontraksi otot.'],
                    ],
                ],

            ],
        ],

        2 => [
            'title' => 'Kontraksi Otot',
            'models' => [

                [
                    'id' => 'anatomi-kaki',
                    'file' => 'assets/level2/Anatomi_Kaki_Web.fbx',
                    'title' => 'Otot & Tulang Kaki',
                    'desc' => 'Otot-otot rangka kaki melekat pada tulang paha dan tulang kering. Saat otot berkontraksi, tarikannya menggerakkan sendi lutut dan pinggul.',
                    'animation' => [
                        'type' => 'klip-fbx',
                        'at' => [0, 1.5, 4, 6.5],
                        'steps' => [
                            'Otot-otot kaki dalam keadaan utuh, membungkus tulang paha dan tulang kering.',
                            'Otot-otot diurai satu per satu agar tulang di dalamnya terlihat.',
                            'Tampak tulang paha (femur), sendi lutut dengan ligamennya, dan tulang kering (tibia). Otot menarik tulang-tulang ini saat berkontraksi.',
                            'Otot kembali menyatu ke posisinya semula.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Otot & tulang kaki', 'meshes' => ['Anatomi_Kaki_Web'], 'desc' => 'Model kaki utuh. Ketuk bagian otot atau tulang untuk melihat keterangannya.'],
                    ],
                ],

                [
                    'id' => 'unit-motorik',
                    'file' => 'assets/level2/L2_Model04_Unit_Motorik_Animasi.fbx',
                    'title' => 'Unit Motorik',
                    'zoom' => 1.6,
                    // Tekstur sudah di-embed di dalam FBX, jadi tidak perlu file gambar terpisah.
                    'camera' => [0.2, 0.35, 1],
                    'desc' => 'Satu neuron motorik beserta semua serabut otot yang dikendalikannya. Impuls saraf dari neuron inilah yang memulai kontraksi otot.',
                    'animation' => [
                        'type' => 'klip-fbx',   // animasi bawaan file FBX
                        'speed' => 0.5,         // diperlambat agar mudah diikuti
                        'at' => [0, 1.95, 2.88, 3.25],
                        // kamera mendekat ke objek ini pada tiap langkah (null = lihat seluruh model)
                        'focus' => [null, 'Detail_Neuromuscular_Junction', 'Detail_Neuromuscular_Junction', null],
                        'steps' => [
                            '1. Impuls saraf merambat di sepanjang akson neuron motorik.',
                            '2. Impuls tiba di terminal akson pada sambungan neuromuskular.',
                            '3. Vesikel melebur dan melepaskan asetilkolin (ACh) ke celah sinaps.',
                            '4. ACh berikatan dengan reseptor, membran serabut otot terdepolarisasi, lalu serabut otot berkontraksi.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Neuron motorik', 'meshes' => ['Neuron_Final_Model_Part01', 'Neuron_Final_Model_Part02', 'Neuron_Final_Model_Part03', 'Neuron_Final_Model_Part04'], 'desc' => 'Sel saraf yang membawa perintah gerak dari sumsum tulang belakang ke otot melalui aksonnya.'],
                        ['label' => 'Terminal akson', 'meshes' => ['Terminal_Bouton_1', 'Terminal_Bouton_2', 'Terminal_Bouton_3', 'Terminal_Bouton_4'], 'desc' => 'Ujung cabang akson (tombol terminal) yang menempel pada serabut otot dan menyimpan vesikel berisi asetilkolin.'],
                        ['label' => 'Serabut otot', 'meshes' => ['Main', 'MainInner', 'WhiteStuff', 'BloodOuter', 'Red_Cells'], 'desc' => 'Sel otot yang dikendalikan neuron motorik. Serabut berkontraksi setelah membrannya terdepolarisasi.'],
                        ['label' => 'Sambungan neuromuskular', 'meshes' => ['Detail_Neuromuscular_Junction'], 'desc' => 'Tempat terminal akson bertemu membran serabut otot. Di sini sinyal listrik saraf diubah menjadi sinyal kimia (asetilkolin).'],
                        ['label' => 'Vesikel asetilkolin', 'meshes' => ['NMJ_Vesikel_1', 'NMJ_Vesikel_2', 'NMJ_Vesikel_3', 'NMJ_Vesikel_4', 'NMJ_Vesikel_5', 'NMJ_Vesikel_6', 'NMJ_Vesikel_7', 'NMJ_Vesikel_8', 'NMJ_Vesikel_9'], 'desc' => 'Kantong kecil di terminal akson yang berisi neurotransmiter asetilkolin (ACh).'],
                    ],
                ],

                [
                    'id' => 'serabut-otot',
                    'file' => 'assets/level2/Serabut_Otot_Web.fbx',
                    'title' => 'Dari Otot ke Sarkomer',
                    'desc' => 'Perjalanan ke dalam otot: otot → fasikulus → serabut otot → miofibril → sarkomer, unit terkecil yang berkontraksi.',
                    'animation' => [
                        'type' => 'klip-fbx',
                        'at' => [0, 3.38, 5.88, 8.17, 9.04],
                        'steps' => [
                            '1. Otot utuh dibungkus epimisium dan tersambung ke tulang melalui tendon.',
                            '2. Di dalam otot terdapat fasikulus, berkas serabut otot yang dibungkus perimisium.',
                            '3. Serabut otot adalah satu sel panjang berinti banyak, dibungkus endomisium.',
                            '4. Serabut otot berisi miofibril dengan pola pita gelap (A) dan terang (I).',
                            '5. Satu ruas miofibril di antara dua garis Z disebut sarkomer, unit kontraksi otot.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Otot (epimisium)', 'meshes' => ['Otot'], 'desc' => 'Otot utuh yang dibungkus jaringan ikat bernama epimisium.'],
                        ['label' => 'Tendon', 'meshes' => ['Tendon'], 'desc' => 'Jaringan ikat kuat yang menghubungkan otot dengan tulang.'],
                        ['label' => 'Fasikulus', 'meshes' => ['Fasikulus', 'Fasikulus_Lain_0', 'Fasikulus_Lain_1', 'Fasikulus_Lain_2', 'Fasikulus_Lain_3', 'Fasikulus_Lain_4', 'Fasikulus_Lain_5'], 'desc' => 'Berkas serabut otot yang dibungkus jaringan ikat perimisium.'],
                        ['label' => 'Serabut otot', 'meshes' => ['Serabut_Otot', 'Serabut_Lain_0', 'Serabut_Lain_1', 'Serabut_Lain_2', 'Serabut_Lain_3', 'Serabut_Lain_4', 'Serabut_Lain_5'], 'desc' => 'Satu sel otot yang panjang, dibungkus jaringan ikat endomisium.'],
                        ['label' => 'Inti sel', 'meshes' => ['Inti_Sel'], 'desc' => 'Serabut otot rangka memiliki banyak inti (multinukleat) yang terletak di tepi sel.'],
                        ['label' => 'Miofibril', 'meshes' => ['Miofibril', 'Miofibril_Lain_0', 'Miofibril_Lain_1', 'Miofibril_Lain_2', 'Miofibril_Lain_3', 'Miofibril_Lain_4', 'Miofibril_Lain_5'], 'desc' => 'Untaian di dalam serabut otot. Pola pita gelap dan terangnya membentuk sarkomer.'],
                    ],
                ],

                [
                    'id' => 'sarkomer-geser',
                    'file' => 'assets/level2/Sarkomer_Web.fbx',
                    'title' => 'Pergeseran Filamen',
                    'desc' => 'Teori filamen bergeser: saat kontraksi, filamen aktin ditarik kepala miosin ke arah garis M sehingga sarkomer memendek, padahal panjang filamennya sendiri tidak berubah.',
                    'animation' => [
                        'type' => 'klip-fbx',
                        'at' => [0, 1.5, 4, 5.75, 8],
                        'steps' => [
                            '1. Sarkomer saat istirahat: filamen aktin dan miosin hanya bertumpang sebagian.',
                            '2. Kepala miosin berulang kali menarik filamen aktin ke arah garis M, dan kedua garis Z saling mendekat.',
                            '3. Kontraksi penuh: zona H dan pita I menyempit, sedangkan panjang pita A tetap.',
                            '4. Relaksasi: miosin melepas aktin, lalu filamen bergeser kembali ke posisi semula.',
                            '5. Sarkomer kembali ke panjang istirahat.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Filamen tipis (aktin)', 'meshes' => ['Filamen_Tipis_Kiri', 'Filamen_Tipis_Kanan'], 'desc' => 'Filamen aktin yang berlabuh pada garis Z dan bergeser ke tengah saat kontraksi.'],
                        ['label' => 'Filamen tebal (miosin)', 'meshes' => ['Filamen_Tebal_Miosin'], 'desc' => 'Filamen miosin di tengah sarkomer. Posisinya tetap, yang bergeser adalah aktin.'],
                        ['label' => 'Kepala miosin', 'meshes' => ['Kepala_Miosin'], 'desc' => 'Membentuk jembatan silang dengan aktin lalu menariknya. Setiap tarikan memakai energi ATP.'],
                        ['label' => 'Garis Z', 'meshes' => ['Garis_Z_Kiri', 'Garis_Z_Kanan'], 'desc' => 'Batas kedua ujung sarkomer. Saling mendekat saat kontraksi.'],
                        ['label' => 'Garis M', 'meshes' => ['Garis_M'], 'desc' => 'Garis tengah sarkomer, tempat berlabuhnya filamen miosin.'],
                    ],
                ],

                [
                    'id' => 'siklus-jembatan-silang',
                    'file' => 'assets/level2/Aktin_ATP_Web.fbx',
                    'title' => 'Siklus Jembatan Silang & ATP',
                    'desc' => 'Satu putaran kerja kepala miosin: menempel ke aktin, dilepas oleh ATP, dikokang oleh pemecahan ATP, lalu menarik aktin (kayuhan).',
                    'animation' => [
                        'type' => 'klip-fbx',
                        'speed' => 0.6,         // diperlambat karena langkah 3 sangat singkat
                        'at' => [0, 1.04, 3.54, 5.88, 6.71, 9.29],
                        'steps' => [
                            'Kepala miosin menempel pada filamen aktin (jembatan silang).',
                            '1. ATP menempel pada kepala miosin, lalu miosin lepas dari aktin.',
                            '2. ATP dipecah menjadi ADP + Pi. Energinya "mengokang" kepala miosin.',
                            '3. Kepala miosin menempel lagi ke aktin.',
                            '4. Pi lepas, lalu terjadi kayuhan (power stroke) sehingga aktin tertarik.',
                            '5. ADP lepas, dan miosin siap menerima ATP berikutnya.',
                        ],
                    ],
                    'parts' => [
                        ['label' => 'Filamen aktin', 'meshes' => ['Filamen_Aktin'], 'desc' => 'Filamen tipis berbentuk untaian ganda. Inilah yang ditarik kepala miosin.'],
                        ['label' => 'Filamen tebal (miosin)', 'meshes' => ['Filamen_Tebal_Miosin'], 'desc' => 'Batang filamen miosin, tempat kepala miosin menjulur.'],
                        ['label' => 'Kepala miosin', 'meshes' => ['Kepala_Miosin'], 'desc' => 'Bagian miosin yang mengikat dan memecah ATP, lalu menarik aktin saat kayuhan.'],
                    ],
                ],

            ],
        ],
        // Model Level 3: satu mesh per file, tekstur sudah di-embed, animasi bawaan berupa gerakan berulang.
        3 => [
            'title' => 'Energi dan Kelelahan Otot',
            'models' => [

                [
                    'id' => 'l3-otot-normal',
                    'file' => 'assets/level3/otot-normal.fbx',
                    'camera' => [1, 0.5, 1],
                    'pose' => 0,
                    'title' => 'Otot Normal',
                    'desc' => 'Otot sehat dengan pasokan ATP cukup: biseps berkontraksi menekuk siku, lalu relaksasi kembali.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Biseps memendek saat kontraksi, lalu memanjang kembali saat relaksasi.']],
                    'parts' => [['label' => 'Lengan & biseps', 'meshes' => ['otot-normal'], 'desc' => 'Otot biseps yang bekerja normal karena energi (ATP) tercukupi.']],
                ],

                [
                    'id' => 'l3-otot-lelah-tertutup',
                    'file' => 'assets/level3/otot-lelah-tertutup.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Otot Lelah',
                    'desc' => 'Kerja otot yang berat dan lama menguras ATP dan glikogen. Kontraksi menjadi lemah dan otot terasa lelah.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Otot yang lelah hanya mampu berkontraksi lemah.']],
                    'parts' => [['label' => 'Otot lelah', 'meshes' => ['otot-lelah-tertutup'], 'desc' => 'Otot yang kekurangan energi setelah bekerja berat.']],
                ],

                [
                    'id' => 'l3-otot-lelah-terbuka',
                    'file' => 'assets/level3/otot-lelah-terbuka.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Otot Lelah (Penampang)',
                    'desc' => 'Bagian dalam otot yang lelah. Saat oksigen tidak mencukupi, otot memakai respirasi anaerob sehingga asam laktat menumpuk.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Penampang otot lelah: kontraksi melemah karena ATP menipis.']],
                    'parts' => [['label' => 'Penampang otot', 'meshes' => ['otot-lelah-terbuka'], 'desc' => 'Bagian dalam otot yang lelah, dengan serabut otot dan pembuluh darah.']],
                ],

                [
                    'id' => 'l3-sarkomer-memendek',
                    'file' => 'assets/level3/sarkomer-memendek.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Sarkomer Memendek',
                    'desc' => 'Saat kontraksi, aktin ditarik miosin sehingga sarkomer memendek. Setiap tarikan memakai ATP.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Sarkomer memendek saat kontraksi.']],
                    'parts' => [['label' => 'Miofibril', 'meshes' => ['sarkomer-memendek'], 'desc' => 'Untaian sarkomer yang memendek saat otot berkontraksi.']],
                ],

                [
                    'id' => 'l3-sarkomer-memanjang',
                    'file' => 'assets/level3/sarkomer-memanjang.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Sarkomer Memanjang',
                    'desc' => 'Saat relaksasi, miosin melepas aktin (butuh ATP) sehingga sarkomer kembali memanjang.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Sarkomer kembali memanjang saat relaksasi.']],
                    'parts' => [['label' => 'Miofibril', 'meshes' => ['sarkomer-memanjang'], 'desc' => 'Untaian sarkomer yang memanjang saat otot relaksasi.']],
                ],

                [
                    'id' => 'l3-rigor-mortis',
                    'file' => 'assets/level3/rigor-mortis.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Rigor Mortis',
                    'desc' => 'Tanpa ATP, kepala miosin tidak bisa lepas dari aktin sehingga otot terkunci kaku. Ini bukti bahwa ATP juga dibutuhkan untuk relaksasi.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Kepala miosin tetap menempel pada aktin karena tidak ada ATP untuk melepasnya.']],
                    'parts' => [['label' => 'Aktin & miosin', 'meshes' => ['rigor-mortis'], 'desc' => 'Filamen aktin (atas) dan miosin (bawah) yang terkunci oleh jembatan silang.']],
                ],

                [
                    'id' => 'l3-hipertrofi',
                    'file' => 'assets/level3/hipertrofi.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Hipertrofi',
                    'desc' => 'Latihan teratur membuat serabut otot membesar (hipertrofi) sehingga otot lebih kuat dan tidak cepat lelah.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Serabut otot membesar sebagai adaptasi terhadap latihan.']],
                    'parts' => [['label' => 'Berkas otot', 'meshes' => ['hipertrofi'], 'desc' => 'Penampang otot dengan serabut-serabut yang membesar.']],
                ],

                [
                    'id' => 'l3-hipertrofi-set',
                    'file' => 'assets/level3/hipertrofi-set.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Latihan Beban',
                    'desc' => 'Latihan beban berulang (set) memberi rangsangan bagi otot untuk tumbuh membesar.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Otot mengembang dan menyusut mengikuti latihan berulang.']],
                    'parts' => [['label' => 'Berkas otot', 'meshes' => ['hipertrofi-set'], 'desc' => 'Penampang otot yang dilatih secara berulang.']],
                ],

                [
                    'id' => 'l3-makro-motorik',
                    'file' => 'assets/level3/makro-motorik.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Saraf Motorik',
                    'desc' => 'Cabang-cabang saraf motorik menyebar di permukaan otot. Makin banyak unit motorik yang aktif, makin kuat kontraksinya.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Saraf motorik mengaktifkan serabut-serabut otot.']],
                    'parts' => [['label' => 'Otot & saraf', 'meshes' => ['makro-motorik'], 'desc' => 'Berkas otot dengan cabang saraf motorik (kuning).']],
                ],

                [
                    'id' => 'l3-denervasi',
                    'file' => 'assets/level3/denervasi.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Denervasi',
                    'desc' => 'Bila saraf ke otot terputus, otot tidak lagi menerima perintah kontraksi sehingga mengecil (atrofi).',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Otot tanpa rangsangan saraf perlahan mengecil.']],
                    'parts' => [['label' => 'Berkas otot', 'meshes' => ['denervasi'], 'desc' => 'Penampang otot yang kehilangan persarafan.']],
                ],

                [
                    'id' => 'l3-gips',
                    'file' => 'assets/level3/gips.fbx',
                    'camera' => [1, 0.5, 1],
                    'title' => 'Otot Tidak Digerakkan',
                    'desc' => 'Lengan yang lama digips jarang digerakkan, sehingga ototnya mengecil (atrofi karena tidak dipakai).',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Otot yang tidak dipakai perlahan mengecil.']],
                    'parts' => [['label' => 'Lengan bergips', 'meshes' => ['gips'], 'desc' => 'Lengan yang diimobilisasi dengan gips.']],
                ],

                [
                    'id' => 'l3-kontraktur',
                    'file' => 'assets/level3/kontraktur-sendi-kaku.fbx',
                    'camera' => [1, 0.5, 1],
                    'pose' => 0,   // tulang lengan memakai pose awal animasi (pose bawaan file terlipat)
                    'title' => 'Kontraktur Sendi',
                    'desc' => 'Otot dan jaringan di sekitar sendi yang lama tidak digerakkan bisa memendek dan kaku, sehingga gerak sendi terbatas.',
                    'animation' => ['type' => 'klip-fbx', 'steps' => ['Sendi hanya bisa bergerak sedikit karena kaku.']],
                    'parts' => [['label' => 'Lengan', 'meshes' => ['kontraktur-sendi-kaku'], 'desc' => 'Lengan dengan sendi siku yang kaku.']],
                ],

            ],
        ],
    ],
];

// Level 3 memakai model molekul yang sama dengan Level 1
// (kartu Materi Level 3 di aplikasi juga memakai Molekul.fbx).
$molekul = collect($config['levels'][1]['models'])->firstWhere('id', 'molekul');
$config['levels'][3]['models'][] = array_merge($molekul, [
    'desc' => 'Energi kontraksi berasal dari pemecahan ATP menjadi ADP dan fosfat (Pi). ATP dibentuk kembali dari glukosa lewat respirasi aerob dan anaerob; bila ATP menipis, otot menjadi lelah.',
]);

return $config;
