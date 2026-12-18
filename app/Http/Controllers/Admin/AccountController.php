<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\Region;
use App\Models\TalentProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Rules\UniquePhone;
use App\Services\LocationLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Manajemen UMKM & Kreator oleh Super Admin. Satu controller, dua "kind" (umkm|creator) dari route default.
 * Filter wilayah: UMKM hanya 2 wilayah (Kota/Kab. Bogor), Kreator semua wilayah.
 */
class AccountController extends Controller
{
    private function kind(Request $r): string { return $r->route()->defaults['kind'] ?? 'umkm'; }
    private function role(string $kind): UserRole { return $kind === 'umkm' ? UserRole::Umkm : UserRole::Talent; }
    private function meta(string $kind): array
    {
        return $kind === 'umkm'
            ? ['title' => 'Manajemen UMKM', 'single' => 'UMKM', 'prefix' => 'admin.umkm']
            : ['title' => 'Manajemen Kreator', 'single' => 'Kreator', 'prefix' => 'admin.creators'];
    }

    public function index(Request $request)
    {
        $kind = $this->kind($request);
        $q = trim((string) $request->query('q'));
        $users = User::query()->where('role', $this->role($kind)->value)
            ->with($kind === 'umkm' ? ['umkmProfile.region', 'umkmProfile.businessType'] : ['talentProfile.region', 'talentProfile.category'])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")
                ->orWhereHas($kind === 'umkm' ? 'umkmProfile' : 'talentProfile', fn ($p) => $p->where($kind === 'umkm' ? 'business_name' : 'display_name', 'like', "%$q%"))))
            ->when(UserStatus::tryFrom((string) $request->query('status')), fn ($w, $s) => $w->where('status', $s->value))
            ->when($request->query('wilayah'), fn ($w, $v) => $w->whereHas($kind === 'umkm' ? 'umkmProfile' : 'talentProfile', fn ($p) => $p->where('region_id', $v)))
            ->when($kind === 'creator' && $request->query('kategori'), fn ($w, $v) => $w->whereHas('talentProfile', fn ($p) => $p->where('category_id', $v)))
            ->latest()->paginate(12)->withQueryString();

        return view('admin.accounts.index', $this->meta($kind) + [
            'kind' => $kind, 'users' => $users,
            'regions' => $kind === 'umkm' ? Region::umkmArea()->orderBy('name')->get() : Region::active()->orderBy('name')->get(),
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form($request, null);
    }

    public function edit(Request $request, User $user)
    {
        abort_unless($user->role === $this->role($this->kind($request)), 404);

        return $this->form($request, $user);
    }

    public function show(Request $request, User $user)
    {
        $kind = $this->kind($request);
        abort_unless($user->role === $this->role($kind), 404);
        $user->load($kind === 'umkm'
            ? ['umkmProfile.region', 'umkmProfile.businessType', 'umkmProfile.projects.category']
            : ['talentProfile.region', 'talentProfile.category', 'talentProfile.defaultBankAccount', 'talentProfile.portfolioItems.media', 'talentProfile.applications.project', 'talentProfile.collaborations.project']);

        return view('admin.accounts.show', $this->meta($kind) + ['kind' => $kind, 'u' => $user,
            'logs' => ActivityLog::where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->latest('created_at')->limit(8)->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $kind = $this->kind($request);
        $data = $this->validateAccount($request, $kind, null);

        DB::transaction(function () use ($kind, $data, $request) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->forceFill(['role' => $this->role($kind), 'status' => UserStatus::Verified, 'email_verified_at' => now()])->save();
            $this->saveProfile($kind, $user, $data, $request);
            ActivityLog::record('admin.account.created', $user, auth()->id(), null, 'verified');
        });

        return redirect()->route($this->meta($kind)['prefix'].'.index')->with('success', $this->meta($kind)['single'].' ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $kind = $this->kind($request);
        abort_unless($user->role === $this->role($kind), 404);
        $data = $this->validateAccount($request, $kind, $user);

        DB::transaction(function () use ($kind, $user, $data, $request) {
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();
            $this->saveProfile($kind, $user, $data, $request);
            ActivityLog::record('admin.account.updated', $user, auth()->id());
        });

        return redirect()->route($this->meta($kind)['prefix'].'.show', $user)->with('success', 'Data tersimpan.');
    }

    private function validateAccount(Request $request, string $kind, ?User $user): array
    {
        if ($kind === 'creator' && $request->has('skills_text')) {
            $request->merge([
                'skills' => collect(explode(',', (string) $request->input('skills_text')))
                    ->map(fn ($s) => trim($s))
                    ->filter()
                    ->unique()
                    ->take(10)
                    ->values()
                    ->all(),
            ]);
        }

        return $request->validate($this->rules($kind, $user), $this->messages(), $this->attrs());
    }

    public function lookupLocation(Request $request, LocationLookupService $lookup): JsonResponse
    {
        return $lookup->handleRequest($request);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === UserRole::SuperAdmin, 403);
        $user->delete(); // soft delete
        ActivityLog::record('admin.account.deleted', $user, auth()->id());

        return redirect()->route($this->meta($user->role === UserRole::Umkm ? 'umkm' : 'creator')['prefix'].'.index')->with('success', 'Akun dihapus.');
    }

    private function form(Request $request, ?User $user)
    {
        $kind = $this->kind($request);

        return view('admin.accounts.form', $this->meta($kind) + [
            'kind' => $kind, 'u' => $user, 'p' => $user ? ($kind === 'umkm' ? $user->umkmProfile : $user->talentProfile) : null,
            'regions' => $kind === 'umkm' ? Region::umkmArea()->orderBy('name')->get() : Region::active()->orderBy('name')->get(),
            'categories' => Category::active()->orderBy('id')->get(), 'types' => BusinessType::orderBy('id')->get(),
        ]);
    }

    private function rules(string $kind, ?User $user): array
    {
        $base = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'lowercase', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ];
        if ($kind === 'umkm') {
            return $base + [
                'business_name' => ['required', 'string', 'max:150'], 'business_type_id' => ['required', 'exists:business_types,id'],
                'region_id' => ['required', Rule::exists('regions', 'id')->where('is_umkm_area', true)], // server-side
                'phone' => ['required', 'string', 'min:9', 'max:13', 'regex:/^[0-9]+$/', new UniquePhone($user?->id)],
                'address' => ['required', 'string', 'min:10', 'max:500'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'description' => ['required', 'string', 'min:10', 'max:1500'],
                'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'store_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            ];
        }

        $link = ['nullable', 'url:https,http', 'max:200'];

        return $base + [
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'username' => ['nullable', 'string', 'alpha_dash', 'min:3', 'max:60', Rule::unique('talent_profiles', 'username')->ignore($user?->talentProfile?->id)],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'region_id' => ['required', Rule::exists('regions', 'id')->where('is_active', true)],
            'phone' => ['nullable', 'string', 'min:9', 'max:13', 'regex:/^[0-9]+$/', new UniquePhone($user?->id)],
            'tagline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'skills' => ['nullable', 'array', 'max:10'],
            'skills.*' => ['string', 'max:40'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:50'],
            'availability' => ['nullable', Rule::in(['open', 'busy'])],
            'social_links' => ['nullable', 'array'],
            'social_links.instagram' => $link,
            'social_links.tiktok' => $link,
            'social_links.behance' => $link,
            'social_links.youtube' => $link,
            'social_links.linkedin' => $link,
            'social_links.website' => $link,
        ];
    }

    private function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon / WhatsApp hanya boleh berisi angka.',
            'phone.max' => 'Nomor telepon / WhatsApp maksimal 13 digit.',
        ];
    }

    private function attrs(): array
    {
        return [
            'name' => 'nama', 'email' => 'email', 'password' => 'kata sandi',
            'business_name' => 'nama usaha', 'business_type_id' => 'jenis usaha',
            'region_id' => 'wilayah', 'category_id' => 'kategori',
            'phone' => 'nomor WhatsApp', 'address' => 'alamat',
            'description' => 'deskripsi usaha', 'latitude' => 'latitude', 'longitude' => 'longitude',
            'logo' => 'logo usaha', 'store_photo' => 'foto toko',
            'avatar' => 'foto profil', 'username' => 'username', 'tagline' => 'tagline',
            'bio' => 'tentang kreator', 'skills' => 'keahlian & alat', 'experience_years' => 'pengalaman',
            'availability' => 'ketersediaan', 'social_links.*' => 'tautan sosial',
        ];
    }

    private function saveProfile(string $kind, User $user, array $data, Request $request): void
    {
        if ($kind === 'umkm') {
            $profile = UmkmProfile::firstOrNew(['user_id' => $user->id]);
            $fields = collect($data)->only(['business_name', 'business_type_id', 'region_id', 'phone', 'address', 'latitude', 'longitude', 'description'])->all();

            if ($request->hasFile('logo')) {
                if ($profile->logo_path) {
                    Storage::disk('public')->delete($profile->logo_path);
                }
                $fields['logo_path'] = $request->file('logo')->store('logos', 'public');
            }
            if ($request->hasFile('store_photo')) {
                if ($profile->store_photo_path) {
                    Storage::disk('public')->delete($profile->store_photo_path);
                }
                $fields['store_photo_path'] = $request->file('store_photo')->store('store-photos', 'public');
            }

            $profile->fill($fields)->save();

            return;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->forceFill(['avatar_path' => $request->file('avatar')->store('avatars', 'public')])->save();
        }

        $profile = TalentProfile::firstOrNew(['user_id' => $user->id]);
        if (! empty($data['username'])) {
            $profile->username = Str::lower($data['username']);
        } elseif (! $profile->exists || ! $profile->username) {
            $base = Str::slug($data['name']) ?: 'kreator';
            $profile->username = TalentProfile::where('username', $base)->exists() ? $base.'-'.random_int(100, 9999) : $base;
        }

        $profile->fill(collect($data)->only(['category_id', 'region_id', 'phone', 'tagline', 'bio'])->all());
        $profile->display_name = $data['name'];
        $profile->experience_years = (int) ($data['experience_years'] ?? $profile->experience_years ?? 0);
        $profile->availability = $data['availability'] ?? $profile->availability ?? 'open';
        if (array_key_exists('skills', $data)) {
            $profile->skills = $data['skills'] ?? [];
        }
        if (array_key_exists('social_links', $data)) {
            $profile->social_links = array_filter($data['social_links'] ?? []);
        }
        $profile->onboarded_at ??= now();
        $profile->save();
    }
}
