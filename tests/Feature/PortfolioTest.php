<?php

namespace Tests\Feature;

use App\Models\PortfolioProfile;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('framework/testing'));

        $uploadsRoot = public_path('uploads/projects');
        if (File::isDirectory($uploadsRoot)) {
            foreach (File::directories($uploadsRoot) as $dir) {
                if (str_contains(basename($dir), 'test-scrum-project')) {
                    File::deleteDirectory($dir);
                }
            }
        }

        parent::tearDown();
    }

    public function test_portfolio_homepage_renders_and_seeds_default_data(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Galeri &amp; Bukti Project', false);
        $response->assertSee('Scrum Master');
        $this->assertGreaterThanOrEqual(1, PortfolioProfile::query()->count());
        $this->assertGreaterThanOrEqual(1, Project::query()->count());
    }

    public function test_can_store_update_and_delete_project_with_proof_photos(): void
    {
        $this->seed();

        $photoOne = UploadedFile::fake()->image('sprint-board.png', 1200, 800);
        $photoTwo = UploadedFile::fake()->image('retro-notes.jpg', 1200, 800);

        $storeResponse = $this->postJson('/projects', [
            'title' => 'Test Scrum Project Alpha',
            'period' => 'Jan 2026 - Mar 2026',
            'role' => 'Scrum Master',
            'summary' => 'Memimpin sprint planning dan daily standup untuk rilis platform enterprise.',
            'client_or_context' => 'Enterprise Team',
            'tools' => 'Jira, Miro, Scrum',
            'photos' => [$photoOne, $photoTwo],
            'captions' => ['Sprint Board', 'Retrospective'],
        ]);

        $storeResponse->assertCreated();
        $storeResponse->assertJsonPath('project.title', 'Test Scrum Project Alpha');
        $storeResponse->assertJsonPath('project.role', 'Scrum Master');
        $storeResponse->assertJsonCount(2, 'project.photos');

        $projectId = $storeResponse->json('project.id');
        $storedPath = $storeResponse->json('project.photos.0.image_path');
        $this->assertFileExists(public_path($storedPath));

        $firstPhotoId = $storeResponse->json('project.photos.0.id');

        $updateResponse = $this->postJson("/projects/{$projectId}", [
            '_method' => 'PUT',
            'title' => 'Test Scrum Project Alpha Revised',
            'period' => 'Jan 2026 - Apr 2026',
            'role' => 'Scrum Master',
            'summary' => 'Pembaruan penjelasan singkat project.',
            'tools' => 'Jira, Notion',
            'remove_photo_ids' => [$firstPhotoId],
        ]);

        $updateResponse->assertOk();
        $updateResponse->assertJsonPath('project.title', 'Test Scrum Project Alpha Revised');
        $updateResponse->assertJsonCount(1, 'project.photos');

        $deleteResponse = $this->deleteJson("/projects/{$projectId}");
        $deleteResponse->assertOk();
        $this->assertDatabaseMissing('projects', ['id' => $projectId]);
    }

    public function test_can_update_portfolio_profile(): void
    {
        $this->seed();

        $response = $this->postJson('/profile', [
            'name' => 'Soleh Disign',
            'headline' => 'Scrum Master & Product Specialist',
            'bio' => 'Berpengalaman mengelola sprint dan desain produk modern.',
            'location' => 'Jakarta, Indonesia',
            'availability' => 'Terbuka untuk kolaborasi',
            'email' => 'soleh@example.com',
            'github_url' => 'https://github.com/Soleh-Disign',
            'website_url' => 'https://soleh-disign.github.io',
            'skills' => 'Scrum, Agile, Figma, Laravel',
        ]);

        $response->assertOk();
        $response->assertJsonPath('profile.name', 'Soleh Disign');
    }

    public function test_static_export_command_generates_github_pages_bundle(): void
    {
        $this->seed();
        $exportTarget = storage_path('framework/testing/export-bundle');

        $this->artisan('portfolio:export', ['--output' => $exportTarget])
            ->assertSuccessful();

        $this->assertFileExists($exportTarget.DIRECTORY_SEPARATOR.'index.html');
        $this->assertFileExists($exportTarget.DIRECTORY_SEPARATOR.'404.html');
        $this->assertFileExists($exportTarget.DIRECTORY_SEPARATOR.'.nojekyll');
        $this->assertFileExists($exportTarget.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'portfolio.css');
        $this->assertFileExists($exportTarget.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'portfolio.js');
    }
}
