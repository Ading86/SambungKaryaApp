<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Collaboration;
use App\Models\IssueReport;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Review;
use App\Models\TalentProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Semua angka dashboard Super Admin dihitung dari database. */
class StatsService
{
    public function __construct(private int $days = 7) {}

    public static function for(int $days): self
    {
        return new self(in_array($days, [7, 30, 90], true) ? $days : 7);
    }

    public function days(): int { return $this->days; }

    /** @return array<int,int> hitungan harian untuk $n hari terakhir */
    private function daily($query, string $col = 'created_at', int $n = 14): array
    {
        $start = CarbonImmutable::today()->subDays($n - 1);
        $rows = (clone $query)->where($col, '>=', $start)
            ->selectRaw("DATE($col) d, COUNT(*) c")->groupBy('d')->pluck('c', 'd');

        return collect(range(0, $n - 1))->map(fn ($i) => (int) ($rows[$start->addDays($i)->toDateString()] ?? 0))->all();
    }

    private function growth($query, string $col = 'created_at'): float
    {
        $now = CarbonImmutable::now();
        $cur = (clone $query)->where($col, '>=', $now->subDays($this->days))->count();
        $prev = (clone $query)->whereBetween($col, [$now->subDays($this->days * 2), $now->subDays($this->days)])->count();

        return $prev === 0 ? ($cur > 0 ? 100.0 : 0.0) : round(($cur - $prev) / $prev * 100, 1);
    }

    public function cards(): array
    {
        $users = User::query()->where('role', '!=', UserRole::SuperAdmin->value);
        $umkm = User::query()->where('role', UserRole::Umkm->value);
        $talent = User::query()->where('role', UserRole::Talent->value);
        $done = Project::query()->where('status', ProjectStatus::Completed->value);

        return [
            ['key' => 'users', 'label' => 'Total Pengguna', 'icon' => 'users', 'tone' => 'forest', 'value' => $users->count(), 'spark' => $this->daily($users), 'growth' => $this->growth($users)],
            ['key' => 'umkm', 'label' => 'UMKM Terdaftar', 'icon' => 'store', 'tone' => 'accent', 'value' => $umkm->count(), 'spark' => $this->daily($umkm), 'growth' => $this->growth($umkm)],
            ['key' => 'talent', 'label' => 'Kreator Terdaftar', 'icon' => 'user-round', 'tone' => 'forest', 'value' => $talent->count(), 'spark' => $this->daily($talent), 'growth' => $this->growth($talent)],
            ['key' => 'done', 'label' => 'Proyek Selesai', 'icon' => 'circle-check', 'tone' => 'leaf', 'value' => $done->count(), 'spark' => $this->daily($done, 'updated_at'), 'growth' => $this->growth($done, 'updated_at')],
        ];
    }

    /** Dataset tren untuk 3 tab: pengguna, proyek, kolaborasi. */
    public function trend(): array
    {
        $start = CarbonImmutable::today()->subDays($this->days - 1);
        $dates = collect(range(0, $this->days - 1))->map(fn ($i) => $start->addDays($i));
        $labels = $dates->map(fn ($d) => $d->translatedFormat('D').'|'.$d->translatedFormat('j M'))->all();
        $key = fn ($d) => $d->toDateString();

        $cumulative = function (UserRole $role) use ($start, $dates, $key) {
            $base = User::where('role', $role->value)->where('created_at', '<', $start)->count();
            $rows = User::where('role', $role->value)->where('created_at', '>=', $start)
                ->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');
            $run = $base;

            return $dates->map(fn ($d) => $run += (int) ($rows[$key($d)] ?? 0))->all();
        };
        $perDay = function ($model, string $col, ?array $where = null) use ($start, $dates, $key) {
            $q = $model::query()->where($col, '>=', $start);
            if ($where) {
                $q->where(...$where);
            }
            $rows = $q->selectRaw("DATE($col) d, COUNT(*) c")->groupBy('d')->pluck('c', 'd');

            return $dates->map(fn ($d) => (int) ($rows[$key($d)] ?? 0))->all();
        };

        return [
            'labels' => $labels,
            'sets' => [
                'pengguna' => [['name' => 'UMKM', 'color' => 'forest', 'data' => $cumulative(UserRole::Umkm)], ['name' => 'Kreator', 'color' => 'accent', 'data' => $cumulative(UserRole::Talent)]],
                'proyek' => [['name' => 'Dibuka', 'color' => 'forest', 'data' => $perDay(Project::class, 'created_at')], ['name' => 'Selesai', 'color' => 'accent', 'data' => $perDay(Project::class, 'updated_at', ['status', ProjectStatus::Completed->value])]],
                'kolaborasi' => [['name' => 'Dimulai', 'color' => 'forest', 'data' => $perDay(Collaboration::class, 'created_at')], ['name' => 'Selesai', 'color' => 'accent', 'data' => $perDay(Collaboration::class, 'completed_at')]],
            ],
        ];
    }

    /** Sebaran UMKM: Kota vs Kabupaten Bogor. */
    public function umkmDistribution(): array
    {
        return UmkmProfile::query()->join('regions', 'regions.id', '=', 'umkm_profiles.region_id')
            ->selectRaw('regions.name as name, COUNT(*) as total')->groupBy('regions.name')->orderByDesc('total')
            ->get()->map(fn ($r) => ['name' => $r->name, 'value' => (int) $r->total])->all();
    }

    /** Asal kreator per wilayah Jabodetabek (maks 3 teratas + Lainnya agar ringkas). */
    public function talentOrigins(): array
    {
        $rows = TalentProfile::query()->join('regions', 'regions.id', '=', 'talent_profiles.region_id')
            ->selectRaw('regions.name as name, COUNT(*) as total')->groupBy('regions.name')->orderByDesc('total')
            ->get()->map(fn ($r) => ['name' => $r->name, 'value' => (int) $r->total]);

        if ($rows->count() <= 4) {
            return $rows->all();
        }

        $top = $rows->take(3);
        $other = $rows->slice(3)->sum('value');

        return $top->push(['name' => 'Lainnya', 'value' => (int) $other])->values()->all();
    }

    /** Ringkasan distribusi pengguna (UMKM + Kreator) per kelompok wilayah. */
    public function userRegionSummary(): array
    {
        $bogorUmkm = UmkmProfile::query()->join('regions', 'regions.id', '=', 'umkm_profiles.region_id')
            ->where('regions.is_umkm_area', true)->count();
        $bogorTalent = TalentProfile::query()->join('regions', 'regions.id', '=', 'talent_profiles.region_id')
            ->where('regions.is_umkm_area', true)->count();
        $jabodetabek = TalentProfile::query()->join('regions', 'regions.id', '=', 'talent_profiles.region_id')
            ->where('regions.is_umkm_area', false)->count();
        $otherUmkm = UmkmProfile::query()->join('regions', 'regions.id', '=', 'umkm_profiles.region_id')
            ->where('regions.is_umkm_area', false)->count();

        return collect([
            ['name' => 'Bogor Raya', 'value' => $bogorUmkm + $bogorTalent],
            ['name' => 'Jabodetabek', 'value' => $jabodetabek],
            ['name' => 'Lainnya', 'value' => $otherUmkm],
        ])->filter(fn ($r) => $r['value'] > 0)->values()->all();
    }

    public function revenue(): array
    {
        $paid = Payment::where('status', PaymentStatus::Paid->value);

        return [
            'total' => (int) (clone $paid)->sum('platform_fee'),
            'period' => (int) (clone $paid)->where('paid_at', '>=', now()->subDays($this->days))->sum('platform_fee'),
            'gross' => (int) (clone $paid)->sum('gross_amount'),
        ];
    }

    public function pendingVerification(int $limit = 4)
    {
        return User::query()->where('status', UserStatus::Pending->value)->where('role', '!=', UserRole::SuperAdmin->value)
            ->with(['umkmProfile.businessType', 'talentProfile.category'])->latest()->limit($limit)->get();
    }

    public function pendingVerificationCount(): int
    {
        return User::where('status', UserStatus::Pending->value)->where('role', '!=', UserRole::SuperAdmin->value)->count();
    }

    public function openReports(int $limit = 4)
    {
        return IssueReport::query()
            ->whereIn('status', ['open', 'reviewing'])
            ->with([
                'collaboration.project.umkmProfile.businessType',
                'collaboration.project.umkmProfile.user',
                'collaboration.talentProfile.category',
                'collaboration.talentProfile.user',
                'collaboration.submissions',
                'collaboration.payment',
                'reporter.umkmProfile',
                'reporter.talentProfile',
            ])
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'reviewing' THEN 1 ELSE 2 END")
            ->latest()
            ->limit($limit)
            ->get();
    }

    /** Aktivitas terbaru: gabungan pendaftaran, proyek, laporan kendala, dan ulasan. */
    public function activities(int $limit = 5): array
    {
        $items = collect();
        User::where('role', '!=', UserRole::SuperAdmin->value)->with(['umkmProfile', 'talentProfile'])->latest()->limit(4)->get()
            ->each(fn ($u) => $items->push([
                'at' => $u->created_at, 'icon' => $u->isUmkm() ? 'store' : 'user-round', 'tone' => 'mint',
                'text' => $u->isUmkm()
                    ? 'UMKM '.($u->umkmProfile?->business_name ?? $u->name).' telah mendaftar'.($u->status === UserStatus::Pending ? ' dan menunggu verifikasi' : '')
                    : 'Kreator '.($u->talentProfile?->display_name ?? $u->name).' bergabung'.($u->status === UserStatus::Pending ? ' dan menunggu verifikasi' : ''),
            ]));
        Project::with('umkmProfile')->latest()->limit(4)->get()
            ->each(fn ($p) => $items->push([
                'at' => $p->created_at, 'icon' => 'briefcase', 'tone' => 'accent',
                'text' => 'Proyek '.$p->title.' '.($p->status === ProjectStatus::Closed ? 'telah ditutup' : 'dari '.$p->umkmProfile?->business_name),
            ]));
        IssueReport::with([
            'collaboration.project.umkmProfile.user',
            'collaboration.talentProfile.user',
            'reporter.umkmProfile',
            'reporter.talentProfile',
        ])->latest()->limit(3)->get()
            ->each(function ($r) use ($items) {
                $p = $r->parties();
                $items->push([
                    'at' => $r->created_at,
                    'icon' => 'triangle-alert',
                    'tone' => 'accent',
                    'text' => $p['reporter']['role'].' '.$p['reporter']['name'].' melaporkan kendala terkait '.$p['counterparty']['role'].' '.$p['counterparty']['name'].' ('.$r->reason.')',
                ]);
            });
        Review::with('reviewee.talentProfile')->latest()->limit(3)->get()
            ->each(fn ($r) => $items->push([
                'at' => $r->created_at, 'icon' => 'star', 'tone' => 'accent',
                'text' => 'Ulasan baru untuk Kreator '.($r->reviewee?->talentProfile?->display_name ?? '-'),
            ]));

        return $items->sortByDesc('at')->take($limit)->values()->all();
    }
}
