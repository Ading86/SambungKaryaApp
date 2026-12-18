<?php

namespace App\Http\Requests\Talent;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankAccountRequest extends FormRequest
{
    public const PROVIDERS = ['BCA', 'BRI', 'BNI', 'Mandiri', 'GoPay', 'OVO', 'DANA', 'ShopeePay'];

    public function authorize(): bool { return (bool) $this->user()?->isTalent(); }

    public function rules(): array
    {
        return [
            'provider' => ['required', Rule::in(self::PROVIDERS)],
            'account_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'digits_between:5,20'],
        ];
    }

    public function attributes(): array
    {
        return ['provider' => 'bank/e-wallet', 'account_name' => 'nama pemilik', 'account_number' => 'nomor rekening'];
    }
}
