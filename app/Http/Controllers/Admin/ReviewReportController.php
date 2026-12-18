<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\IssueReport;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\PaymentService;
use App\Services\TabularExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ReviewReportController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'laporan');

        return view('admin.reviews.index', [
            'tab' => $tab,
            'reports' => IssueReport::with([
                'collaboration.project.umkmProfile.businessType',
                'collaboration.project.umkmProfile.user',
                'collaboration.talentProfile.category',
                'collaboration.talentProfile.user',
                'collaboration.submissions',
                'collaboration.payment',
                'reporter.umkmProfile',
                'reporter.talentProfile',
                'handler',
            ])->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'reviewing' THEN 1 WHEN 'resolved' THEN 2 ELSE 3 END")->latest()->paginate(10, ['*'], 'r')->withQueryString(),
            'reviews' => Review::with(['reviewer.umkmProfile', 'reviewee.talentProfile'])->latest()->paginate(10, ['*'], 'v')->withQueryString(),
        ]);
    }

    public function toggleReview(Review $review): RedirectResponse
    {
        $review->forceFill(['is_hidden' => ! $review->is_hidden])->save();
        ActivityLog::record($review->is_hidden ? 'review.hidden' : 'review.shown', $review, auth()->id());

        return back()->with('success', $review->is_hidden ? 'Ulasan disembunyikan.' : 'Ulasan ditampilkan.');
    }

    public function resolve(Request $request, IssueReport $report, PaymentService $payments): RedirectResponse
    {
        $d = $request->validate(['note' => ['required', 'string', 'max:1000'], 'outcome' => ['required', 'in:continue,refund']], [], ['note' => 'catatan penyelesaian', 'outcome' => 'keputusan']);

        try {
            if ($d['outcome'] === 'refund') {
                $payment = Payment::where('collaboration_id', $report->collaboration_id)->where('status', PaymentStatus::Paid->value)->latest()->first();
                if (! $payment) {
                    throw ValidationException::withMessages(['outcome' => 'Tidak ada pembayaran lunas untuk direfund.']);
                }
                $payments->refund($payment, $request->user(), $d['note']);
            }
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $from = $report->status;
        $report->forceFill(['status' => 'resolved', 'resolution_note' => $d['note'], 'handled_by' => $request->user()->id])->save();
        ActivityLog::record('issue.resolved', $report, $request->user()->id, $from, 'resolved', ['outcome' => $d['outcome']]);
        $report->reporter->notify(new AppNotification('Laporan Anda ditangani', $d['note'], null, 'circle-check'));

        if ($d['outcome'] === 'continue') {
            $counterpartyUser = $report->reporter->isUmkm()
                ? $report->collaboration->talentProfile?->user
                : $report->collaboration->project?->umkmProfile?->user;
            $counterpartyUser?->notify(new AppNotification(
                'Laporan kolaborasi diselesaikan',
                'Admin memutuskan kolaborasi "'.$report->collaboration->project->title.'" dilanjutkan: '.$d['note'],
                $report->reporter->isUmkm()
                    ? route('talent.jobs.show', $report->collaboration)
                    : route('umkm.collaborations.show', $report->collaboration),
                'info'
            ));
        }

        return back()->with('success', $d['outcome'] === 'refund' ? 'Laporan diselesaikan dan pembayaran direfund.' : 'Laporan diselesaikan.');
    }

    public function review(Request $request, IssueReport $report): RedirectResponse
    {
        if ($report->status === 'open') {
            $report->forceFill(['status' => 'reviewing', 'handled_by' => $request->user()->id])->save();
            ActivityLog::record('issue.reviewing', $report, $request->user()->id, 'open', 'reviewing');
        }

        return back()->with('success', 'Laporan ditandai sedang ditinjau.');
    }

    /** Ekspor tabel (CSV / Excel / PDF): transaksi | laporan | ulasan | pengguna. */
    public function export(Request $request, TabularExportService $exporter): Response
    {
        $type = (string) $request->query('type', 'transaksi');
        $format = (string) $request->query('format', 'csv');
        $kind = (string) $request->query('kind', '');

        [$title, $filenameBase, $headers, $rows] = match ($type) {
            'laporan' => [
                'Laporan Masalah Kolaborasi',
                'sambungkarya-laporan',
                ['Tanggal', 'Proyek', 'Peran Pelapor', 'Pelapor', 'Email Pelapor', 'Peran Pihak Terkait', 'Pihak Terkait', 'Masalah', 'Status'],
                IssueReport::with([
                    'collaboration.project.umkmProfile.user',
                    'collaboration.talentProfile.user',
                    'reporter.umkmProfile',
                    'reporter.talentProfile',
                ])->latest()->get()->map(function ($r) {
                    $p = $r->parties();

                    return [
                        $r->created_at,
                        $r->collaboration->project->title,
                        $p['reporter']['role'],
                        $p['reporter']['name'],
                        $p['reporter']['email'],
                        $p['counterparty']['role'],
                        $p['counterparty']['name'],
                        $r->reason,
                        $r->status,
                    ];
                }),
            ],
            'ulasan' => [
                'Ulasan Kolaborasi',
                'sambungkarya-ulasan',
                ['Tanggal', 'Penilai', 'Talenta', 'Rating', 'Ulasan', 'Disembunyikan'],
                Review::with('reviewer', 'reviewee')->latest()->get()->map(fn ($r) => [
                    $r->created_at,
                    $r->reviewer->name,
                    $r->reviewee->name,
                    $r->rating,
                    $r->body,
                    $r->is_hidden ? 'ya' : 'tidak',
                ]),
            ],
            'pengguna' => [
                match ($kind) {
                    'umkm' => 'Daftar Akun UMKM',
                    'creator' => 'Daftar Akun Kreator',
                    default => 'Daftar Pengguna',
                },
                match ($kind) {
                    'umkm' => 'sambungkarya-umkm',
                    'creator' => 'sambungkarya-kreator',
                    default => 'sambungkarya-pengguna',
                },
                ['Tanggal Daftar', 'Nama', 'Email', 'Peran', 'Status'],
                User::query()
                    ->when($kind === 'umkm', fn ($q) => $q->where('role', UserRole::Umkm->value))
                    ->when($kind === 'creator', fn ($q) => $q->where('role', UserRole::Talent->value))
                    ->latest()->get()->map(fn ($u) => [
                        $u->created_at,
                        $u->displayName(),
                        $u->email,
                        $u->role->label(),
                        $u->status->label(),
                    ]),
            ],
            default => [
                'Transaksi Pembayaran Midtrans',
                'sambungkarya-transaksi',
                ['Tanggal', 'Invoice', 'Proyek', 'Dibayar', 'Fee platform', 'Diterima talenta', 'Status'],
                Payment::with('collaboration.project')->latest()->get()->map(fn ($p) => [
                    $p->created_at,
                    $p->invoice_no,
                    $p->collaboration->project->title,
                    (int) $p->gross_amount,
                    (int) $p->platform_fee,
                    (int) $p->talent_net,
                    $p->status->label(),
                ]),
            ],
        };

        return $exporter->download($title, $filenameBase, $headers, $rows, $format);
    }
}
