<?php

namespace App\Http\Controllers;

use App\Models\PortfolioProfile;
use App\Services\PortfolioSnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request, PortfolioSnapshotService $snapshotService): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'headline' => ['required', 'string', 'max:180'],
            'bio' => ['required', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:100'],
            'availability' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'skills' => ['nullable', 'string', 'max:600'],
        ]);

        $skills = collect(explode(',', $validated['skills'] ?? ''))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->take(16)
            ->all();

        $profile = PortfolioProfile::query()->firstOrFail();
        $profile->update([
            'name' => trim($validated['name']),
            'headline' => trim($validated['headline']),
            'bio' => trim($validated['bio']),
            'location' => isset($validated['location']) ? trim($validated['location']) : null,
            'availability' => isset($validated['availability']) ? trim($validated['availability']) : null,
            'email' => $validated['email'] ?? null,
            'github_url' => $validated['github_url'] ?? null,
            'linkedin_url' => $validated['linkedin_url'] ?? null,
            'website_url' => $validated['website_url'] ?? null,
            'skills' => $skills,
        ]);

        $snapshotService->exportJson();

        return response()->json([
            'message' => 'Profil portofolio berhasil diperbarui.',
            'profile' => $profile->fresh(),
        ]);
    }
}
