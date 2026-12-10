<?php

namespace App\Services;

use App\Models\PortfolioProfile;
use App\Models\Project;
use Illuminate\Support\Facades\File;

class StaticSiteExporter
{
    public function export(string $targetDir): array
    {
        $resolvedTarget = $this->resolveTargetDirectory($targetDir);

        File::deleteDirectory($resolvedTarget);
        File::ensureDirectoryExists($resolvedTarget);

        $profile = PortfolioProfile::query()->first();
        $projects = Project::query()
            ->with('photos')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $html = view('portfolio.index', [
            'profile' => $profile,
            'projectsPayload' => $projects->map(fn (Project $project) => $project->toFrontendArray(true))->values()->all(),
            'staticMode' => true,
        ])->render();

        File::put($resolvedTarget.DIRECTORY_SEPARATOR.'index.html', $html);
        File::put($resolvedTarget.DIRECTORY_SEPARATOR.'404.html', $html);
        File::put($resolvedTarget.DIRECTORY_SEPARATOR.'.nojekyll', '');

        $copiedFolders = [];
        foreach (['assets', 'uploads'] as $folder) {
            $source = public_path($folder);
            if (File::isDirectory($source)) {
                File::copyDirectory($source, $resolvedTarget.DIRECTORY_SEPARATOR.$folder);
                $copiedFolders[] = $folder;
            }
        }

        return [
            'output_path' => $resolvedTarget,
            'projects_count' => $projects->count(),
            'copied_folders' => $copiedFolders,
        ];
    }

    private function resolveTargetDirectory(string $targetDir): string
    {
        $trimmed = trim($targetDir);
        if (str_starts_with($trimmed, '/') || preg_match('/^[A-Za-z]:\\\\/', $trimmed) === 1) {
            return $trimmed;
        }

        return base_path($trimmed);
    }
}
