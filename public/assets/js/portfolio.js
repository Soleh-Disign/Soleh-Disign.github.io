(() => {
    const bootstrapEl = document.getElementById('portfolio-bootstrap-data');
    if (!bootstrapEl) return;

    const bootstrap = JSON.parse(bootstrapEl.textContent || '{}');
    const isStaticMode = Boolean(bootstrap.staticMode);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const LOCAL_STORAGE_KEY = 'soleh_portfolio_local_projects_v1';

    let projects = Array.isArray(bootstrap.projects) ? bootstrap.projects : [];
    if (isStaticMode) {
        try {
            const savedLocal = JSON.parse(localStorage.getItem(LOCAL_STORAGE_KEY) || '[]');
            if (Array.isArray(savedLocal) && savedLocal.length > 0) {
                projects = [...savedLocal, ...projects];
            }
        } catch (_) {
            // ignore corrupted localStorage
        }
    }

    let activeRole = 'Semua';
    let searchQuery = '';
    let currentPreviewProjectId = null;
    let currentPhotoIndex = 0;

    // Form state for create/edit project modal
    let editingProjectId = null;
    let queuedFiles = []; // [{ file, previewUrl, caption }]
    let existingPhotosInForm = []; // [{ id, url, caption, markedForRemoval }]

    // DOM Elements
    const projectGrid = document.getElementById('project-grid');
    const filterPillsEl = document.getElementById('filter-pills');
    const searchInput = document.getElementById('project-search');
    const statProjectsEl = document.getElementById('stat-projects');
    const statPhotosEl = document.getElementById('stat-photos');
    const statRolesEl = document.getElementById('stat-roles');

    // Preview Modal Elements
    const previewModal = document.getElementById('preview-modal');
    const previewMainImg = document.getElementById('preview-main-img');
    const previewCounter = document.getElementById('preview-counter');
    const previewCaption = document.getElementById('preview-caption');
    const previewThumbs = document.getElementById('preview-thumbs');
    const previewPrevBtn = document.getElementById('preview-prev');
    const previewNextBtn = document.getElementById('preview-next');
    const previewTitle = document.getElementById('preview-title');
    const previewRole = document.getElementById('preview-role');
    const previewPeriod = document.getElementById('preview-period');
    const previewContextWrap = document.getElementById('preview-context-wrap');
    const previewContext = document.getElementById('preview-context');
    const previewSummary = document.getElementById('preview-summary');
    const previewTools = document.getElementById('preview-tools');
    const previewEditBtn = document.getElementById('preview-edit-btn');
    const previewDeleteBtn = document.getElementById('preview-delete-btn');

    // Input/Edit Project Modal Elements
    const projectModal = document.getElementById('project-form-modal');
    const projectForm = document.getElementById('project-form');
    const projectFormHeading = document.getElementById('project-form-heading');
    const inputTitle = document.getElementById('input-title');
    const inputPeriod = document.getElementById('input-period');
    const inputRole = document.getElementById('input-role');
    const inputContext = document.getElementById('input-context');
    const inputSummary = document.getElementById('input-summary');
    const inputTools = document.getElementById('input-tools');
    const photoFileInput = document.getElementById('photo-file-input');
    const modalDropzone = document.getElementById('modal-dropzone');
    const selectedPhotosGrid = document.getElementById('selected-photos-grid');
    const existingPhotosWrap = document.getElementById('existing-photos-wrap');
    const existingPhotosGrid = document.getElementById('existing-photos-grid');
    const projectSubmitBtn = document.getElementById('project-submit-btn');

    // Profile Modal Elements
    const profileModal = document.getElementById('profile-modal');
    const profileForm = document.getElementById('profile-form');

    // Mobile Nav
    const menuToggle = document.getElementById('menu-toggle');
    const mobileDrawer = document.getElementById('mobile-drawer');

    // Toast
    const toastEl = document.getElementById('toast');
    let toastTimer = null;

    function showToast(message, isError = false) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.toggle('is-error', isError);
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.classList.remove('is-visible');
        }, 3600);
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function updateStats() {
        const totalProjects = projects.length;
        const totalPhotos = projects.reduce((sum, item) => sum + (item.photos?.length || 0), 0);
        const uniqueRoles = new Set(projects.map((p) => (p.role || '').trim()).filter(Boolean)).size;

        if (statProjectsEl) statProjectsEl.textContent = String(totalProjects);
        if (statPhotosEl) statPhotosEl.textContent = String(totalPhotos);
        if (statRolesEl) statRolesEl.textContent = String(uniqueRoles);
    }

    function renderFilterPills() {
        if (!filterPillsEl) return;
        const roles = ['Semua', ...new Set(projects.map((p) => (p.role || '').trim()).filter(Boolean))];
        if (!roles.includes(activeRole)) {
            activeRole = 'Semua';
        }

        filterPillsEl.innerHTML = roles
            .map((role) => {
                const activeClass = role === activeRole ? 'is-active' : '';
                return `<button type="button" class="filter-pill ${activeClass}" data-role="${escapeHtml(role)}">${escapeHtml(role)}</button>`;
            })
            .join('');

        filterPillsEl.querySelectorAll('.filter-pill').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeRole = btn.getAttribute('data-role') || 'Semua';
                renderFilterPills();
                renderProjectGrid();
            });
        });
    }

    function getFilteredProjects() {
        const query = searchQuery.trim().toLowerCase();
        return projects.filter((project) => {
            const matchesRole = activeRole === 'Semua' || (project.role || '').trim() === activeRole;
            if (!matchesRole) return false;
            if (!query) return true;

            const haystack = [
                project.title,
                project.role,
                project.period,
                project.summary,
                project.client_or_context,
                ...(project.tools || []),
            ]
                .join(' ')
                .toLowerCase();

            return haystack.includes(query);
        });
    }

    function buildUploadCardHtml() {
        return `
            <div class="upload-trigger-card" id="upload-trigger-card" role="button" tabindex="0" aria-label="Input Foto Bukti Project Baru">
                <div class="upload-icon-ring">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                </div>
                <h3>Input Foto Bukti Project</h3>
                <p>Klik atau seret (drag &amp; drop) foto dokumentasi project Anda ke card ini untuk menambah portofolio baru.</p>
                <span class="upload-hint-pill">+ Tambah Project &amp; Foto</span>
            </div>
        `;
    }

    function buildProjectCardHtml(project) {
        const photos = Array.isArray(project.photos) ? project.photos : [];
        const cover = photos[0]?.url || './uploads/samples/scrum-sprint-board.svg';
        const photoCount = photos.length;

        return `
            <article class="project-card" data-project-id="${escapeHtml(project.id)}" tabindex="0" role="button" aria-label="Buka preview ${escapeHtml(project.title)}">
                <div class="card-media">
                    <img src="${escapeHtml(cover)}" alt="Bukti project ${escapeHtml(project.title)}" loading="lazy">
                    <div class="card-media-overlay"></div>
                    <span class="photo-count-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="3"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <path d="M21 15l-5-5L5 21"/>
                        </svg>
                        ${photoCount} Foto Bukti
                    </span>
                </div>
                <div class="card-body">
                    <div class="card-meta-row">
                        <span class="role-badge">${escapeHtml(project.role)}</span>
                        <span class="period-text">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            ${escapeHtml(project.period)}
                        </span>
                    </div>
                    <h3 class="card-title">${escapeHtml(project.title)}</h3>
                    <p class="card-summary">${escapeHtml(project.summary)}</p>
                    <div class="card-footer-row">
                        <span>Klik untuk Preview Detail</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </div>
                </div>
            </article>
        `;
    }

    function bindUploadTriggerCard() {
        const triggerCard = document.getElementById('upload-trigger-card');
        if (!triggerCard) return;

        triggerCard.addEventListener('click', () => openProjectFormModal());
        triggerCard.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openProjectFormModal();
            }
        });

        ['dragenter', 'dragover'].forEach((evtName) => {
            triggerCard.addEventListener(evtName, (event) => {
                event.preventDefault();
                triggerCard.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evtName) => {
            triggerCard.addEventListener(evtName, (event) => {
                event.preventDefault();
                triggerCard.classList.remove('is-dragover');
            });
        });

        triggerCard.addEventListener('drop', (event) => {
            const files = Array.from(event.dataTransfer?.files || []).filter((f) => f.type.startsWith('image/'));
            openProjectFormModal(null, files);
        });
    }

    function renderProjectGrid() {
        if (!projectGrid) return;
        const filtered = getFilteredProjects();

        let html = buildUploadCardHtml();
        if (filtered.length > 0) {
            html += filtered.map(buildProjectCardHtml).join('');
        } else {
            html += `
                <div class="empty-filter-state">
                    Belum ada project yang cocok dengan filter atau pencarian saat ini. Coba reset filter atau input project baru.
                </div>
            `;
        }

        projectGrid.innerHTML = html;
        bindUploadTriggerCard();

        projectGrid.querySelectorAll('.project-card').forEach((card) => {
            const id = card.getAttribute('data-project-id');
            card.addEventListener('click', () => openPreviewModal(id));
            card.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openPreviewModal(id);
                }
            });
            card.addEventListener('mousemove', (event) => {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--mx', `${event.clientX - rect.left}px`);
                card.style.setProperty('--my', `${event.clientY - rect.top}px`);
            });
        });
    }

    function openModal(backdrop) {
        if (!backdrop) return;
        backdrop.classList.add('is-open');
        backdrop.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(backdrop) {
        if (!backdrop) return;
        backdrop.classList.remove('is-open');
        backdrop.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.modal-backdrop.is-open')) {
            document.body.style.overflow = '';
        }
    }

    function renderPreviewPhoto() {
        const project = projects.find((item) => String(item.id) === String(currentPreviewProjectId));
        if (!project) return;

        const photos = project.photos && project.photos.length > 0
            ? project.photos
            : [{ url: './uploads/samples/scrum-sprint-board.svg', caption: project.title }];

        if (currentPhotoIndex < 0) currentPhotoIndex = photos.length - 1;
        if (currentPhotoIndex >= photos.length) currentPhotoIndex = 0;

        const activePhoto = photos[currentPhotoIndex];
        previewMainImg.src = activePhoto.url;
        previewMainImg.alt = activePhoto.caption || project.title;
        previewCounter.textContent = `${currentPhotoIndex + 1} / ${photos.length}`;
        previewCaption.textContent = activePhoto.caption || `Foto bukti #${currentPhotoIndex + 1} — ${project.title}`;

        const showNav = photos.length > 1;
        previewPrevBtn.style.display = showNav ? 'grid' : 'none';
        previewNextBtn.style.display = showNav ? 'grid' : 'none';

        previewThumbs.innerHTML = photos
            .map((photo, index) => `
                <button type="button" class="thumb-btn ${index === currentPhotoIndex ? 'is-active' : ''}" data-thumb-index="${index}" aria-label="Lihat foto ${index + 1}">
                    <img src="${escapeHtml(photo.url)}" alt="${escapeHtml(photo.caption || project.title)}">
                </button>
            `)
            .join('');

        previewThumbs.querySelectorAll('.thumb-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                currentPhotoIndex = Number(btn.getAttribute('data-thumb-index')) || 0;
                renderPreviewPhoto();
            });
        });
    }

    function openPreviewModal(projectId) {
        const project = projects.find((item) => String(item.id) === String(projectId));
        if (!project) return;

        currentPreviewProjectId = project.id;
        currentPhotoIndex = 0;

        previewTitle.textContent = project.title;
        previewRole.textContent = project.role;
        previewPeriod.textContent = project.period;
        previewSummary.textContent = project.summary;

        if (project.client_or_context) {
            previewContextWrap.style.display = 'block';
            previewContext.textContent = project.client_or_context;
        } else {
            previewContextWrap.style.display = 'none';
        }

        const tools = Array.isArray(project.tools) ? project.tools : [];
        previewTools.innerHTML = tools
            .map((tool) => `<span class="skill-chip">${escapeHtml(tool)}</span>`)
            .join('');

        const canMutate = !isStaticMode || Boolean(project.isLocalPreview);
        previewEditBtn.style.display = canMutate ? 'inline-flex' : 'none';
        previewDeleteBtn.style.display = canMutate ? 'inline-flex' : 'none';

        renderPreviewPhoto();
        openModal(previewModal);
    }

    function renderSelectedPhotosQueue() {
        if (!selectedPhotosGrid) return;
        selectedPhotosGrid.innerHTML = queuedFiles
            .map((entry, idx) => `
                <div class="selected-photo-item">
                    <img src="${escapeHtml(entry.previewUrl)}" alt="Preview upload ${idx + 1}">
                    ${idx === 0 && existingPhotosInForm.filter((p) => !p.markedForRemoval).length === 0 ? '<span class="cover-tag">COVER</span>' : ''}
                    <button type="button" class="remove-photo-btn" data-remove-queued="${idx}" aria-label="Hapus foto">&times;</button>
                    <input type="text" class="selected-photo-caption" data-caption-index="${idx}" placeholder="Keterangan foto..." value="${escapeHtml(entry.caption)}">
                </div>
            `)
            .join('');

        selectedPhotosGrid.querySelectorAll('[data-remove-queued]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const index = Number(btn.getAttribute('data-remove-queued'));
                const removed = queuedFiles.splice(index, 1)[0];
                if (removed?.previewUrl?.startsWith('blob:')) {
                    URL.revokeObjectURL(removed.previewUrl);
                }
                renderSelectedPhotosQueue();
            });
        });

        selectedPhotosGrid.querySelectorAll('[data-caption-index]').forEach((input) => {
            input.addEventListener('input', () => {
                const index = Number(input.getAttribute('data-caption-index'));
                if (queuedFiles[index]) {
                    queuedFiles[index].caption = input.value;
                }
            });
        });
    }

    function renderExistingPhotosInForm() {
        if (!existingPhotosWrap || !existingPhotosGrid) return;
        if (!editingProjectId || existingPhotosInForm.length === 0) {
            existingPhotosWrap.style.display = 'none';
            existingPhotosGrid.innerHTML = '';
            return;
        }

        existingPhotosWrap.style.display = 'block';
        existingPhotosGrid.innerHTML = existingPhotosInForm
            .map((photo, idx) => `
                <div class="selected-photo-item" style="opacity: ${photo.markedForRemoval ? '0.35' : '1'}">
                    <img src="${escapeHtml(photo.url)}" alt="${escapeHtml(photo.caption || 'Foto bukti')}">
                    <button type="button" class="remove-photo-btn" data-toggle-existing="${idx}" title="${photo.markedForRemoval ? 'Batalkan hapus' : 'Tandai hapus'}">
                        ${photo.markedForRemoval ? '↺' : '&times;'}
                    </button>
                </div>
            `)
            .join('');

        existingPhotosGrid.querySelectorAll('[data-toggle-existing]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.getAttribute('data-toggle-existing'));
                if (existingPhotosInForm[idx]) {
                    existingPhotosInForm[idx].markedForRemoval = !existingPhotosInForm[idx].markedForRemoval;
                    renderExistingPhotosInForm();
                }
            });
        });
    }

    function appendFilesToQueue(fileList) {
        const validImages = Array.from(fileList || []).filter((file) => file.type.startsWith('image/'));
        if (validImages.length === 0) return;

        validImages.slice(0, 12 - queuedFiles.length).forEach((file) => {
            queuedFiles.push({
                file,
                previewUrl: URL.createObjectURL(file),
                caption: '',
            });
        });

        renderSelectedPhotosQueue();
    }

    function openProjectFormModal(projectToEdit = null, initialFiles = []) {
        queuedFiles.forEach((item) => {
            if (item.previewUrl?.startsWith('blob:')) URL.revokeObjectURL(item.previewUrl);
        });
        queuedFiles = [];
        existingPhotosInForm = [];

        if (projectToEdit) {
            editingProjectId = projectToEdit.id;
            projectFormHeading.textContent = 'Edit Project & Foto Bukti';
            projectSubmitBtn.textContent = 'Simpan Perubahan';
            inputTitle.value = projectToEdit.title || '';
            inputPeriod.value = projectToEdit.period || '';
            inputRole.value = projectToEdit.role || '';
            inputContext.value = projectToEdit.client_or_context || '';
            inputSummary.value = projectToEdit.summary || '';
            inputTools.value = Array.isArray(projectToEdit.tools) ? projectToEdit.tools.join(', ') : '';
            existingPhotosInForm = (projectToEdit.photos || []).map((p) => ({
                id: p.id,
                url: p.url,
                caption: p.caption,
                markedForRemoval: false,
            }));
        } else {
            editingProjectId = null;
            projectFormHeading.textContent = 'Input Foto Bukti & Detail Project';
            projectSubmitBtn.textContent = 'Simpan Project ke Portofolio';
            projectForm.reset();
        }

        if (initialFiles.length > 0) {
            appendFilesToQueue(initialFiles);
        } else {
            renderSelectedPhotosQueue();
        }

        renderExistingPhotosInForm();
        openModal(projectModal);
    }

    function fileToDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    function persistLocalProjects() {
        const localOnly = projects.filter((p) => p.isLocalPreview);
        try {
            localStorage.setItem(LOCAL_STORAGE_KEY, JSON.stringify(localOnly));
        } catch (_) {
            showToast('Ukuran foto melebihi kapasitas penyimpanan browser.', true);
        }
    }

    async function handleProjectSubmit(event) {
        event.preventDefault();

        const remainingExisting = existingPhotosInForm.filter((p) => !p.markedForRemoval);
        if (remainingExisting.length + queuedFiles.length === 0) {
            showToast('Pilih minimal 1 foto bukti project terlebih dahulu.', true);
            return;
        }

        projectSubmitBtn.disabled = true;
        const originalText = projectSubmitBtn.textContent;
        projectSubmitBtn.textContent = 'Menyimpan...';

        try {
            if (isStaticMode) {
                const newPhotos = await Promise.all(
                    queuedFiles.map(async (entry, idx) => ({
                        id: Date.now() + idx,
                        url: await fileToDataUrl(entry.file),
                        caption: entry.caption || null,
                    }))
                );

                const toolsArray = inputTools.value
                    .split(',')
                    .map((s) => s.trim())
                    .filter(Boolean);

                if (editingProjectId) {
                    const idx = projects.findIndex((p) => String(p.id) === String(editingProjectId));
                    if (idx !== -1) {
                        projects[idx] = {
                            ...projects[idx],
                            title: inputTitle.value.trim(),
                            period: inputPeriod.value.trim(),
                            role: inputRole.value.trim(),
                            client_or_context: inputContext.value.trim() || null,
                            summary: inputSummary.value.trim(),
                            tools: toolsArray,
                            photos: [...remainingExisting, ...newPhotos],
                        };
                    }
                    showToast('Preview lokal diperbarui di browser.');
                } else {
                    projects.unshift({
                        id: `local-${Date.now()}`,
                        isLocalPreview: true,
                        title: inputTitle.value.trim(),
                        period: inputPeriod.value.trim(),
                        role: inputRole.value.trim(),
                        client_or_context: inputContext.value.trim() || null,
                        summary: inputSummary.value.trim(),
                        tools: toolsArray,
                        photos: newPhotos,
                    });
                    showToast('Tersimpan di browser. Untuk permanen di GitHub Pages, simpan via Laravel lalu export.');
                }

                persistLocalProjects();
            } else {
                const formData = new FormData();
                formData.append('title', inputTitle.value.trim());
                formData.append('period', inputPeriod.value.trim());
                formData.append('role', inputRole.value.trim());
                formData.append('client_or_context', inputContext.value.trim());
                formData.append('summary', inputSummary.value.trim());
                formData.append('tools', inputTools.value.trim());

                queuedFiles.forEach((entry, idx) => {
                    formData.append('photos[]', entry.file);
                    formData.append(`captions[${idx}]`, entry.caption || '');
                });

                let endpoint = '/projects';
                if (editingProjectId) {
                    endpoint = `/projects/${editingProjectId}`;
                    formData.append('_method', 'PUT');
                    existingPhotosInForm
                        .filter((p) => p.markedForRemoval)
                        .forEach((p) => formData.append('remove_photo_ids[]', String(p.id)));
                }

                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const payload = await response.json();
                if (!response.ok) {
                    const firstErr = payload?.errors ? Object.values(payload.errors)[0]?.[0] : payload?.message;
                    throw new Error(firstErr || 'Gagal menyimpan project.');
                }

                if (editingProjectId) {
                    const idx = projects.findIndex((p) => String(p.id) === String(editingProjectId));
                    if (idx !== -1) {
                        projects[idx] = payload.project;
                    }
                } else {
                    projects.unshift(payload.project);
                }

                showToast(payload.message || 'Project berhasil disimpan!');
            }

            updateStats();
            renderFilterPills();
            renderProjectGrid();
            closeModal(projectModal);
        } catch (error) {
            showToast(error.message || 'Terjadi kesalahan saat menyimpan.', true);
        } finally {
            projectSubmitBtn.disabled = false;
            projectSubmitBtn.textContent = originalText;
        }
    }

    async function handleDeleteProject() {
        const project = projects.find((item) => String(item.id) === String(currentPreviewProjectId));
        if (!project) return;
        if (!window.confirm(`Hapus project "${project.title}" beserta foto buktinya?`)) return;

        try {
            if (isStaticMode) {
                projects = projects.filter((item) => String(item.id) !== String(project.id));
                persistLocalProjects();
                showToast('Preview lokal dihapus.');
            } else {
                const response = await fetch(`/projects/${project.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });
                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload?.message || 'Gagal menghapus project.');
                }
                projects = projects.filter((item) => String(item.id) !== String(project.id));
                showToast(payload.message || 'Project berhasil dihapus.');
            }

            closeModal(previewModal);
            updateStats();
            renderFilterPills();
            renderProjectGrid();
        } catch (error) {
            showToast(error.message || 'Gagal menghapus project.', true);
        }
    }

    // Event Bindings
    searchInput?.addEventListener('input', () => {
        searchQuery = searchInput.value;
        renderProjectGrid();
    });

    previewPrevBtn?.addEventListener('click', () => {
        currentPhotoIndex -= 1;
        renderPreviewPhoto();
    });

    previewNextBtn?.addEventListener('click', () => {
        currentPhotoIndex += 1;
        renderPreviewPhoto();
    });

    previewEditBtn?.addEventListener('click', () => {
        const project = projects.find((item) => String(item.id) === String(currentPreviewProjectId));
        if (!project) return;
        closeModal(previewModal);
        openProjectFormModal(project);
    });

    previewDeleteBtn?.addEventListener('click', handleDeleteProject);

    // Quick open input modal from hero/navbar buttons
    document.querySelectorAll('[data-open-upload]').forEach((btn) => {
        btn.addEventListener('click', () => openProjectFormModal());
    });

    document.querySelectorAll('[data-open-profile]').forEach((btn) => {
        btn.addEventListener('click', () => openModal(profileModal));
    });

    // Role preset chips inside form
    document.querySelectorAll('[data-role-preset]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (inputRole) {
                inputRole.value = chip.getAttribute('data-role-preset') || '';
                inputRole.focus();
            }
        });
    });

    // Dropzone & file input inside modal
    modalDropzone?.addEventListener('click', () => photoFileInput?.click());
    photoFileInput?.addEventListener('change', () => {
        appendFilesToQueue(photoFileInput.files);
        photoFileInput.value = '';
    });

    ['dragenter', 'dragover'].forEach((evt) => {
        modalDropzone?.addEventListener(evt, (event) => {
            event.preventDefault();
            modalDropzone.classList.add('is-dragover');
        });
    });
    ['dragleave', 'drop'].forEach((evt) => {
        modalDropzone?.addEventListener(evt, (event) => {
            event.preventDefault();
            modalDropzone.classList.remove('is-dragover');
        });
    });
    modalDropzone?.addEventListener('drop', (event) => {
        appendFilesToQueue(event.dataTransfer?.files);
    });

    projectForm?.addEventListener('submit', handleProjectSubmit);

    // Profile Update Form (Laravel Mode)
    profileForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (isStaticMode) return;

        const submitBtn = profileForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        try {
            const formData = new FormData(profileForm);
            const response = await fetch('/profile', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload?.message || 'Gagal memperbarui profil.');
            }
            showToast('Profil diperbarui! Memuat ulang halaman...');
            setTimeout(() => window.location.reload(), 650);
        } catch (error) {
            showToast(error.message || 'Gagal memperbarui profil.', true);
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    // Export static bundle for GitHub Pages (Laravel Mode)
    document.getElementById('export-static-btn')?.addEventListener('click', async () => {
        if (isStaticMode) return;
        try {
            const response = await fetch('/export-static', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload?.message || 'Gagal export statis.');
            showToast(payload.message || 'Export statis ke docs/ berhasil!');
        } catch (error) {
            showToast(error.message || 'Gagal melakukan export.', true);
        }
    });

    // Close modals on backdrop click or close button
    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (event) => {
            if (event.target === backdrop) {
                closeModal(backdrop);
            }
        });
        backdrop.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', () => closeModal(backdrop));
        });
    });

    // Keyboard navigation
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.is-open').forEach((openBackdrop) => closeModal(openBackdrop));
        } else if (previewModal?.classList.contains('is-open')) {
            if (event.key === 'ArrowLeft') {
                currentPhotoIndex -= 1;
                renderPreviewPhoto();
            } else if (event.key === 'ArrowRight') {
                currentPhotoIndex += 1;
                renderPreviewPhoto();
            }
        }
    });

    // Mobile drawer
    menuToggle?.addEventListener('click', () => {
        mobileDrawer?.classList.toggle('is-open');
    });
    mobileDrawer?.querySelectorAll('a, button').forEach((el) => {
        el.addEventListener('click', () => mobileDrawer.classList.remove('is-open'));
    });

    // Scroll reveal observer
    const revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.1 }
        );
        revealEls.forEach((el) => observer.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // Initial render
    updateStats();
    renderFilterPills();
    renderProjectGrid();
})();
