<?php

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaLibraryService
{
    public function upload(UploadedFile $file, string $organizationId, string $folder = 'media'): MediaAsset
    {
        $fileName = Str::uuid().'.'.$file->getClientOriginalExtension();
        $filePath = $file->storeAs("organizations/{$organizationId}/{$folder}", $fileName, 'public');

        $asset = MediaAsset::create([
            'organization_id' => $organizationId,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);

        return $asset;
    }

    public function delete(MediaAsset $asset): bool
    {
        Storage::disk('public')->delete($asset->file_path);

        return $asset->delete();
    }

    public function getOrganizationAssets(string $organizationId, ?string $type = null)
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
