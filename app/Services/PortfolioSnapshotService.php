<?php

namespace App\Services;

use App\Models\PortfolioProfile;
use App\Models\Project;
use App\Models\ProjectPhoto;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PortfolioSnapshotService
{
    public function snapshotPath(): string
    {
        if (app()->environment('testing')) {
            return storage_path('framework/testing/portfolio.json');
        }

        return database_path('data/portfolio.json');
    }

    public function exportJson(): void
    {
        $profile = PortfolioProfile::query()->first();
        $projects = Project::query()
            ->with('photos')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'profile' => $profile ? [
                'name' => $profile->name,
                'headline' => $profile->headline,
                'bio' => $profile->bio,
                'location' => $profile->location,
                'availability' => $profile->availability,
                'email' => $profile->email,
                'github_url' => $profile->github_url,
                'linkedin_url' => $profile->linkedin_url,
                'website_url' => $profile->website_url,
                'skills' => $profile->skills ?? [],
                'highlights' => $profile->highlights ?? [],
            ] : null,
            'projects' => $projects->map(fn (Project $project) => [
                'title' => $project->title,
                'slug' => $project->slug,
                'period' => $project->period,
                'role' => $project->role,
                'summary' => $project->summary,
                'client_or_context' => $project->client_or_context,
                'tools' => $project->tools ?? [],
                'is_featured' => (bool) $project->is_featured,
                'sort_order' => $project->sort_order,
                'photos' => $project->photos->map(fn (ProjectPhoto $photo) => [
                    'image_path' => ltrim($photo->image_path, '/'),
                    'caption' => $photo->caption,
                    'sort_order' => $photo->sort_order,
                ])->values()->all(),
            ])->values()->all(),
        ];

        File::ensureDirectoryExists(dirname($this->snapshotPath()));
        File::put(
            $this->snapshotPath(),
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    public function importFromJsonIfExists(): bool
    {
        $path = $this->snapshotPath();
        if (! File::exists($path)) {
            return false;
        }

        $decoded = json_decode(File::get($path), true);
        if (! is_array($decoded)) {
            return false;
        }

        if (! empty($decoded['profile']) && PortfolioProfile::query()->count() === 0) {
            PortfolioProfile::query()->create($decoded['profile']);
        }

        if (! empty($decoded['projects']) && Project::query()->count() === 0) {
            foreach ($decoded['projects'] as $index => $projectData) {
                $photos = $projectData['photos'] ?? [];
                unset($projectData['photos']);

                $projectData['slug'] = $projectData['slug'] ?? Str::slug($projectData['title'].'-'.($index + 1));
                $project = Project::query()->create($projectData);

                foreach ($photos as $photoIndex => $photoData) {
                    $project->photos()->create([
                        'image_path' => ltrim($photoData['image_path'] ?? '', '/'),
                        'caption' => $photoData['caption'] ?? null,
                        'sort_order' => $photoData['sort_order'] ?? $photoIndex,
                    ]);
                }
            }
        }

        return true;
    }
}
