@php
    $assetPrefix = !empty($staticMode) ? './' : '/';
    $profileName = $profile->name ?? 'Soleh';
    $profileHeadline = $profile->headline ?? 'Scrum Master • Digital Product & Design Specialist';
    $profileBio = $profile->bio ?? 'Membangun kolaborasi tim lintas fungsi dan produk digital yang berdampak.';
    $skills = is_array($profile->skills ?? null) ? $profile->skills : [];
    $highlights = is_array($profile->highlights ?? null) ? $profile->highlights : [];
    $totalPhotos = collect($projectsPayload)->sum(fn ($item) => count($item['photos'] ?? []));
    $totalRoles = collect($projectsPayload)->pluck('role')->filter()->unique()->count();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $profileName }} — Portofolio & Bukti Project</title>
    <meta name="description" content="{{ $profileHeadline }} — {{ \Illuminate\Support\Str::limit($profileBio, 150) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ $assetPrefix }}assets/css/portfolio.css">
</head>
<body>
    <div class="bg-ambient" aria-hidden="true"></div>
    <div class="bg-grid" aria-hidden="true"></div>

    <!-- Navbar -->
    <header class="navbar-wrap">
        <div class="container">
            <nav class="navbar" aria-label="Navigasi utama">
                <a href="#top" class="brand">
                    <span class="brand-mark">{{ strtoupper(substr($profileName, 0, 1)) }}</span>
                    <span>{{ $profileName }}<span style="color: var(--ice-300)">.</span></span>
                </a>

                <div class="nav-links">
                    <a href="#top" class="nav-link">Ringkasan</a>
                    <a href="#projects" class="nav-link">Bukti Project</a>
                    <a href="#contact" class="nav-link">Kontak</a>
                </div>

                <div class="nav-actions">
                    @if(empty($staticMode))
                        <button type="button" class="btn btn-glass btn-sm desktop-only" data-open-profile>Edit Profil</button>
                        <button type="button" class="btn btn-glass btn-sm desktop-only" id="export-static-btn" title="Generate folder docs/ untuk GitHub Pages">Export GitHub Pages</button>
                    @endif
                    <button type="button" class="btn btn-primary btn-sm desktop-only" data-open-upload>+ Input Project</button>
                    <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Buka menu navigasi">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                </div>
            </nav>

            <div class="mobile-drawer" id="mobile-drawer">
                <a href="#top" class="nav-link">Ringkasan</a>
                <a href="#projects" class="nav-link">Bukti Project</a>
                <a href="#contact" class="nav-link">Kontak</a>
                @if(empty($staticMode))
                    <button type="button" class="btn btn-glass btn-sm" data-open-profile>Edit Profil</button>
                @endif
                <button type="button" class="btn btn-primary btn-sm" data-open-upload>+ Input Foto Bukti Project</button>
            </div>
        </div>
    </header>

    <main id="top">
        <!-- Hero -->
        <section class="hero">
            <div class="container hero-grid">
                <div class="reveal is-visible">
                    <div class="status-pill">
                        <span class="status-dot"></span>
                        <span>{{ $profile->availability ?? 'Tersedia untuk Kolaborasi & Project Baru' }}</span>
                    </div>

                    <h1 class="hero-title">
                        Halo, saya <span class="text-ice-gradient">{{ $profileName }}</span>
                    </h1>
                    <p class="hero-subtitle">{{ $profileHeadline }}</p>
                    <p class="hero-bio">{{ $profileBio }}</p>

                    <div class="hero-cta">
                        <a href="#projects" class="btn btn-primary">Lihat Bukti Project</a>
                        <button type="button" class="btn btn-glass" data-open-upload>+ Input Foto Bukti</button>
                        @if(!empty($profile->github_url))
                            <a href="{{ $profile->github_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-glass">GitHub</a>
                        @endif
                    </div>

                    @if(count($skills) > 0)
                        <div class="skill-strip" aria-label="Keahlian utama">
                            @foreach($skills as $skill)
                                <span class="skill-chip">{{ $skill }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <aside class="hero-panel reveal is-visible" aria-label="Ringkasan statistik portofolio">
                    <div class="panel-header">
                        <span class="panel-kicker">Portfolio Snapshot</span>
                        <span class="role-badge">{{ $profile->location ?? 'Indonesia' }}</span>
                    </div>

                    <div class="stat-grid">
                        <div class="stat-box">
                            <div class="stat-number" id="stat-projects">{{ count($projectsPayload) }}</div>
                            <div class="stat-label">Project Terdokumentasi</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-number" id="stat-photos">{{ $totalPhotos }}</div>
                            <div class="stat-label">Foto Bukti Terunggah</div>
                        </div>
                    </div>

                    <div class="highlight-list">
                        <div class="highlight-item">
                            <span>Variasi Peran / Bagian</span>
                            <strong><span id="stat-roles">{{ $totalRoles }}</span> Role Aktif</strong>
                        </div>
                        @foreach($highlights as $highlight)
                            <div class="highlight-item">
                                <span>{{ $highlight['label'] ?? '' }}</span>
                                <strong>{{ $highlight['value'] ?? '' }}</strong>
                            </div>
                        @endforeach
                    </div>
                </aside>
            </div>
        </section>

        <!-- Projects & Proof Input Section -->
        <section id="projects" class="section">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <span class="section-kicker">Interactive Showcase</span>
                        <h2 class="section-title">Galeri &amp; Bukti Project</h2>
                        <p class="section-desc">
                            Klik card project untuk membuka preview interaktif berisi galeri foto bukti, periode pengerjaan, peran saya (seperti Scrum Master), serta penjelasan singkatnya.
                        </p>
                    </div>
                </div>

                <div class="toolbar reveal">
                    <div class="filter-pills" id="filter-pills" role="tablist" aria-label="Filter berdasarkan peran"></div>
                    <div class="search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="search" id="project-search" class="search-input" placeholder="Cari judul, peran, atau periode...">
                    </div>
                </div>

                <div class="project-grid" id="project-grid"></div>
            </div>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="section">
            <div class="container">
                <div class="contact-banner reveal">
                    <div>
                        <span class="section-kicker">Kolaborasi &amp; Publikasi</span>
                        <h2 class="section-title" style="font-size: clamp(1.35rem, 2.4vw, 1.85rem);">Tertarik berkolaborasi atau melihat detail project lainnya?</h2>
                        <p class="section-desc">
                            Portofolio berbasis Laravel ini siap dijalankan lokal untuk input foto bukti baru dan dipublikasikan ke domain utama GitHub Pages Anda.
                        </p>
                    </div>
                    <div class="contact-links">
                        @if(!empty($profile->email))
                            <a href="mailto:{{ $profile->email }}" class="btn btn-primary">Email Saya</a>
                        @endif
                        @if(!empty($profile->github_url))
                            <a href="{{ $profile->github_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-glass">GitHub Profile</a>
                        @endif
                        @if(!empty($profile->linkedin_url))
                            <a href="{{ $profile->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-glass">LinkedIn</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="container site-footer">
        <span>&copy; {{ date('Y') }} {{ $profileName }} — Laravel Dark &amp; Ice-Blue Portfolio.</span>
        <span>Target Domain: {{ $profile->website_url ?? 'https://soleh-disign.github.io' }}</span>
    </footer>

    <!-- Interactive Card Preview Modal -->
    <div class="modal-backdrop" id="preview-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="preview-title">
        <div class="modal-dialog">
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup preview">&times;</button>
            <div class="preview-layout">
                <div class="gallery-stage">
                    <div class="gallery-main">
                        <img id="preview-main-img" src="" alt="Preview foto bukti project">
                        <button type="button" class="gallery-nav prev" id="preview-prev" aria-label="Foto sebelumnya">&#10094;</button>
                        <button type="button" class="gallery-nav next" id="preview-next" aria-label="Foto berikutnya">&#10095;</button>
                        <span class="gallery-counter" id="preview-counter">1 / 1</span>
                    </div>
                    <div class="gallery-caption" id="preview-caption"></div>
                    <div class="thumb-strip" id="preview-thumbs"></div>
                </div>

                <div class="preview-info">
                    <div>
                        <span class="section-kicker" style="margin-bottom: 0.45rem;">Project Preview</span>
                        <h3 class="preview-title" id="preview-title"></h3>
                    </div>

                    <div class="meta-highlight-box">
                        <div class="meta-card">
                            <span class="meta-card-label">Saya Bagian / Peran</span>
                            <span class="meta-card-value" id="preview-role"></span>
                        </div>
                        <div class="meta-card">
                            <span class="meta-card-label">Periode Project</span>
                            <span class="meta-card-value" id="preview-period"></span>
                        </div>
                    </div>

                    <div class="meta-card" id="preview-context-wrap" style="display: none;">
                        <span class="meta-card-label">Klien / Konteks Tim</span>
                        <span class="meta-card-value" id="preview-context" style="color: var(--text-primary); font-weight: 600;"></span>
                    </div>

                    <div class="preview-summary-box">
                        <h4>Penjelasan Singkat</h4>
                        <p id="preview-summary"></p>
                    </div>

                    <div class="skill-strip" id="preview-tools"></div>

                    <div class="preview-actions">
                        <button type="button" class="btn btn-glass btn-sm" id="preview-edit-btn">Edit Project / Tambah Foto</button>
                        <button type="button" class="btn btn-danger btn-sm" id="preview-delete-btn">Hapus Project</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Input / Edit Project Proof Modal -->
    <div class="modal-backdrop" id="project-form-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="project-form-heading">
        <div class="modal-dialog modal-compact">
            <button type="button" class="modal-close" data-close-modal aria-label="Tutup form">&times;</button>
            <div class="modal-form-wrap">
                <h3 class="modal-form-title" id="project-form-heading">Input Foto Bukti &amp; Detail Project</h3>
                <p class="modal-form-subtitle">Unggah satu atau beberapa foto bukti pengerjaan project lalu lengkapi peran dan periodenya.</p>

                @if(!empty($staticMode))
                    <div class="mode-banner">
                        Anda sedang membuka versi statis GitHub Pages. Penambahan di sini tersimpan sebagai preview di browser Anda. Untuk menyimpan permanen ke repository GitHub, jalankan Laravel secara lokal (<code>php artisan serve</code>), input foto, lalu jalankan <code>php artisan portfolio:export</code> dan push ke GitHub.
                    </div>
                @endif

                <form id="project-form">
                    <div class="form-grid">
                        <div class="form-field full">
                            <label class="form-label">Foto Bukti Project (Bisa pilih banyak sekaligus)</label>
                            <div class="dropzone" id="modal-dropzone">
                                <strong style="color: var(--ice-200);">Klik untuk pilih gambar atau drag &amp; drop ke sini</strong>
                                <p>Mendukung JPG, PNG, WebP, GIF (maks. 5 MB per foto)</p>
                            </div>
                            <input type="file" id="photo-file-input" accept="image/*" multiple hidden>

                            <div id="existing-photos-wrap" style="display: none; margin-top: 0.75rem;">
                                <span class="form-label" style="font-size: 0.78rem; color: var(--text-secondary);">Foto yang sudah tersimpan (klik &times; untuk menghapus):</span>
                                <div class="selected-photos-grid" id="existing-photos-grid"></div>
                            </div>

                            <div class="selected-photos-grid" id="selected-photos-grid"></div>
                        </div>

                        <div class="form-field full">
                            <label class="form-label" for="input-title">Judul Project</label>
                            <input type="text" id="input-title" class="form-input" placeholder="Contoh: Transformasi Agile &amp; Dashboard Operasional" required>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="input-period">Periode Project</label>
                            <input type="text" id="input-period" class="form-input" placeholder="Contoh: Jan 2026 – Apr 2026" required>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="input-context">Klien / Konteks (Opsional)</label>
                            <input type="text" id="input-context" class="form-input" placeholder="Contoh: PT Digital Nusantara / Internal">
                        </div>

                        <div class="form-field full">
                            <label class="form-label" for="input-role">Saya Bagian Apa (Peran di Project)</label>
                            <input type="text" id="input-role" class="form-input" placeholder="Contoh: Scrum Master" required>
                            <div class="role-presets">
                                <button type="button" class="preset-chip" data-role-preset="Scrum Master">Scrum Master</button>
                                <button type="button" class="preset-chip" data-role-preset="Product Owner">Product Owner</button>
                                <button type="button" class="preset-chip" data-role-preset="Project Manager">Project Manager</button>
                                <button type="button" class="preset-chip" data-role-preset="UI/UX Designer">UI/UX Designer</button>
                                <button type="button" class="preset-chip" data-role-preset="Fullstack Developer">Fullstack Developer</button>
                            </div>
                        </div>

                        <div class="form-field full">
                            <label class="form-label" for="input-summary">Penjelasan Singkat Project &amp; Kontribusi</label>
                            <textarea id="input-summary" class="form-textarea" rows="4" placeholder="Jelaskan tujuan project, tantangan yang diselesaikan, dan peran nyata Anda di dalamnya..." required></textarea>
                        </div>

                        <div class="form-field full">
                            <label class="form-label" for="input-tools">Tools / Metode / Teknologi (pisahkan dengan koma)</label>
                            <input type="text" id="input-tools" class="form-input" placeholder="Contoh: Scrum, Jira, Figma, Laravel">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn btn-glass" data-close-modal>Batal</button>
                        <button type="submit" class="btn btn-primary" id="project-submit-btn">Simpan Project ke Portofolio</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if(empty($staticMode))
        <!-- Profile Edit Modal (Laravel Mode) -->
        <div class="modal-backdrop" id="profile-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="profile-modal-heading">
            <div class="modal-dialog modal-compact">
                <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
                <div class="modal-form-wrap">
                    <h3 class="modal-form-title" id="profile-modal-heading">Edit Profil Portofolio</h3>
                    <p class="modal-form-subtitle">Perubahan otomatis tersimpan ke database &amp; file snapshot GitHub Pages.</p>

                    <form id="profile-form">
                        <div class="form-grid">
                            <div class="form-field">
                                <label class="form-label" for="pf-name">Nama Tampilan</label>
                                <input type="text" id="pf-name" name="name" class="form-input" value="{{ $profileName }}" required>
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="pf-location">Lokasi</label>
                                <input type="text" id="pf-location" name="location" class="form-input" value="{{ $profile->location ?? '' }}">
                            </div>
                            <div class="form-field full">
                                <label class="form-label" for="pf-headline">Headline / Jabatan Utama</label>
                                <input type="text" id="pf-headline" name="headline" class="form-input" value="{{ $profileHeadline }}" required>
                            </div>
                            <div class="form-field full">
                                <label class="form-label" for="pf-availability">Status Ketersediaan</label>
                                <input type="text" id="pf-availability" name="availability" class="form-input" value="{{ $profile->availability ?? '' }}">
                            </div>
                            <div class="form-field full">
                                <label class="form-label" for="pf-bio">Bio Singkat</label>
                                <textarea id="pf-bio" name="bio" class="form-textarea" rows="3" required>{{ $profileBio }}</textarea>
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="pf-email">Email</label>
                                <input type="email" id="pf-email" name="email" class="form-input" value="{{ $profile->email ?? '' }}">
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="pf-github">URL GitHub</label>
                                <input type="url" id="pf-github" name="github_url" class="form-input" value="{{ $profile->github_url ?? '' }}">
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="pf-linkedin">URL LinkedIn</label>
                                <input type="url" id="pf-linkedin" name="linkedin_url" class="form-input" value="{{ $profile->linkedin_url ?? '' }}">
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="pf-website">Domain Utama</label>
                                <input type="url" id="pf-website" name="website_url" class="form-input" value="{{ $profile->website_url ?? '' }}">
                            </div>
                            <div class="form-field full">
                                <label class="form-label" for="pf-skills">Keahlian (pisahkan koma)</label>
                                <input type="text" id="pf-skills" name="skills" class="form-input" value="{{ implode(', ', $skills) }}">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn btn-glass" data-close-modal>Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Profil</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script id="portfolio-bootstrap-data" type="application/json">{!! json_encode([
        'staticMode' => !empty($staticMode),
        'projects' => $projectsPayload,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script src="{{ $assetPrefix }}assets/js/portfolio.js"></script>
</body>
</html>
