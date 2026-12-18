<?php

namespace App\Http\Requests\Talent;

use App\Rules\UniquePhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dipakai oleh halaman profil dan tiap langkah onboarding (semua aturan 'sometimes'). */
class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isTalent() && $this->user()->talentProfile);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('skills_text')) {
            $this->merge(['skills' => collect(explode(',', (string) $this->input('skills_text')))
                ->map(fn ($s) => trim($s))->filter()->unique()->take(10)->values()->all()]);
        }
    }

    public function rules(): array
    {
        $link = ['nullable', 'url:https,http', 'max:200'];

        return [
            'avatar' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'display_name' => ['sometimes', 'required', 'string', 'max:80'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:120'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:1500'],
            // satu kategori utama dari 3 kategori aktif
            'category_id' => ['sometimes', 'required', Rule::exists('categories', 'id')->where('is_active', true)],
            // talenta boleh memilih semua wilayah seeded
            'region_id' => ['sometimes', 'required', Rule::exists('regions', 'id')->where('is_active', true)],
            'phone' => ['sometimes', 'required', 'string', 'min:9', 'max:13', 'regex:/^[0-9]+$/', new UniquePhone($this->user()?->id)],
            'skills' => ['sometimes', 'array', 'max:10'],
            'skills.*' => ['string', 'max:40'],
            'experience_years' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:50'],
            'availability' => ['sometimes', 'required', Rule::in(['open', 'busy'])],
            'social_links' => ['sometimes', 'array'],
            'social_links.instagram' => $link, 'social_links.tiktok' => $link, 'social_links.behance' => $link,
            'social_links.youtube' => $link, 'social_links.linkedin' => $link, 'social_links.website' => $link,
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor WhatsApp hanya boleh berisi angka.',
            'phone.max' => 'Nomor WhatsApp maksimal 13 digit.',
        ];
    }

    public function attributes(): array
    {
        return ['display_name' => 'nama tampilan', 'tagline' => 'tagline', 'bio' => 'bio', 'category_id' => 'kategori', 'region_id' => 'wilayah', 'phone' => 'nomor WhatsApp',
            'experience_years' => 'pengalaman', 'availability' => 'ketersediaan', 'avatar' => 'foto', 'social_links.*' => 'tautan'];
    }
}
