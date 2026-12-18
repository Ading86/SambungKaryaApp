<?php

namespace App\Http\Requests\Talent;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isTalent() && $this->user()->talentProfile);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1500'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:'.(now()->year + 1)],
            'client_name' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('is_active', true)],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'video_link' => ['nullable', 'url:https', 'max:300', function ($attr, $value, $fail) {
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                $ok = collect(['youtube.com', 'youtu.be', 'vimeo.com', 'drive.google.com'])->contains(fn ($h) => $host === $h || str_ends_with($host, '.'.$h));
                if (! $ok) {
                    $fail('Tautan video harus dari YouTube, Vimeo, atau Google Drive.');
                }
            }],
            'remove_media' => ['nullable', 'array'],
            'remove_media.*' => ['uuid'],
        ];
    }

    public function messages(): array
    {
        return ['images.*.image' => 'Berkas harus berupa gambar.', 'images.*.mimes' => 'Gambar harus JPG, PNG, atau WebP.', 'images.*.max' => 'Setiap gambar maksimal 5 MB.',
            'pdf.max' => 'PDF maksimal 10 MB.', 'pdf.mimes' => 'Berkas harus berformat PDF.', 'images.max' => 'Maksimal 8 gambar per karya.'];
    }

    public function attributes(): array
    {
        return ['title' => 'judul', 'description' => 'deskripsi', 'year' => 'tahun', 'client_name' => 'nama klien', 'video_link' => 'tautan video', 'images' => 'gambar', 'pdf' => 'PDF'];
    }
}
