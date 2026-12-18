<?php

namespace App\Http\Requests\Talent;

use Illuminate\Foundation\Http\FormRequest;

class SubmitWorkRequest extends FormRequest
{
    public function authorize(): bool { return (bool) $this->user()?->isTalent(); }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
            'link_url' => ['nullable', 'url:https,http', 'max:300'],
            'file' => ['nullable', 'file', 'mimes:zip,pdf,jpg,jpeg,png,webp,mp4,mov,psd,ai,doc,docx,pptx', 'max:51200'],
        ];
    }

    public function messages(): array
    {
        return ['file.max' => 'Ukuran berkas maksimal 50 MB. Untuk berkas lebih besar, gunakan tautan.', 'file.mimes' => 'Format berkas belum didukung. Gunakan ZIP/PDF/gambar/video, atau isi tautan.'];
    }

    public function attributes(): array
    {
        return ['note' => 'catatan', 'link_url' => 'tautan', 'file' => 'berkas'];
    }
}
