<?php

namespace App\Http\Requests\Talent;

use Illuminate\Foundation\Http\FormRequest;

/** Form lamaran: pesan perkenalan + portofolio. Sengaja TIDAK ada kolom harga. */
class ApplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isTalent() && $this->user()->talentProfile);
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:30', 'max:1500'],
            'portfolio_item_ids' => ['required', 'array', 'min:1', 'max:5'],
            'portfolio_item_ids.*' => ['uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.min' => 'Ceritakan sedikit lebih panjang (minimal 30 karakter) agar UMKM mengenal Anda.',
            'portfolio_item_ids.required' => 'Pilih minimal satu karya dari portofolio Anda.',
            'portfolio_item_ids.max' => 'Pilih maksimal 5 karya.',
        ];
    }

    public function attributes(): array
    {
        return ['message' => 'pesan perkenalan', 'portfolio_item_ids' => 'portofolio'];
    }
}
