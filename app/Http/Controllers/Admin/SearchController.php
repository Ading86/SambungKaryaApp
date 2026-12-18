<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IssueReport;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        return view('admin.search', [
            'q' => $q,
            'users' => $q === '' ? collect() : User::where('role', '!=', 'super_admin')->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))->limit(8)->get(),
            'projects' => $q === '' ? collect() : Project::with('umkmProfile')->where('title', 'like', $like)->limit(8)->get(),
            'reports' => $q === '' ? collect() : IssueReport::with('collaboration.project')->where('reason', 'like', $like)->limit(8)->get(),
        ]);
    }
}
