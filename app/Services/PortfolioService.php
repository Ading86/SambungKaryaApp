<?php

namespace App\Services;

use App\Models\PortfolioItem;
use App\Models\PortfolioMedia;
use App\Models\TalentProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PortfolioService
{
    /** @param array<int,UploadedFile> $images */
    public function store(TalentProfile $t, array $data, array $images = [], ?UploadedFile $pdf = null, ?string $video = null): PortfolioItem
    {
        return DB::transaction(function () use ($t, $data, $images, $pdf, $video) {
            $item = $t->portfolioItems()->create([
                'category_id' => $data['category_id'] ?? $t->category_id, 'title' => $data['title'],
                'description' => $data['description'] ?? null, 'year' => $data['year'] ?? null, 'client_name' => $data['client_name'] ?? null,
                'sort_order' => (int) $t->portfolioItems()->max('sort_order') + 1,
            ]);
            $this->addMedia($item, $images, $pdf, $video);

            return $item;
        });
    }

    public function update(PortfolioItem $item, array $data, array $images = [], ?UploadedFile $pdf = null, ?string $video = null, array $removeMedia = []): PortfolioItem
    {
        return DB::transaction(function () use ($item, $data, $images, $pdf, $video, $removeMedia) {
            $item->update([
                'category_id' => $data['category_id'] ?? $item->category_id, 'title' => $data['title'],
                'description' => $data['description'] ?? null, 'year' => $data['year'] ?? null, 'client_name' => $data['client_name'] ?? null,
            ]);
            $item->media()->whereIn('id', $removeMedia)->get()->each(fn ($m) => $this->deleteMedia($m));
            $this->addMedia($item, $images, $pdf, $video);

            return $item;
        });
    }

    public function delete(PortfolioItem $item): void
    {
        $item->delete(); // soft delete; berkas tetap agar lamaran lama tidak rusak
    }

    /** @param array<int,string> $ids urutan baru */
    public function reorder(TalentProfile $t, array $ids): void
    {
        foreach (array_values($ids) as $i => $id) {
            $t->portfolioItems()->withoutGlobalScopes()->where('id', $id)->update(['sort_order' => $i + 1]);
        }
    }

    private function addMedia(PortfolioItem $item, array $images, ?UploadedFile $pdf, ?string $video): void
    {
        $order = (int) $item->media()->max('sort_order');
        $tid = $item->talent_profile_id;

        foreach ($images as $file) {
            // disk public (storage:link): foto profil, logo, media portofolio
            $path = $file->store("portfolio/$tid", 'public');
            $item->media()->create(['type' => 'image', 'path_or_url' => $path, 'thumb_path' => $this->thumbnail($file, $tid), 'sort_order' => ++$order]);
        }
        if ($pdf) {
            $item->media()->create(['type' => 'pdf', 'path_or_url' => $pdf->store("portfolio/$tid/pdf", 'public'), 'sort_order' => ++$order]);
        }
        if ($video) {
            $item->media()->create(['type' => 'video_link', 'path_or_url' => $video, 'sort_order' => ++$order]);
        }
    }

    private function deleteMedia(PortfolioMedia $m): void
    {
        if ($m->type !== 'video_link' && ! str_starts_with($m->path_or_url, 'images/')) {
            Storage::disk('public')->delete(array_filter([$m->path_or_url, $m->thumb_path]));
        }
        $m->delete();
    }

    /** Thumbnail 480px lebar via GD. Dilewati bila GD tidak tersedia. */
    private function thumbnail(UploadedFile $file, int|string $tid): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $nw = min(480, $w);
        $nh = (int) round($h * ($nw / $w));
        $thumb = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($thumb, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($thumb, null, 82);
        $bytes = ob_get_clean();
        $path = "portfolio/$tid/thumbs/".Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }
}
