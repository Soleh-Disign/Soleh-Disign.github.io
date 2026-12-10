<?php

namespace Database\Seeders;

use App\Models\PortfolioProfile;
use App\Models\Project;
use App\Services\PortfolioSnapshotService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $snapshotService = app(PortfolioSnapshotService::class);
        if ($snapshotService->importFromJsonIfExists()) {
            return;
        }

        if (PortfolioProfile::query()->count() === 0) {
            PortfolioProfile::query()->create([
                'name' => 'Soleh',
                'headline' => 'Scrum Master • Digital Product & Design Specialist',
                'bio' => 'Memimpin kolaborasi tim lintas fungsi dengan pendekatan Agile & Scrum yang terstruktur, merancang pengalaman digital yang intuitif, serta memastikan setiap sprint menghasilkan produk yang berdampak nyata.',
                'location' => 'Indonesia',
                'availability' => 'Tersedia untuk Kolaborasi & Project Baru',
                'email' => 'soleh.disign@gmail.com',
                'github_url' => 'https://github.com/Soleh-Disign',
                'linkedin_url' => 'https://www.linkedin.com',
                'website_url' => 'https://soleh-disign.github.io',
                'skills' => [
                    'Scrum & Agile Delivery',
                    'Sprint Planning & Retro',
                    'Product Roadmap',
                    'UI/UX Design',
                    'Laravel Web App',
                    'Stakeholder Alignment',
                    'Figma & Prototyping',
                    'Jira / Linear',
                ],
                'highlights' => [
                    ['label' => 'Fokus Utama', 'value' => 'Agile & Product'],
                    ['label' => 'Kolaborasi Tim', 'value' => 'Cross-Functional'],
                    ['label' => 'Delivery Rhythm', 'value' => '2-Week Sprints'],
                ],
            ]);
        }

        if (Project::query()->count() === 0) {
            $sampleProjects = [
                [
                    'title' => 'Enterprise Sprint & Delivery Hub',
                    'slug' => 'enterprise-sprint-delivery-hub',
                    'period' => 'Jan 2026 – Apr 2026',
                    'role' => 'Scrum Master',
                    'summary' => 'Memfasilitasi 6 sprint penuh untuk tim beranggotakan 9 engineer & designer. Menurunkan blocker harian sebesar 40%, menyusun ritme Sprint Planning, Daily Standup, dan Retrospective hingga rilis tepat waktu.',
                    'client_or_context' => 'Internal SaaS Product Team',
                    'tools' => ['Scrum', 'Jira', 'Miro', 'Notion', 'Slack'],
                    'sort_order' => 1,
                    'photos' => [
                        [
                            'image_path' => 'uploads/samples/scrum-sprint-board.svg',
                            'caption' => 'Sprint Board & Velocity Monitoring (Sprint #4)',
                        ],
                        [
                            'image_path' => 'uploads/samples/scrum-retro-chart.svg',
                            'caption' => 'Burndown Chart & Action Items Retrospective',
                        ],
                    ],
                ],
                [
                    'title' => 'IceCore Design System & Dashboard',
                    'slug' => 'icecore-design-system-dashboard',
                    'period' => 'Sep 2025 – Des 2025',
                    'role' => 'UI/UX Designer',
                    'summary' => 'Merancang sistem desain gelap modern beraksen Ice Blue untuk aplikasi analitik operasional. Membangun komponen modular responsif untuk desktop, tablet, dan mobile.',
                    'client_or_context' => 'Fintech Analytics Platform',
                    'tools' => ['Figma', 'Design System', 'Prototyping', 'Usability Test'],
                    'sort_order' => 2,
                    'photos' => [
                        [
                            'image_path' => 'uploads/samples/design-system-ui.svg',
                            'caption' => 'Komponen Kartu Analitik & Token Warna Ice Blue',
                        ],
                        [
                            'image_path' => 'uploads/samples/scrum-sprint-board.svg',
                            'caption' => 'Design Handoff & QA Checklist bersama Tim Dev',
                        ],
                    ],
                ],
                [
                    'title' => 'Portal Layanan & Monitoring Laravel',
                    'slug' => 'portal-layanan-monitoring-laravel',
                    'period' => 'Mei 2025 – Agu 2025',
                    'role' => 'Fullstack Developer',
                    'summary' => 'Mengembangkan portal manajemen dokumen dan monitoring progres proyek berbasis Laravel dengan antarmuka responsif, autentikasi peran, dan alur persetujuan cepat.',
                    'client_or_context' => 'Digital Agency Portal',
                    'tools' => ['Laravel', 'PHP 8', 'SQLite', 'Responsive CSS'],
                    'sort_order' => 3,
                    'photos' => [
                        [
                            'image_path' => 'uploads/samples/laravel-portal-ui.svg',
                            'caption' => 'Tampilan Dashboard Monitoring & Manajemen Bukti Kerja',
                        ],
                    ],
                ],
            ];

            foreach ($sampleProjects as $item) {
                $photos = $item['photos'];
                unset($item['photos']);

                $project = Project::query()->create($item);
                foreach ($photos as $idx => $photo) {
                    $project->photos()->create([
                        'image_path' => $photo['image_path'],
                        'caption' => $photo['caption'],
                        'sort_order' => $idx,
                    ]);
                }
            }
        }

        $snapshotService->exportJson();
    }
}
