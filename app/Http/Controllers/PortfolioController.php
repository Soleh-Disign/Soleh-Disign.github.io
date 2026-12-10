<?php

namespace App\Http\Controllers;

use App\Models\PortfolioProfile;
use App\Models\Project;
use App\Services\PortfolioSnapshotService;
use App\Services\StaticSiteExporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function index(): View
    {
        if (PortfolioProfile::query()->count() === 0) {
            app(DatabaseSeeder::class)->run();
        }

        $profile = PortfolioProfile::query()->first();
        $projects = Project::query()
            ->with('photos')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return view('portfolio.index', [
            'profile' => $profile,
            'projectsPayload' => $projects->map(fn (Project $project) => $project->toFrontendArray(false))->values()->all(),
            'staticMode' => false,
        ]);
    }

    public function exportStatic(StaticSiteExporter $exporter, PortfolioSnapshotService $snapshotService): JsonResponse
    {
        $snapshotService->exportJson();
        $result = $exporter->export('docs');

        return response()->json([
            'message' => 'Berhasil mengekspor portofolio statis ke folder docs/ untuk GitHub Pages.',
            'result' => $result,
        ]);
    }
}
