<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Category;
use App\Models\Collaboration;
use App\Models\IssueReport;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Project;
use App\Models\Region;
use App\Models\Review;
use App\Models\User;
use App\Services\TabularExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditTrailController extends Controller
{
    public const MODULES = [
        'akun' => 'Akun & Verifikasi',
        'proyek' => 'Proyek',
        'lamaran' => 'Lamaran',
        'kolaborasi' => 'Kolaborasi',
        'keuangan' => 'Keuangan & Payout',
        'moderasi' => 'Ulasan & Laporan',
        'pengaturan' => 'Pengaturan & Wilayah',
    ];

    public function index(Request $request)
    {
        $logs = $this->filteredQuery($request)
            ->with(['actor', 'subject'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $logs->getCollection()->transform(function (ActivityLog $log) {
            $log->setAttribute('presented', self::present($log));

            return $log;
        });

        $stats = [
            'total' => ActivityLog::count(),
            'today' => ActivityLog::whereDate('created_at', today())->count(),
            'admin' => ActivityLog::where(function ($q) {
                $q->whereHas('actor', fn ($a) => $a->where('role', UserRole::SuperAdmin->value))
                    ->orWhere('action', 'like', 'admin.%')
                    ->orWhere('action', 'like', 'settings.%')
                    ->orWhere('action', 'like', 'region.%')
                    ->orWhere('action', 'like', 'user.%');
            })->count(),
            'finance' => ActivityLog::where(fn ($q) => $q->where('action', 'like', 'payment.%')->orWhere('action', 'like', 'payout.%'))->count(),
        ];

        $actors = User::query()
            ->whereIn('id', ActivityLog::whereNotNull('actor_id')->distinct()->pluck('actor_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('admin.audit.index', [
            'logs' => $logs,
            'stats' => $stats,
            'modules' => self::MODULES,
            'actors' => $actors,
        ]);
    }

    public function export(Request $request, TabularExportService $exporter): Response
    {
        $rows = $this->filteredQuery($request)
            ->with(['actor', 'subject'])
            ->latest('created_at')
            ->latest('id')
            ->limit(5000)
            ->get()
            ->map(function (ActivityLog $log) {
                $info = self::present($log);

                return [
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $log->actor?->name ?? 'Sistem',
                    $log->actor?->role?->label() ?? 'Otomatis',
                    $info['module'],
                    $info['label'],
                    $log->action,
                    $info['subject_label'],
                    $log->from_status ?? '',
                    $log->to_status ?? '',
                    $log->meta ? json_encode($log->meta, JSON_UNESCAPED_UNICODE) : '',
                ];
            });

        return $exporter->download(
            'Audit Trail Platform',
            'sambungkarya-audit-trail',
            ['Waktu', 'Aktor', 'Peran', 'Modul', 'Aktivitas', 'Kode Aksi', 'Subjek', 'Status Awal', 'Status Baru', 'Metadata'],
            $rows,
            (string) $request->query('format', 'csv'),
        );
    }

    private function filteredQuery(Request $request): Builder
    {
        $q = trim((string) $request->query('q'));
        $modul = (string) $request->query('modul');
        $actor = (string) $request->query('actor');
        $from = (string) $request->query('dari');
        $to = (string) $request->query('sampai');

        return ActivityLog::query()
            ->when($q !== '', function (Builder $w) use ($q) {
                $w->where(function (Builder $x) use ($q) {
                    $x->where('action', 'like', "%$q%")
                        ->orWhere('subject_type', 'like', "%$q%")
                        ->orWhere('from_status', 'like', "%$q%")
                        ->orWhere('to_status', 'like', "%$q%")
                        ->orWhere('meta', 'like', "%$q%")
                        ->orWhereHas('actor', fn ($a) => $a->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"));
                });
            })
            ->when($modul !== '', function (Builder $w) use ($modul) {
                match ($modul) {
                    'akun' => $w->where(fn ($x) => $x->where('action', 'like', 'user.%')->orWhere('action', 'like', 'admin.account.%')->orWhere('action', 'email_verified_otp')),
                    'proyek' => $w->where('action', 'like', 'project.%'),
                    'lamaran' => $w->where('action', 'like', 'application.%'),
                    'kolaborasi' => $w->where('action', 'like', 'collaboration.%'),
                    'keuangan' => $w->where(fn ($x) => $x->where('action', 'like', 'payment.%')->orWhere('action', 'like', 'payout.%')),
                    'moderasi' => $w->where(fn ($x) => $x->where('action', 'like', 'issue.%')->orWhere('action', 'like', 'review.%')),
                    'pengaturan' => $w->where(fn ($x) => $x->where('action', 'like', 'settings.%')->orWhere('action', 'like', 'region.%')),
                    default => null,
                };
            })
            ->when($actor === 'system', fn (Builder $w) => $w->whereNull('actor_id'))
            ->when($actor !== '' && $actor !== 'system', fn (Builder $w) => $w->where('actor_id', $actor))
            ->when($from !== '', fn (Builder $w) => $w->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn (Builder $w) => $w->whereDate('created_at', '<=', $to));
    }

    /** Ubah baris ActivityLog menjadi label, modul, tone badge, dan tautan subjek yang mudah dibaca admin. */
    public static function present(ActivityLog $log): array
    {
        $action = $log->action;

        $map = [
            'user.verified' => ['Akun disetujui admin', 'Akun & Verifikasi', 'success'],
            'user.rejected' => ['Akun ditolak admin', 'Akun & Verifikasi', 'danger'],
            'user.suspended' => ['Akun dinonaktifkan', 'Akun & Verifikasi', 'danger'],
            'email_verified_otp' => ['Email diverifikasi (OTP)', 'Akun & Verifikasi', 'success'],
            'admin.account.created' => ['Akun dibuat oleh admin', 'Akun & Verifikasi', 'info'],
            'admin.account.updated' => ['Data akun diperbarui admin', 'Akun & Verifikasi', 'info'],
            'admin.account.deleted' => ['Akun dihapus oleh admin', 'Akun & Verifikasi', 'danger'],
            'admin.creator.warned' => ['Peringatan email dikirim ke kreator', 'Akun & Verifikasi', 'warning'],

            'project.created' => ['Draf proyek dibuat', 'Proyek', 'neutral'],
            'project.updated' => ['Proyek diperbarui', 'Proyek', 'info'],
            'project.published' => ['Proyek diterbitkan', 'Proyek', 'success'],
            'project.in_progress' => ['Proyek mulai dikerjakan', 'Proyek', 'info'],
            'project.completed' => ['Proyek selesai', 'Proyek', 'success'],
            'project.closed' => ['Proyek ditutup', 'Proyek', 'warning'],
            'project.cancelled' => ['Proyek dibatalkan', 'Proyek', 'danger'],
            'project.hidden' => ['Proyek disembunyikan admin', 'Proyek', 'warning'],
            'project.unhidden' => ['Proyek ditampilkan kembali', 'Proyek', 'success'],

            'application.submitted' => ['Lamaran dikirim', 'Lamaran', 'info'],
            'application.shortlisted' => ['Pelamar masuk shortlist', 'Lamaran', 'info'],
            'application.accepted' => ['Pelamar diterima', 'Lamaran', 'success'],
            'application.rejected' => ['Pelamar ditolak', 'Lamaran', 'danger'],
            'application.withdrawn' => ['Lamaran ditarik talenta', 'Lamaran', 'neutral'],

            'collaboration.active' => ['Kolaborasi dimulai', 'Kolaborasi', 'success'],
            'collaboration.submitted' => ['Hasil kerja dikirim', 'Kolaborasi', 'info'],
            'collaboration.revision_requested' => ['Revisi hasil diminta', 'Kolaborasi', 'warning'],
            'collaboration.completed' => ['Kolaborasi selesai', 'Kolaborasi', 'success'],
            'collaboration.cancelled' => ['Kolaborasi dibatalkan', 'Kolaborasi', 'danger'],

            'payment.created' => ['Tagihan Midtrans dibuat', 'Keuangan & Payout', 'info'],
            'payment.paid' => ['Pembayaran Midtrans lunas', 'Keuangan & Payout', 'success'],
            'payment.expired' => ['Pembayaran kedaluwarsa', 'Keuangan & Payout', 'warning'],
            'payment.failed' => ['Pembayaran gagal', 'Keuangan & Payout', 'danger'],
            'payment.cancelled' => ['Pembayaran dibatalkan', 'Keuangan & Payout', 'danger'],
            'payment.refunded' => ['Pembayaran direfund admin', 'Keuangan & Payout', 'warning'],
            'payout.queued' => ['Payout masuk antrean', 'Keuangan & Payout', 'info'],
            'payout.transferred' => ['Payout ditransfer admin', 'Keuangan & Payout', 'success'],

            'issue.reported' => ['Laporan masalah dibuat', 'Ulasan & Laporan', 'warning'],
            'issue.reviewing' => ['Laporan ditandai ditinjau', 'Ulasan & Laporan', 'info'],
            'issue.resolved' => ['Laporan diselesaikan admin', 'Ulasan & Laporan', 'success'],
            'review.hidden' => ['Ulasan disembunyikan admin', 'Ulasan & Laporan', 'warning'],
            'review.shown' => ['Ulasan ditampilkan admin', 'Ulasan & Laporan', 'success'],

            'settings.updated' => ['Pengaturan platform diubah', 'Pengaturan & Wilayah', 'info'],
            'settings.category_updated' => ['Kategori layanan diperbarui', 'Pengaturan & Wilayah', 'info'],
            'settings.service_areas' => ['Wilayah layanan UMKM diubah', 'Pengaturan & Wilayah', 'info'],
            'region.created' => ['Wilayah baru ditambahkan', 'Pengaturan & Wilayah', 'success'],
            'region.updated' => ['Data wilayah diperbarui', 'Pengaturan & Wilayah', 'info'],
            'region.deleted' => ['Wilayah dihapus', 'Pengaturan & Wilayah', 'danger'],
        ];

        [$label, $module, $tone] = $map[$action] ?? [$action, 'Sistem', 'neutral'];
        [$subjectLabel, $subjectUrl] = self::resolveSubject($log);

        return [
            'label' => $label,
            'module' => $module,
            'tone' => $tone,
            'subject_label' => $subjectLabel,
            'subject_url' => $subjectUrl,
        ];
    }

    private static function resolveSubject(ActivityLog $log): array
    {
        $s = $log->subject;
        $id = $log->subject_id;

        if ($s instanceof User) {
            $route = $s->isUmkm() ? route('admin.umkm.show', $s) : ($s->isTalent() ? route('admin.creators.show', $s) : null);

            return ['Pengguna: '.$s->displayName(), $route];
        }

        if ($s instanceof Project) {
            return ['Proyek: '.$s->title, route('admin.projects.show', $s)];
        }

        if ($s instanceof Application) {
            return ['Lamaran #'.$s->id, $s->project_id ? route('admin.projects.show', $s->project_id) : null];
        }

        if ($s instanceof Collaboration) {
            return ['Kolaborasi #'.$s->id, $s->project_id ? route('admin.projects.show', $s->project_id) : null];
        }

        if ($s instanceof Payment) {
            return ['Invoice: '.$s->invoice_no, route('admin.finance.index', ['tab' => 'transaksi'])];
        }

        if ($s instanceof Payout) {
            return ['Payout #'.$s->id, route('admin.finance.index', ['tab' => 'payout'])];
        }

        if ($s instanceof IssueReport) {
            return ['Laporan #'.$s->id.': '.$s->reason, route('admin.reviews.index', ['tab' => 'laporan'])];
        }

        if ($s instanceof Review) {
            return ['Ulasan #'.$s->id, route('admin.reviews.index', ['tab' => 'ulasan'])];
        }

        if ($s instanceof Category) {
            return ['Kategori: '.$s->name, route('admin.settings.index')];
        }

        if ($s instanceof Region) {
            return ['Wilayah: '.$s->name, route('admin.regions.index')];
        }

        if ($log->subject_type) {
            return [class_basename($log->subject_type).' #'.$id, null];
        }

        if (str_starts_with($log->action, 'settings.')) {
            return ['Konfigurasi Platform', route('admin.settings.index')];
        }

        return ['—', null];
    }
}
