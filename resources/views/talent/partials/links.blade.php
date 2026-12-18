<div class="space-y-4">
    @foreach(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'behance' => 'Behance', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'website' => 'Situs web'] as $k => $l)
        <x-field :name="'social_links['.$k.']'" :label="$l" type="url" placeholder="https://" value="{{ old('social_links.'.$k, $profile->social_links[$k] ?? '') }}"/>
        @error('social_links.'.$k)<p class="field-error -mt-3">{{ $message }}</p>@enderror
    @endforeach
</div>
