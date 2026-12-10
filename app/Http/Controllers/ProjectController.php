<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectPhoto;
use App\Services\PortfolioSnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function store(Request $request, PortfolioSnapshotService $snapshotService): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'period' => ['required', 'string', 'max:100'],
            'role' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:2000'],
            'client_or_context' => ['nullable', 'string', 'max:120'],
            'tools' => ['nullable', 'string', 'max:500'],
            'photos' => ['required', 'array', 'min:1', 'max:12'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:160'],
        ]);

        $project = DB::transaction(function () use ($validated, $request): Project {
            $slug = $this->uniqueSlug($validated['title']);

            $project = Project::query()->create([
                'title' => trim($validated['title']),
                'slug' => $slug,
                'period' => trim($validated['period']),
                'role' => trim($validated['role']),
                'summary' => trim($validated['summary']),
                'client_or_context' => isset($validated['client_or_context']) ? trim($validated['client_or_context']) : null,
                'tools' => $this->parseTools($validated['tools'] ?? ''),
                'is_featured' => true,
                'sort_order' => 0,
            ]);

            $captions = $request->input('captions', []);
            foreach ($request->file('photos', []) as $index => $file) {
                $relativePath = $this->storeUploadedPhoto($file, $slug, $index);
                $project->photos()->create([
                    'image_path' => $relativePath,
                    'caption' => isset($captions[$index]) && trim((string) $captions[$index]) !== ''
                        ? trim((string) $captions[$index])
                        : null,
                    'sort_order' => $index,
                ]);
            }

            return $project->load('photos');
        });

        $snapshotService->exportJson();

        return response()->json([
            'message' => 'Project dan foto bukti berhasil ditambahkan.',
            'project' => $project->toFrontendArray(false),
        ], 201);
    }

    public function update(Request $request, Project $project, PortfolioSnapshotService $snapshotService): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'period' => ['required', 'string', 'max:100'],
            'role' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:2000'],
            'client_or_context' => ['nullable', 'string', 'max:120'],
            'tools' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array', 'max:12'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:160'],
            'remove_photo_ids' => ['nullable', 'array'],
            'remove_photo_ids.*' => ['integer'],
        ]);

        $removeIds = collect($validated['remove_photo_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
        $remainingCount = $project->photos()->whereNotIn('id', $removeIds)->count();
        $newUploadCount = count($request->file('photos', []));

        if ($remainingCount + $newUploadCount < 1) {
            return response()->json([
                'message' => 'Minimal harus ada 1 foto bukti pada project.',
                'errors' => ['photos' => ['Minimal harus ada 1 foto bukti pada project.']],
            ], 422);
        }

        $updated = DB::transaction(function () use ($validated, $request, $project, $removeIds): Project {
            $project->update([
                'title' => trim($validated['title']),
                'period' => trim($validated['period']),
                'role' => trim($validated['role']),
                'summary' => trim($validated['summary']),
                'client_or_context' => isset($validated['client_or_context']) ? trim($validated['client_or_context']) : null,
                'tools' => $this->parseTools($validated['tools'] ?? ''),
            ]);

            if ($removeIds !== []) {
                $photosToDelete = $project->photos()->whereIn('id', $removeIds)->get();
                foreach ($photosToDelete as $photo) {
                    $this->deletePhotoFileIfOwned($photo);
                    $photo->delete();
                }
            }

            $nextOrder = ((int) $project->photos()->max('sort_order')) + 1;
            $captions = $request->input('captions', []);
            foreach ($request->file('photos', []) as $index => $file) {
                $relativePath = $this->storeUploadedPhoto($file, $project->slug, $nextOrder + $index);
                $project->photos()->create([
                    'image_path' => $relativePath,
                    'caption' => isset($captions[$index]) && trim((string) $captions[$index]) !== ''
                        ? trim((string) $captions[$index])
                        : null,
                    'sort_order' => $nextOrder + $index,
                ]);
            }

            return $project->fresh('photos');
        });

        $snapshotService->exportJson();

        return response()->json([
            'message' => 'Project berhasil diperbarui.',
            'project' => $updated->toFrontendArray(false),
        ]);
    }

    public function destroy(Project $project, PortfolioSnapshotService $snapshotService): JsonResponse
    {
        foreach ($project->photos as $photo) {
            $this->deletePhotoFileIfOwned($photo);
        }

        $projectDir = public_path('uploads/projects/'.$project->slug);
        if (File::isDirectory($projectDir)) {
            File::deleteDirectory($projectDir);
        }

        $project->delete();
        $snapshotService->exportJson();

        return response()->json([
            'message' => 'Project berhasil dihapus.',
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'project';
        $slug = $base;
        $counter = 2;

        while (Project::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function parseTools(string $raw): array
    {
        return collect(explode(',', $raw))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->take(10)
            ->all();
    }

    private function storeUploadedPhoto(UploadedFile $file, string $slug, int $index): string
    {
        $targetDir = public_path('uploads/projects/'.$slug);
        File::ensureDirectoryExists($targetDir);

        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = sprintf('%s-%02d-%s.%s', now()->format('YmdHis'), $index + 1, Str::lower(Str::random(6)), $extension);
        $file->move($targetDir, $filename);

        return 'uploads/projects/'.$slug.'/'.$filename;
    }

    private function deletePhotoFileIfOwned(ProjectPhoto $photo): void
    {
        $cleanPath = ltrim($photo->image_path, '/');
        if (! str_starts_with($cleanPath, 'uploads/projects/')) {
            return;
        }

        $fullPath = public_path($cleanPath);
        if (File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }
}
