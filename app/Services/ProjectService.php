<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    private const FIELDS = ['category_id', 'title', 'description', 'expected_output', 'work_mode', 'region_id',
        'apply_until', 'deadline', 'talent_needed', 'budget_per_talent'];

    /** @param array<int,UploadedFile> $files */
    public function create(UmkmProfile $profile, array $data, array $files = []): Project
    {
        return DB::transaction(function () use ($profile, $data, $files) {
            $project = new Project(Arr::only($data, self::FIELDS));
            $project->umkm_profile_id = $profile->id;
            $project->slug = $this->uniqueSlug($data['title']);
            $project->status = ProjectStatus::Draft;
            $project->accepted_count = 0;
            $project->is_hidden = false;
            $project->save();

            $this->storeAttachments($project, $files);
            ActivityLog::record('project.created', $project, $profile->user_id, null, ProjectStatus::Draft->value);

            return $project;
        });
    }

    public function update(Project $project, array $data, array $files = []): Project
    {
        return DB::transaction(function () use ($project, $data, $files) {
            $fields = Arr::only($data, self::FIELDS);

            // Anggaran & jumlah talenta terkunci setelah ada talenta diterima.
            if ($project->isBudgetLocked()) {
                unset($fields['budget_per_talent'], $fields['talent_needed']);
            }
            if (isset($fields['talent_needed']) && $fields['talent_needed'] < $project->accepted_count) {
                throw ValidationException::withMessages(['talent_needed' => 'Jumlah talenta tidak boleh kurang dari yang sudah diterima.']);
            }

            $project->fill($fields)->save();
            $this->storeAttachments($project, $files);
            ActivityLog::record('project.updated', $project, auth()->id());

            return $project;
        });
    }

    public function publish(Project $project, User $actor): Project
    {
        if (! $actor->canActPublicly()) {
            throw ValidationException::withMessages(['akun' => 'Akun Anda masih menunggu verifikasi admin. Proyek disimpan sebagai draf.']);
        }

        return $this->move($project, ProjectStatus::Published, $actor, ['published_at' => now()]);
    }

    /** UMKM menutup rekrutmen: ada talenta diterima -> mulai dikerjakan; belum ada -> ditutup. */
    public function closeRecruitment(Project $project, ?User $actor = null): Project
    {
        return $project->accepted_count > 0 ? $this->startWork($project, $actor) : $this->move($project, ProjectStatus::Closed, $actor);
    }

    /** Dipanggil saat slot penuh, rekrutmen ditutup, atau apply_until lewat dengan >=1 diterima. */
    public function startWork(Project $project, ?User $actor = null): Project
    {
        $this->move($project, ProjectStatus::InProgress, $actor);

        $project->applications()->whereIn('status', [ApplicationStatus::Submitted->value, ApplicationStatus::Shortlisted->value])
            ->with('talentProfile.user')->get()->each(function ($app) use ($project) {
                $app->update(['status' => ApplicationStatus::Rejected, 'decided_at' => now()]);
                $app->talentProfile->user->notify(new AppNotification(
                    'Lamaran belum terpilih', 'Posisi untuk "'.$project->title.'" sudah terisi. Terima kasih sudah melamar.', route('talent.explore'), 'info'));
            });

        return $project->refresh();
    }

    public function move(Project $project, ProjectStatus $to, ?User $actor = null, array $extra = []): Project
    {
        $from = $project->status ?? ProjectStatus::Draft;
        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages(['status' => "Status proyek tidak bisa diubah dari {$from->label()} ke {$to->label()}."]);
        }

        $project->forceFill(['status' => $to] + $extra)->save();
        ActivityLog::record('project.'.$to->value, $project, $actor?->id ?? auth()->id(), $from->value, $to->value);

        return $project;
    }

    private function storeAttachments(Project $project, array $files): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            // Disk privat (bukan public): diakses lewat controller + policy.
            $path = $file->store('project-attachments/'.$project->id, 'local');
            $project->attachments()->create([
                'path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 150, ''),
                'mime' => $file->getMimeType() ?? 'application/octet-stream', 'size' => $file->getSize(),
            ]);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 60, '')) ?: 'proyek';
        do {
            $slug = $base.'-'.Str::lower(Str::random(5));
        } while (Project::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
