<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Uploaded CSVs and their mapping live on the private disk at imports/{user_id}/{uuid}.csv|json until imported or 24h old.
final class ImportStore
{
    public static function put(int $userId, string $contents): string
    {
        self::prune();
        $id = (string) Str::uuid();
        Storage::disk('local')->put("imports/{$userId}/{$id}.csv", $contents);

        return $id;
    }

    public static function exists(int $userId, string $id): bool
    {
        return Str::isUuid($id) && Storage::disk('local')->exists("imports/{$userId}/{$id}.csv");
    }

    public static function contents(int $userId, string $id): string
    {
        return Storage::disk('local')->get("imports/{$userId}/{$id}.csv");
    }

    public static function meta(int $userId, string $id): array
    {
        $path = "imports/{$userId}/{$id}.json";

        return Storage::disk('local')->exists($path) ? json_decode(Storage::disk('local')->get($path), true) : [];
    }

    public static function saveMeta(int $userId, string $id, array $meta): void
    {
        Storage::disk('local')->put("imports/{$userId}/{$id}.json", json_encode($meta));
    }

    public static function delete(int $userId, string $id): void
    {
        Storage::disk('local')->delete(["imports/{$userId}/{$id}.csv", "imports/{$userId}/{$id}.json"]);
    }

    public static function prune(int $hours = 24): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->allFiles('imports') as $file) {
            if ($disk->lastModified($file) < now()->subHours($hours)->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
