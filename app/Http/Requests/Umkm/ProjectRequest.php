<?php

namespace App\Http\Requests\Umkm;

use App\Enums\WorkMode;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isUmkm() && $this->user()->umkmProfile);
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $locked = $project instanceof Project && $project->isBudgetLocked();
        $min = Setting::int('min_budget_per_talent', 50000);
        $max = Setting::int('max_budget_per_talent', 1000000);
        $step = Setting::int('budget_step', 5000);

        $rules = [
            'action' => ['required', 'in:draft,publish'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:30', 'max:5000'],
            'expected_output' => ['required', 'string', 'max:1500'],
            'work_mode' => ['required', Rule::enum(WorkMode::class)],
            // Wilayah proyek hanya Kota/Kab. Bogor (is_umkm_area), divalidasi di server.
            'region_id' => ['required', Rule::exists('regions', 'id')->where('is_umkm_area', true)->where('is_active', true)],
            'apply_until' => ['required', 'date', 'after_or_equal:today'],
            'deadline' => ['required', 'date', 'after_or_equal:apply_until'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];

        if (! $locked) {
            $rules['talent_needed'] = ['required', 'integer', 'min:1', 'max:20'];
            $rules['budget_per_talent'] = ['required', 'integer', "min:$min", "max:$max", "multiple_of:$step"];
        }

        return $rules;
    }

    public function messages(): array
    {
        $min = rupiah(Setting::int('min_budget_per_talent', 50000));
        $max = rupiah(Setting::int('max_budget_per_talent', 1000000));
        $step = rupiah(Setting::int('budget_step', 5000));

        return [
            'budget_per_talent.min' => "Anggaran minimal $min per talenta.",
            'budget_per_talent.max' => "Anggaran maksimal $max per talenta.",
            'budget_per_talent.multiple_of' => "Anggaran harus kelipatan $step.",
            'region_id.exists' => 'Pilih Kota Bogor atau Kabupaten Bogor.',
            'attachments.*.mimes' => 'Lampiran harus berupa PDF, gambar, atau dokumen Word.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
            'deadline.after_or_equal' => 'Batas pengerjaan tidak boleh sebelum batas lamaran.',
        ];
    }

    public function attributes(): array
    {
        return ['category_id' => 'kategori', 'title' => 'judul', 'description' => 'deskripsi', 'expected_output' => 'hasil yang diharapkan',
            'work_mode' => 'mode kerja', 'region_id' => 'lokasi', 'apply_until' => 'batas lamaran', 'deadline' => 'batas pengerjaan',
            'talent_needed' => 'jumlah talenta', 'budget_per_talent' => 'anggaran per talenta', 'attachments' => 'lampiran'];
    }
}
