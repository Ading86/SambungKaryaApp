<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\CollaborationStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\WorkMode;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\BankAccount;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\Collaboration;
use App\Models\IssueReport;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\PortfolioItem;
use App\Models\PortfolioMedia;
use App\Models\Project;
use App\Models\Region;
use App\Models\Review;
use App\Models\Submission;
use App\Models\TalentProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data demo bernuansa Bogor/Jabodetabek. Tanggal disebar 8 minggu terakhir agar grafik terisi.
 * Semua akun demo berpassword "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $cat = Category::pluck('id', 'slug');
        $reg = Region::pluck('id', 'slug');
        $bt = BusinessType::pluck('id', 'slug');

        // ---------- UMKM (hanya Kota/Kab. Bogor) ----------
        $umkmRows = [
            ['Roti Lestari', 'Rina Lestari', 'kuliner-fb', 'kota-bogor', 'Roti dan kue tradisional dibuat harian dengan resep keluarga.'],
            ['Kopi Kita Bogor', 'Dimas Prakoso', 'kuliner-fb', 'kota-bogor', 'Kedai kopi lokal dengan biji pilihan petani Jawa Barat.'],
            ['Batik Nusantara', 'Sari Wulandari', 'fashion-apparel', 'kabupaten-bogor', 'Batik tulis dan cap bermotif khas Bogor.'],
            ['Anyaman Ciapus', 'Yanti Suryani', 'kerajinan-handmade', 'kabupaten-bogor', 'Tas dan keranjang anyaman tangan dari pengrajin Ciapus.'],
            ['Sambal Bu Ida', 'Ida Farida', 'kuliner-fb', 'kota-bogor', 'Sambal botolan tanpa pengawet, pedas gurih khas rumahan.'],
            ['Tani Segar Cisarua', 'Agus Setiawan', 'pertanian-agribisnis', 'kabupaten-bogor', 'Sayuran organik langsung dari kebun Cisarua.'],
            ['Kriya Kayu Bogor', 'Hendra Gunawan', 'furnitur-interior', 'kota-bogor', 'Furnitur kayu jati belanda dan dekorasi rumah.'],
            ['Salon Cantik Alami', 'Maya Anjani', 'kecantikan-gaya-hidup', 'kota-bogor', 'Perawatan kecantikan berbahan alami untuk keluarga.'],
        ];
        $umkms = [];
        foreach ($umkmRows as $i => [$biz, $owner, $type, $region, $desc]) {
            $u = User::factory()->umkm()->create([
                'name' => $owner, 'email' => 'umkm'.($i + 1).'@sambungkarya.test',
                'status' => $i === 7 ? UserStatus::Pending : UserStatus::Verified,
                'created_at' => now()->subDays(55 - $i * 6),
            ]);
            $umkms[] = UmkmProfile::factory()->create([
                'user_id' => $u->id, 'business_name' => $biz, 'business_type_id' => $bt[$type],
                'region_id' => $reg[$region], 'description' => $desc,
            ]);
        }

        // ---------- Talenta (campuran 3 kategori, seluruh Jabodetabek) ----------
        $talentRows = [
            ['Bima Pratama', 'content-creator', 'kota-bogor'], ['Dina Setiawati', 'content-creator', 'kota-depok'],
            ['Rizky Ramadhan', 'content-creator', 'dki-jakarta'], ['Nabila Putri', 'content-creator', 'kabupaten-bogor'],
            ['Fajar Nugroho', 'content-creator', 'kota-bekasi'],
            ['Alya Rahma', 'desain-grafis', 'kota-bogor'], ['Reza Mahendra', 'desain-grafis', 'kota-tangerang'],
            ['Salsa Maharani', 'desain-grafis', 'kota-depok'], ['Yoga Aditya', 'desain-grafis', 'kabupaten-bogor'],
            ['Intan Permata', 'desain-grafis', 'dki-jakarta'],
            ['Andi Pratama', 'video-editor', 'kota-bogor'], ['Kevin Wijaya', 'video-editor', 'kota-tangerang-selatan'],
            ['Laras Ayu', 'video-editor', 'kabupaten-bekasi'], ['Gilang Saputra', 'video-editor', 'kota-bogor'],
            ['Tiara Kusuma', 'video-editor', 'dki-jakarta'],
        ];
        $skills = [
            'content-creator' => ['Copywriting', 'CapCut', 'Instagram Reels', 'TikTok'],
            'desain-grafis' => ['Canva', 'Adobe Illustrator', 'Figma', 'Desain Kemasan'],
            'video-editor' => ['Adobe Premiere', 'CapCut', 'After Effects', 'Motion Graphic'],
        ];
        $talents = [];
        foreach ($talentRows as $i => [$name, $c, $region]) {
            $u = User::factory()->talent()->create([
                'name' => $name, 'email' => 'talenta'.($i + 1).'@sambungkarya.test',
                'status' => $i === 14 ? UserStatus::Pending : UserStatus::Verified,
                'created_at' => now()->subDays(56 - $i * 3),
            ]);
            $t = TalentProfile::factory()->create([
                'user_id' => $u->id, 'username' => Str::slug($name), 'display_name' => $name,
                'tagline' => match ($c) {
                    'content-creator' => 'Konten yang bikin usahamu dilirik',
                    'desain-grafis' => 'Desain rapi, kuat, dan mudah diingat',
                    default => 'Video singkat yang menjual',
                },
                'bio' => "Saya $name, kreator di bidang ".Category::find($cat[$c])->name.'. Terbiasa bekerja dengan UMKM lokal dan menyesuaikan gaya dengan karakter usaha.',
                'category_id' => $cat[$c], 'region_id' => $reg[$region], 'skills' => $skills[$c],
            ]);
            for ($k = 1; $k <= 3; $k++) {
                $item = PortfolioItem::create([
                    'talent_profile_id' => $t->id, 'category_id' => $cat[$c], 'sort_order' => $k,
                    'title' => ['Kampanye Kopi Pagi', 'Kemasan Sambal Rumahan', 'Motif Batik Modern', 'Katalog Anyaman', 'Video Promo Roti', 'Branding Toko Tani'][($i + $k) % 6],
                    'description' => 'Karya untuk usaha lokal dengan fokus pada identitas yang hangat dan mudah dikenali.',
                    'year' => 2025 - ($k % 2), 'client_name' => $k === 1 ? $umkmRows[($i) % 8][0] : null,
                ]);
                PortfolioMedia::create([
                    'portfolio_item_id' => $item->id, 'type' => 'image', 'sort_order' => 1,
                    'path_or_url' => 'images/seed/portfolio-'.((($i + $k) % 8) + 1).'.svg',
                ]);
            }
            BankAccount::create([
                'talent_profile_id' => $t->id, 'provider' => ['BCA', 'BRI', 'GoPay', 'DANA'][$i % 4],
                'account_name' => $name, 'account_number' => '0'.mt_rand(100000000, 999999999), 'is_default' => true,
            ]);
            $talents[$c][] = $t;
        }

        // ---------- Proyek (±20, status beragam) ----------
        $titles = [
            'content-creator' => ['Konten Reels Promo Roti Lebaran', 'Paket Konten Instagram Sebulan', 'Caption dan Jadwal Posting Kopi', 'Konten TikTok Sambal Botolan'],
            'desain-grafis' => ['Desain Logo untuk Kopi Kita', 'Label Kemasan Sambal Baru', 'Katalog Batik Koleksi Terbaru', 'Banner dan Poster Promo Akhir Tahun', 'Desain Kemasan Tas Anyaman'],
            'video-editor' => ['Edit Video Profil Usaha 60 Detik', 'Video Iklan Pendek Roti Lestari', 'Edit Video Proses Pembuatan Batik', 'Reels Tur Kebun Sayur'],
        ];
        $plan = array_merge(
            array_fill(0, 8, 'published'), array_fill(0, 4, 'in_progress'), array_fill(0, 4, 'completed'),
            ['draft', 'closed', 'closed', 'cancelled']
        );
        $cats = array_keys($titles);
        $collabCycle = [CollaborationStatus::AwaitingPayment, CollaborationStatus::Active, CollaborationStatus::Submitted, CollaborationStatus::RevisionRequested];
        $cc = 0;

        foreach ($plan as $i => $status) {
            $c = $cats[$i % 3];
            $umkm = $umkms[$i % 7]; // UMKM ke-8 masih pending
            $needed = ($i % 3) + 1;
            $created = now()->subDays(52 - $i * 2);
            $project = Project::create([
                'umkm_profile_id' => $umkm->id, 'category_id' => $cat[$c], 'region_id' => $umkm->region_id,
                'title' => $titles[$c][intdiv($i, 3) % count($titles[$c])],
                'slug' => Str::slug($titles[$c][intdiv($i, 3) % count($titles[$c])]).'-'.($i + 1),
                'description' => "Kami butuh bantuan kreator untuk usaha kami di Bogor. Mohon sertakan contoh karya yang pernah dibuat dan gambaran singkat pendekatan Anda.\n\nTarget: meningkatkan kunjungan dan penjualan dari media sosial.",
                'expected_output' => 'File akhir siap pakai dan satu kali revisi kecil sesuai masukan.',
                'talent_needed' => $needed, 'budget_per_talent' => [75000, 150000, 250000, 500000, 100000, 350000][$i % 6],
                'work_mode' => [WorkMode::Remote, WorkMode::Hybrid, WorkMode::Onsite][$i % 3],
                'apply_until' => $status === 'published' ? now()->addDays(5 + $i) : now()->subDays(20 - $i),
                'deadline' => $status === 'published' ? now()->addDays(20 + $i) : now()->subDays(3),
                'created_at' => $created, 'updated_at' => $created,
            ]);
            $project->forceFill([
                'status' => ProjectStatus::from($status),
                'published_at' => $status === 'draft' ? null : $created,
            ])->save();
            if ($status === 'draft') {
                continue;
            }

            $pool = $talents[$c];
            shuffle($pool);
            $acceptedCount = in_array($status, ['in_progress', 'completed'], true) ? min($needed, 2) : 0;

            foreach (array_slice($pool, 0, 3 + ($i % 2)) as $n => $t) {
                $isAccepted = $n < $acceptedCount;
                $app = Application::create([
                    'project_id' => $project->id, 'talent_profile_id' => $t->id,
                    'message' => 'Halo, saya tertarik mengerjakan proyek ini. Saya sudah beberapa kali membantu usaha lokal dan siap menyesuaikan dengan kebutuhan Bapak/Ibu.',
                    'status' => $isAccepted ? ApplicationStatus::Accepted : ($n === 2 ? ApplicationStatus::Shortlisted : ApplicationStatus::Submitted),
                    'created_at' => $created->copy()->addDays(1 + $n),
                ]);
                $app->portfolioItems()->attach($t->portfolioItems()->take(2)->pluck('id'));
                if (! $isAccepted) {
                    continue;
                }

                $split = Money::split($project->budget_per_talent, 5);
                $cs = $status === 'completed' ? CollaborationStatus::Completed : $collabCycle[$cc++ % 4];
                $collab = Collaboration::create([
                    'project_id' => $project->id, 'application_id' => $app->id, 'talent_profile_id' => $t->id,
                    'status' => $cs, 'amount' => $split['amount'], 'platform_fee' => $split['fee'], 'talent_net' => $split['net'],
                    'revision_count' => $cs === CollaborationStatus::RevisionRequested ? 1 : 0,
                    'payment_due_at' => $created->copy()->addDays(3),
                    'submitted_at' => in_array($cs, [CollaborationStatus::Submitted, CollaborationStatus::RevisionRequested, CollaborationStatus::Completed], true) ? $created->copy()->addDays(10) : null,
                    'completed_at' => $cs === CollaborationStatus::Completed ? $created->copy()->addDays(14) : null,
                    'created_at' => $created->copy()->addDays(4), 'updated_at' => $created->copy()->addDays(10),
                ]);
                $paid = $cs !== CollaborationStatus::AwaitingPayment;
                $shortCollabId = Str::upper(substr(str_replace('-', '', (string) $collab->id), -6));
                Payment::create([
                    'collaboration_id' => $collab->id, 'order_id' => 'SK-'.$shortCollabId.'-'.strtoupper(Str::random(6)),
                    'invoice_no' => 'INV-'.now()->format('Y').'-'.$shortCollabId.'-'.strtoupper(Str::random(3)),
                    'amount' => $split['amount'], 'platform_fee' => $split['fee'], 'talent_net' => $split['net'],
                    'gross_amount' => $split['amount'],
                    'status' => $paid ? PaymentStatus::Paid : PaymentStatus::Pending,
                    'payment_type' => $paid ? ['bank_transfer', 'gopay', 'qris'][$cc % 3] : null,
                    'midtrans_txn_id' => $paid ? 'sandbox-'.Str::uuid() : null,
                    'paid_at' => $paid ? $created->copy()->addDays(5) : null,
                    'created_at' => $created->copy()->addDays(4),
                ]);
                if ($cs !== CollaborationStatus::AwaitingPayment && $cs !== CollaborationStatus::Active) {
                    Submission::create([
                        'collaboration_id' => $collab->id, 'round' => 1,
                        'note' => 'Hasil kerja sudah saya kirim. Silakan dicek, kabari bila ada yang perlu disesuaikan.',
                        'link_url' => 'https://drive.google.com/drive/folders/contoh-'.strtolower($shortCollabId),
                    ]);
                }
                if ($cs === CollaborationStatus::Completed) {
                    Payout::create([
                        'collaboration_id' => $collab->id, 'talent_profile_id' => $t->id,
                        'bank_account_id' => $t->defaultBankAccount()->value('id'), 'amount' => $split['net'],
                        'status' => $n === 0 ? PayoutStatus::Transferred : PayoutStatus::Queued,
                        'processed_at' => $n === 0 ? $created->copy()->addDays(16) : null,
                    ]);
                    Review::create([
                        'collaboration_id' => $collab->id, 'reviewer_id' => $umkm->user_id, 'reviewee_id' => $t->user_id,
                        'rating' => $n === 0 ? 5 : 4,
                        'body' => ['Hasilnya rapi dan sesuai bayangan. Komunikasinya enak, pasti kerja sama lagi.', 'Cepat tanggap dan mau menyesuaikan. Terima kasih banyak.'][$n % 2],
                        'created_at' => $created->copy()->addDays(15),
                    ]);
                }
                ActivityLog::record('collaboration.created', $collab, $umkm->user_id, null, $cs->value);
            }
            $project->forceFill(['accepted_count' => $acceptedCount])->save();
        }

        // satu laporan masalah contoh untuk antrean moderasi
        if ($collab = Collaboration::where('status', CollaborationStatus::RevisionRequested->value)->first()) {
            IssueReport::create([
                'collaboration_id' => $collab->id, 'reporter_id' => $collab->project->umkmProfile->user_id,
                'reason' => 'Talenta belum membalas pesan', 'detail' => 'Sudah 3 hari belum ada kabar setelah permintaan revisi.',
            ]);
        }

        ActivityLog::record('demo.seeded', null, User::role(UserRole::SuperAdmin)->value('id'));
    }
}
