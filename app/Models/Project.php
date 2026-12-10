<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'period',
        'role',
        'summary',
        'client_or_context',
        'tools',
        'is_featured',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'tools' => 'array',
            'is_featured' => 'boolean',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProjectPhoto::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function toFrontendArray(bool $relativeAssets = false): array
    {
        $prefix = $relativeAssets ? './' : '/';

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'period' => $this->period,
            'role' => $this->role,
            'summary' => $this->summary,
            'client_or_context' => $this->client_or_context,
            'tools' => $this->tools ?? [],
            'is_featured' => (bool) $this->is_featured,
            'photos' => $this->photos->map(function (ProjectPhoto $photo) use ($prefix) {
                $cleanPath = ltrim($photo->image_path, '/');

                return [
                    'id' => $photo->id,
                    'image_path' => $cleanPath,
                    'url' => $prefix.$cleanPath,
                    'caption' => $photo->caption,
                ];
            })->values()->all(),
        ];
    }
}
