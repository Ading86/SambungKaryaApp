<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class SubmissionDownloadController extends Controller
{
    /** Hasil kerja ada di disk privat; hanya talenta pemilik, UMKM pemilik proyek, atau admin. */
    public function __invoke(Submission $submission)
    {
        Gate::authorize('downloadSubmission', $submission->collaboration);
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path);
    }
}
