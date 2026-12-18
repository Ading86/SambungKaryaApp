<?php

namespace App\Http\Controllers;

use App\Models\ProjectAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ProjectAttachmentController extends Controller
{
    /** Lampiran ada di disk privat; hanya pemilik proyek, admin, atau talenta (proyek dibuka) yang boleh mengunduh. */
    public function show(ProjectAttachment $attachment)
    {
        Gate::authorize('viewAttachment', [$attachment->project, $attachment]);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
