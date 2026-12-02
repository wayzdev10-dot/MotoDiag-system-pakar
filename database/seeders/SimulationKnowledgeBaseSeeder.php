<?php

namespace Database\Seeders;

use App\Models\Damage;
use App\Models\Rule;
use App\Models\RuleDetail;
use App\Models\Symptom;
use Illuminate\Database\Seeder;

/**
 * Seeder data SIMULASI (22 gejala, 12 kerusakan, 15 aturan Forward Chaining)
 * untuk keperluan pengembangan, pengujian, dan demonstrasi teknis.
 * BUKAN pengganti knowledge base produksi yang divalidasi oleh mekanik/pakar.
 */
class SimulationKnowledgeBaseSeeder extends Seeder
{
    public function run(): void
    {
        $symptomsData = [
            ['code' => 'G001', 'name' => 'Motor sulit dinyalakan', 'question_text' => 'Apakah motor sulit dinyalakan saat tombol starter ditekan?'],
            ['code' => 'G002', 'name' => 'Starter berputar normal', 'question_text' => 'Apakah dinamo starter masih berputar dengan kuat dan normal?'],
            ['code' => 'G003', 'name' => 'Busi basah / tidak memercik api', 'question_text' => 'Apakah ujung busi terlihat basah oleh bahan bakar atau percikan api lemah?'],
            ['code' => 'G004', 'name' => 'Starter lemah / tidak berputar', 'question_text' => 'Apakah suara starter terasa lemah, lambat, atau tidak mampu memutar mesin?'],
            ['code' => 'G005', 'name' => 'Lampu & klakson redup', 'question_text' => 'Apakah lampu utama, panel instrumen, atau klakson terasa lebih redup/lemah dari biasanya?'],
            ['code' => 'G006', 'name' => 'Tuas rem terasa terlalu dalam / blong', 'question_text' => 'Apakah tuas atau pedal rem terasa terlalu dalam, lembek, atau daya pengereman menurun drastis?'],
            ['code' => 'G007', 'name' => 'Indikator ABS menyala terus', 'question_text' => 'Apakah lampu indikator ABS di panel speedometer tetap menyala saat motor berjalan?'],
            ['code' => 'G008', 'name' => 'Tarikan awal bergetar (gredeg)', 'question_text' => 'Apakah motor terasa bergetar keras (gredeg) pada putaran awal saat akselerasi?'],
            ['code' => 'G009', 'name' => 'Akselerasi melambat / selip', 'question_text' => 'Apakah putaran mesin naik tinggi tetapi laju motor terasa tertahan atau selip?'],
            ['code' => 'G010', 'name' => 'Indikator suhu mesin menyala / mesin sangat panas', 'question_text' => 'Apakah indikator suhu mesin menyala atau mesin terasa jauh lebih panas dari normal disertai bau menyengat?'],
            ['code' => 'G011', 'name' => 'Bau bensin menyengat', 'question_text' => 'Apakah tercium bau bahan bakar (bensin) menyengat di sekitar mesin atau tangki?'],
            ['code' => 'G012', 'name' => 'Tetesan / rembesan bahan bakar', 'question_text' => 'Apakah terlihat tetesan atau rembesan basah bahan bakar di selang, tangki, atau bawah motor?'],
            ['code' => 'G013', 'name' => 'Mesin brebet / tersendat saat digas', 'question_text' => 'Apakah mesin terasa brebet, tersendat, atau kehilangan tenaga sesaat ketika tuas gas diputar?'],
            ['code' => 'G014', 'name' => 'Konsumsi BBM boros & idle tidak stabil', 'question_text' => 'Apakah konsumsi bahan bakar terasa jauh lebih boros atau putaran stasioner (idle) naik-turun / mudah mati?'],
            ['code' => 'G015', 'name' => 'Setang terasa berat / berbunyi cetak saat mengerem', 'question_text' => 'Apakah setang kemudi terasa berat, mengunci di tengah, atau berbunyi cetak saat melewati polisi tidur/mengerem?'],
            ['code' => 'G016', 'name' => 'Suspensi depan terasa mentok / oleng', 'question_text' => 'Apakah bagian depan terasa oleng, tidak stabil, atau shock depan terasa terlalu empuk/mentok?'],
            ['code' => 'G017', 'name' => 'Bunyi klik berulang saat tombol starter ditekan', 'question_text' => 'Apakah terdengar bunyi "klik" dari area relay/bendik saat tombol starter ditekan?'],
            ['code' => 'G018', 'name' => 'Suara berisik / berderak dari area roda belakang', 'question_text' => 'Apakah terdengar suara berisik, berderak, atau hentakan kasar dari area rantai/roda belakang saat berakselerasi?'],
            ['code' => 'G019', 'name' => 'Rantai kendur atau tarikan terasa menyentak', 'question_text' => 'Apakah rantai terlihat sangat kendur/kering atau perpindahan tenaga terasa menyentak kasar?'],
            ['code' => 'G020', 'name' => 'Motor terasa goyang / oleng saat berjalan lurus', 'question_text' => 'Apakah motor terasa goyang, membuang ke satu sisi, atau bergetar kuat dari roda saat melaju?'],
            ['code' => 'G021', 'name' => 'Suara mesin kasar / ngelitik (ketukan logam)', 'question_text' => 'Apakah terdengar suara ketukan kasar dari dalam blok mesin yang sebelumnya tidak ada?'],
            ['code' => 'G022', 'name' => 'Asap knalpot putih kebiruan atau volume oli menyusut drastis', 'question_text' => 'Apakah keluar asap putih kebiruan dari knalpot atau oli mesin berkurang jauh lebih cepat dari normal?'],
        ];

        $symptoms = [];
        foreach ($symptomsData as $item) {
            $symptoms[$item['code']] = Symptom::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'description' => 'Gejala uji sistem pakar untuk keperluan pengembangan dan pengujian.',
                    'question_text' => $item['question_text'],
                    'is_active' => true,
                    'is_simulation' => true,
                ]
            );
        }

        $damagesData = [
            [
                'code' => 'K001',
                'name' => 'Indikasi Gangguan Sistem Pengapian',
                'system_category' => 'Pengapian',
                'description' => 'Indikasi awal adanya gangguan pada komponen pengapian seperti busi, kop busi, atau koil.',
                'causes' => 'Busi aus/kotor, celah elektroda tidak sesuai, kop busi longgar, atau koil melemah.',
                'recommended_action' => 'Periksa kondisi visual busi jika aman, atau bawa kendaraan ke bengkel resmi/mekanik untuk pemeriksaan pengapian.',
                'severity' => Damage::SEVERITY_MEDIUM,
                'safety_warning' => null,
            ],
            [
                'code' => 'K002',
                'name' => 'Indikasi Aki Lemah / Sistem Pengisian',
                'system_category' => 'Kelistrikan',
                'description' => 'Indikasi awal tegangan aki menurun atau sistem pengisian (kiprok/spul) tidak optimal.',
                'causes' => 'Usia aki sudah habis, terminal aki kendur/berkarat, atau kiprok/spul pengisian bermasalah.',
                'recommended_action' => 'Lakukan pengukuran tegangan aki dan pengisian dengan voltmeter di bengkel serta periksa kekencangan terminal aki.',
                'severity' => Damage::SEVERITY_MEDIUM,
                'safety_warning' => null,
            ],
            [
                'code' => 'K003',
                'name' => 'Indikasi Gangguan Sistem Pengereman / ABS',
                'system_category' => 'Pengereman',
                'description' => 'Indikasi awal potensi masalah pada sistem pengereman atau sensor/modul ABS.',
                'causes' => 'Kampas rem tipis, minyak rem berkurang/masuk angin, kebocoran selang rem, atau gangguan sensor ABS.',
                'recommended_action' => 'Hentikan penggunaan kendaraan dan hubungi mekanik kompeten untuk pemeriksaan menyeluruh sistem rem.',
                'severity' => Damage::SEVERITY_CRITICAL,
                'safety_warning' => config('motordiag.high_risk_warning'),
            ],
            [
                'code' => 'K004',
                'name' => 'Indikasi Keausan / Kotoran Area CVT',
                'system_category' => 'CVT / Transmisi',
                'description' => 'Indikasi awal area CVT (kampas ganda, mangkok kopling, roller, atau V-belt) kotor atau mulai aus.',
                'causes' => 'Penumpukan debu kampas ganda, roller peyang, per CVT melemah, atau V-belt mulai retak/aus.',
                'recommended_action' => 'Jadwalkan pembersihan dan pemeriksaan rutin CVT di bengkel.',
                'severity' => Damage::SEVERITY_LOW,
                'safety_warning' => null,
            ],
            [
                'code' => 'K005',
                'name' => 'Indikasi Overheating / Sistem Pendinginan',
                'system_category' => 'Pendinginan',
                'description' => 'Indikasi awal suhu mesin melewati batas normal.',
                'causes' => 'Cairan radiator (coolant) kurang, kipas radiator tidak aktif, termostat bermasalah, atau oli mesin kurang.',
                'recommended_action' => 'Segera tepikan dan matikan mesin. Jangan membuka tutup radiator saat mesin panas. Minta pemeriksaan mekanik.',
                'severity' => Damage::SEVERITY_HIGH,
                'safety_warning' => 'PERINGATAN KESELAMATAN: Mesin mengalami indikasi panas berlebih (overheating). Hentikan kendaraan, matikan mesin, tunggu hingga benar-benar dingin, dan jangan buka tutup radiator saat panas.',
            ],
            [
                'code' => 'K006',
                'name' => 'Indikasi Kebocoran Sistem Bahan Bakar',
                'system_category' => 'Bahan Bakar',
                'description' => 'Indikasi adanya kebocoran pada jalur bahan bakar, selang, seal fuel pump, atau tangki.',
                'causes' => 'Selang bahan bakar retak/getas, klem longgar, seal pompa bensin aus, atau tangki korosi.',
                'recommended_action' => 'Jangan menyalakan mesin atau mendekatkan sumber api. Jauhkan motor dari area panas dan hubungi mekanik.',
                'severity' => Damage::SEVERITY_CRITICAL,
                'safety_warning' => 'PERINGATAN KESELAMATAN: Terindikasi potensi kebocoran bahan bakar yang berisiko kebakaran. Jangan nyalakan mesin, hindari percikan api/rokok, dan segera panggil mekanik kompeten.',
            ],
            [
                'code' => 'K007',
                'name' => 'Indikasi Gangguan Injeksi / Throttle Body / Filter Udara',
                'system_category' => 'Bahan Bakar & Udara',
                'description' => 'Indikasi suplai campuran udara dan bahan bakar tidak optimal akibat kotoran pada injektor, throttle body, atau filter udara.',
                'causes' => 'Filter udara tersumbat debu, throttle body berkerak, lubang injektor kotor, atau tekanan fuel pump menurun.',
                'recommended_action' => 'Lakukan pembersihan throttle body, pengecekan filter udara, dan pembacaan sensor injeksi di bengkel.',
                'severity' => Damage::SEVERITY_MEDIUM,
                'safety_warning' => null,
            ],
            [
                'code' => 'K008',
                'name' => 'Indikasi Keausan Komstir / Kemudi & Suspensi Depan',
                'system_category' => 'Kemudi',
                'description' => 'Indikasi keausan pada bearing komstir (steering stem) atau kebocoran/kelemahan suspensi depan.',
                'causes' => 'Bearing komstir aus/berkarat, mur komstir kendur, atau oli/seal shock depan bocor.',
                'recommended_action' => 'Kurangi kecepatan dan segera bawa ke bengkel untuk penyetelan/penggantian komstir dan pemeriksaan shock depan.',
                'severity' => Damage::SEVERITY_HIGH,
                'safety_warning' => 'PERINGATAN KESELAMATAN: Gangguan pada kemudi (komstir) atau suspensi depan dapat memengaruhi stabilitas pengendalian. Hindari kecepatan tinggi dan segera periksakan ke mekanik.',
            ],
            [
                'code' => 'K009',
                'name' => 'Indikasi Gangguan Relay (Bendik) / Dinamo Starter',
                'system_category' => 'Kelistrikan',
                'description' => 'Indikasi arang (carbon brush) dinamo starter aus atau kontak relay starter bermasalah.',
                'causes' => 'Carbon brush dinamo habis, kumparan starter lemah, soket relay kotor/korosi, atau relay starter rusak.',
                'recommended_action' => 'Periksakan relay starter, sambungan kabel starter, dan kondisi dinamo starter di bengkel.',
                'severity' => Damage::SEVERITY_LOW,
                'safety_warning' => null,
            ],
            [
                'code' => 'K010',
                'name' => 'Indikasi Keausan Rantai & Gear Set',
                'system_category' => 'Transmisi Akhir',
                'description' => 'Indikasi rantai penggerak mulur/kering atau mata gear depan/belakang sudah runcing/aus.',
                'causes' => 'Kurang pelumasan rantai, setelan ketegangan tidak sesuai, atau usia pakai gear set terlampaui.',
                'recommended_action' => 'Bersihkan, lumasi, dan setel ketegangan rantai atau ganti paket rantai & gear set jika mata gear sudah aus.',
                'severity' => Damage::SEVERITY_MEDIUM,
                'safety_warning' => null,
            ],
            [
                'code' => 'K011',
                'name' => 'Indikasi Masalah Ban / Velg / Bearing Roda',
                'system_category' => 'Ban & Roda',
                'description' => 'Indikasi ketidakstabilan roda akibat tekanan ban kurang, ban benjol/aus tidak rata, velg oleng, atau bearing roda kocak.',
                'causes' => 'Tekanan angin ban terlalu rendah, bearing roda aus, velg peyang akibat benturan, atau ban sudah tipis.',
                'recommended_action' => 'Periksa tekanan angin ban secara visual/alat ukur dan segera periksa bearing roda serta velg di bengkel.',
                'severity' => Damage::SEVERITY_HIGH,
                'safety_warning' => 'PERINGATAN KESELAMATAN: Ketidakstabilan pada ban, velg, atau bearing roda berisiko menyebabkan kehilangan kendali. Hentikan perjalanan berkecepatan tinggi dan periksakan segera.',
            ],
            [
                'code' => 'K012',
                'name' => 'Indikasi Kekurangan Oli Mesin / Keausan Ring Piston',
                'system_category' => 'Pelumasan & Mesin',
                'description' => 'Indikasi pelumasan internal mesin tidak memadai atau oli masuk ke ruang bakar.',
                'causes' => 'Volume oli mesin terlalu rendah, terlambat ganti oli, seal klep getas, atau ring piston mulai aus.',
                'recommended_action' => 'Segera cek level oli melalui dipstick/kaca intip saat mesin mati & dingin, hindari memaksa mesin bekerja berat, lalu konsultasikan ke mekanik.',
                'severity' => Damage::SEVERITY_HIGH,
                'safety_warning' => 'PERINGATAN KESELAMATAN & MESIN: Menjalankan mesin dengan pelumasan kurang berisiko menyebabkan mesin macet mendadak (seized). Segera periksa level oli dan bawa ke bengkel.',
            ],
        ];

        $damages = [];
        foreach ($damagesData as $item) {
            $damages[$item['code']] = Damage::updateOrCreate(
                ['code' => $item['code']],
                array_merge($item, [
                    'is_active' => true,
                    'is_simulation' => true,
                ])
            );
        }

        // 15 Forward Chaining Rules (AND within rule, OR represented by multiple rules for same damage)
        $rulesData = [
            [
                'code' => 'R001',
                'damage' => 'K001',
                'name' => 'Sulit menyala + starter normal + busi basah',
                'priority' => 20,
                'conditions' => [
                    ['symptom' => 'G001', 'expected' => 'yes'],
                    ['symptom' => 'G002', 'expected' => 'yes'],
                    ['symptom' => 'G003', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R002',
                'damage' => 'K002',
                'name' => 'Starter lemah + lampu/klakson redup',
                'priority' => 25,
                'conditions' => [
                    ['symptom' => 'G004', 'expected' => 'yes'],
                    ['symptom' => 'G005', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R003A',
                'damage' => 'K003',
                'name' => 'Tuas rem dalam/blong',
                'priority' => 5,
                'conditions' => [
                    ['symptom' => 'G006', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R003B',
                'damage' => 'K003',
                'name' => 'Indikator ABS menyala terus',
                'priority' => 6,
                'conditions' => [
                    ['symptom' => 'G007', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R004',
                'damage' => 'K004',
                'name' => 'Tarikan awal gredeg + akselerasi selip',
                'priority' => 40,
                'conditions' => [
                    ['symptom' => 'G008', 'expected' => 'yes'],
                    ['symptom' => 'G009', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R005',
                'damage' => 'K005',
                'name' => 'Indikator suhu mesin menyala / panas berlebih',
                'priority' => 10,
                'conditions' => [
                    ['symptom' => 'G010', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R006',
                'damage' => 'K006',
                'name' => 'Bau bensin menyengat + rembesan bahan bakar',
                'priority' => 4,
                'conditions' => [
                    ['symptom' => 'G011', 'expected' => 'yes'],
                    ['symptom' => 'G012', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R007',
                'damage' => 'K007',
                'name' => 'Mesin brebet + BBM boros / idle tidak stabil',
                'priority' => 30,
                'conditions' => [
                    ['symptom' => 'G013', 'expected' => 'yes'],
                    ['symptom' => 'G014', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R008',
                'damage' => 'K008',
                'name' => 'Setang berat/cetak + suspensi depan oleng',
                'priority' => 12,
                'conditions' => [
                    ['symptom' => 'G015', 'expected' => 'yes'],
                    ['symptom' => 'G016', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R009',
                'damage' => 'K009',
                'name' => 'Bunyi klik relay + starter tidak berputar',
                'priority' => 35,
                'conditions' => [
                    ['symptom' => 'G017', 'expected' => 'yes'],
                    ['symptom' => 'G004', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R010',
                'damage' => 'K010',
                'name' => 'Suara berderak roda belakang + rantai kendur',
                'priority' => 45,
                'conditions' => [
                    ['symptom' => 'G018', 'expected' => 'yes'],
                    ['symptom' => 'G019', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R011',
                'damage' => 'K011',
                'name' => 'Motor terasa goyang/oleng saat berjalan lurus',
                'priority' => 14,
                'conditions' => [
                    ['symptom' => 'G020', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R012',
                'damage' => 'K012',
                'name' => 'Suara mesin kasar/ngelitik + asap putih/oli menyusut',
                'priority' => 11,
                'conditions' => [
                    ['symptom' => 'G021', 'expected' => 'yes'],
                    ['symptom' => 'G022', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R013',
                'damage' => 'K007',
                'name' => 'Sulit dinyalakan + starter normal + mesin brebet (Alternatif Injeksi)',
                'priority' => 32,
                'conditions' => [
                    ['symptom' => 'G001', 'expected' => 'yes'],
                    ['symptom' => 'G002', 'expected' => 'yes'],
                    ['symptom' => 'G013', 'expected' => 'yes'],
                ],
            ],
            [
                'code' => 'R014',
                'damage' => 'K002',
                'name' => 'Lampu redup namun starter & relay normal (Alternatif Pengisian)',
                'priority' => 28,
                'conditions' => [
                    ['symptom' => 'G005', 'expected' => 'yes'],
                    ['symptom' => 'G004', 'expected' => 'no'],
                    ['symptom' => 'G017', 'expected' => 'no'],
                ],
            ],
        ];

        foreach ($rulesData as $ruleItem) {
            $rule = Rule::updateOrCreate(
                ['code' => $ruleItem['code']],
                [
                    'damage_id' => $damages[$ruleItem['damage']]->id,
                    'name' => $ruleItem['name'],
                    'logic_operator' => 'AND',
                    'priority' => $ruleItem['priority'],
                    'approval_status' => Rule::STATUS_APPROVED,
                    'is_active' => true,
                    'expert_reference' => 'Referensi Standar Sistem Pakar MotoDiag',
                    'approved_at' => now(),
                    'is_simulation' => true,
                ]
            );

            foreach ($ruleItem['conditions'] as $cond) {
                RuleDetail::updateOrCreate(
                    [
                        'rule_id' => $rule->id,
                        'symptom_id' => $symptoms[$cond['symptom']]->id,
                    ],
                    [
                        'expected_answer' => $cond['expected'],
                    ]
                );
            }
        }
    }
}
