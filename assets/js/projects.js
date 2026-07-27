/**
 * TaskNova — Projects: AJAX live search, filter, pagination, and create.
 * No page refresh — the grid is hydrated from api/projects_list.php.
 */
const grid         = document.getElementById('projectsGrid');
const pagination   = document.getElementById('projectsPagination');
const searchInput  = document.getElementById('projectSearch');
const statusSelect = document.getElementById('projectStatus');
const projectForm  = document.getElementById('projectForm');
const projectModal = new bootstrap.Modal(document.getElementById('projectModal'));

const I18N = window.PROJECTS_I18N || {
  tasksDone: '{done}/{total} tasks done', duePrefix: 'Due {date}', noDueDate: '—',
  emptyTitle: 'No projects yet', emptySub: 'Create your first one to get started.',
  loadFailed: 'Failed to load projects.',
};

const STATUS_LABELS = (window.PROJECTS_I18N && window.PROJECTS_I18N.statusLabels)
  || { active: 'Active', on_hold: 'On hold', completed: 'Completed', archived: 'Archived' };
const STATUS_BADGE  = { active: 'in_progress', completed: 'done', on_hold: 'todo', archived: 'todo' };

let currentPage = 1;
let searchTimer = null;

async function loadProjects(page = 1) {
  currentPage = page;
  grid.innerHTML = `<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>`;

  const params = new URLSearchParams({
    search: searchInput.value.trim(),
    status: statusSelect.value,
    page,
  });

  try {
    const res = await fetch(`${APP_URL}/api/projects_list.php?${params.toString()}`);
    const data = await res.json();
    renderProjects(data.projects);
    renderPagination(data.page, data.total_pages);
  } catch (e) {
    grid.innerHTML = `<div class="col-12 text-center text-danger py-4">${I18N.loadFailed}</div>`;
  }
}

function renderProjects(projects) {
  if (!projects.length) {
    grid.innerHTML = `<div class="col-12 empty-state"><i class="bi bi-kanban"></i>
      <div class="empty-state-title">${I18N.emptyTitle}</div>
      <div class="empty-state-sub">${I18N.emptySub}</div></div>`;
    return;
  }
  grid.innerHTML = projects.map(p => {
    const raw  = (p.description || '').slice(0, 90);
    const desc = escapeHtml(raw) + ((p.description || '').length > 90 ? '…' : '');
    const done = I18N.tasksDone.replace('{done}', p.done_count).replace('{total}', p.task_count);
    const due  = p.due_date ? I18N.duePrefix.replace('{date}', formatDate(p.due_date)) : I18N.noDueDate;
    const badge = STATUS_BADGE[p.status] || 'todo';
    const label = STATUS_LABELS[p.status] || p.status;
    return `<div class="col-md-6 col-xl-4">
      <div class="app-card project-card">
        <div class="d-flex justify-content-between align-items-start">
          <h5 class="mb-1">${escapeHtml(p.project_name)}</h5>
          <span class="badge-status status-${badge}">${escapeHtml(label)}</span>
        </div>
        <p class="text-muted small mb-3">${desc}</p>
        <div class="progress mb-2" style="height:6px"><div class="progress-bar" style="width:${p.progress}%"></div></div>
        <div class="d-flex justify-content-between small text-muted"><span>${done}</span><span>${due}</span></div>
      </div>
    </div>`;
  }).join('');
}

function renderPagination(page, totalPages) {
  if (totalPages <= 1) { pagination.innerHTML = ''; return; }
  let html = '';
  for (let i = 1; i <= totalPages; i++) {
    html += `<li class="page-item ${i === page ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
  }
  pagination.innerHTML = html;
  pagination.querySelectorAll('.page-link').forEach(link => {
    link.addEventListener('click', (e) => { e.preventDefault(); loadProjects(parseInt(link.dataset.page)); });
  });
}

/* ---- Debounced live search + filter ---- */
searchInput.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadProjects(1), 350);
});
statusSelect.addEventListener('change', () => loadProjects(1));

/* ---- Create (AJAX) — refreshes the list in place, no reload ---- */
projectForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const formData = new FormData(projectForm);
  formData.append('action', 'create');
  formData.append('csrf_token', CSRF_TOKEN);

  const res = await fetch(`${APP_URL}/api/project_crud.php`, { method: 'POST', body: formData });
  const data = await res.json();
  showToast(data.message, data.success ? 'success' : 'danger');
  if (data.success) {
    projectModal.hide();
    projectForm.reset();
    loadProjects(1);
  }
});

/* ---- Helpers ---- */
function escapeHtml(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }
function formatDate(d) { return new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }

/* ---- Initial load ---- */
loadProjects(1);
