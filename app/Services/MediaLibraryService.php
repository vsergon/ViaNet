<?php

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaLibraryService
{
    public function upload(UploadedFile $file, int $organizationId, string $folder = 'media'): MediaAsset
    {
        $fileName = Str::uuid().'.'.$file->getClientOriginalExtension();
        $filePath = $file->storeAs($folder, $fileName, 'public');

        $asset = MediaAsset::create([
            'organization_id' => $organizationId,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => Storage::url($filePath),
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);

        return $asset;
    }

    public function delete(MediaAsset $asset): bool
    {
        $filePath = str_replace('/storage/', '', $asset->file_path);
        Storage::disk('public')->delete($filePath);

        return $asset->delete();
    }

    public function getOrganizationAssets(int $organizationId, ?string $type = null)
    {
        $query = MediaAsset::where('organization_id', $organizationId);

        if ($type) {
            $query->where('file_type', 'like', $type.'/%');
        }

        return $query->latest()->get();
    }

    public function getAssetUrl(MediaAsset $asset): string
    {
        return $asset->file_path;
    }
}
