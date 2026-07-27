/**
 * TaskNova — Tasks: AJAX search, filter, pagination, CRUD, CSV export
 */
const tbody = document.getElementById('tasksTableBody');
const pagination = document.getElementById('tasksPagination');
const searchInput = document.getElementById('searchInput');
const filterStatus = document.getElementById('filterStatus');
const filterPriority = document.getElementById('filterPriority');
const filterProject = document.getElementById('filterProject');
const taskModalEl = document.getElementById('taskModal');
const taskModal = new bootstrap.Modal(taskModalEl);
const taskForm = document.getElementById('taskForm');

const I18N = window.TASKS_I18N || {
  statusLabels: {}, priorityLabels: {}, noDueDate: '—', emptyTitle: 'No tasks match your filters',
  emptySub: 'Try clearing search or filters.', loadFailed: 'Failed to load tasks.',
  couldNotLoad: 'Could not load task.', confirmDelete: 'Delete this task? This cannot be undone.',
  newTask: 'New task', editTask: 'Edit task',
};

let currentPage = 1;
let searchTimer = null;

async function loadTasks(page = 1) {
  currentPage = page;
  tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5"><div class="spinner-border text-primary"></div></td></tr>`;

  const params = new URLSearchParams({
    search: searchInput.value.trim(),
    status: filterStatus.value,
    priority: filterPriority.value,
    project_id: filterProject.value,
    page,
  });

  try {
    const res = await fetch(`${APP_URL}/api/tasks_list.php?${params.toString()}`);
    const data = await res.json();
    renderTasks(data.tasks);
    renderPagination(data.page, data.total_pages);
  } catch (e) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${I18N.loadFailed}</td></tr>`;
  }
}

function renderTasks(tasks) {
  if (!tasks.length) {
    tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state"><i class="bi bi-search"></i><div class="empty-state-title">${I18N.emptyTitle}</div><div class="empty-state-sub">${I18N.emptySub}</div></div></td></tr>`;
    return;
  }
  tbody.innerHTML = tasks.map(t => `
    <tr>
      <td><a href="${APP_URL}/tasks/view.php?id=${t.task_id}" class="task-title-link">${escapeHtml(t.title)}</a></td>
      <td>${escapeHtml(t.project_name)}</td>
      <td><span class="badge-priority priority-${t.priority}">${I18N.priorityLabels[t.priority] || capitalize(t.priority)}</span></td>
      <td><span class="badge-status status-${t.status}">${I18N.statusLabels[t.status] || capitalize(t.status.replace('_',' '))}</span></td>
      <td>${t.due_date ? formatDate(t.due_date) : I18N.noDueDate}</td>
      <td class="text-end">
        <button class="btn btn-sm btn-outline-secondary edit-task-btn" data-id="${t.task_id}"><i class="bi bi-pencil"></i></button>
        <button class="btn btn-sm btn-outline-danger delete-task-btn" data-id="${t.task_id}"><i class="bi bi-trash"></i></button>
      </td>
    </tr>`).join('');
}

function renderPagination(page, totalPages) {
  if (totalPages <= 1) { pagination.innerHTML = ''; return; }
  let html = '';
  for (let i = 1; i <= totalPages; i++) {
    html += `<li class="page-item ${i === page ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
  }
  pagination.innerHTML = html;
  pagination.querySelectorAll('.page-link').forEach(link => {
    link.addEventListener('click', (e) => { e.preventDefault(); loadTasks(parseInt(link.dataset.page)); });
  });
}

/* ---- Search (debounced) + filters ---- */
searchInput.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadTasks(1), 350);
});
[filterStatus, filterPriority, filterProject].forEach(el => el.addEventListener('change', () => loadTasks(1)));

/* ---- Create / Edit form submit ---- */
taskForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const formData = new FormData(taskForm);
  formData.append('csrf_token', CSRF_TOKEN);
  const isEdit = document.getElementById('task_id').value !== '';
  formData.append('action', isEdit ? 'update' : 'create');

  const res = await fetch(`${APP_URL}/api/task_crud.php`, { method: 'POST', body: formData });
  const data = await res.json();
  showToast(data.message, data.success ? 'success' : 'danger');
  if (data.success) {
    taskModal.hide();
    taskForm.reset();
    document.getElementById('task_id').value = '';
    loadTasks(currentPage);
  }
});

/* ---- Reset modal to "create" mode when opened via New Task button ---- */
document.getElementById('newTaskBtn').addEventListener('click', () => {
  taskForm.reset();
  document.getElementById('task_id').value = '';
  document.getElementById('taskModalTitle').textContent = I18N.newTask;
});

/* ---- Edit / Delete (event delegation) ---- */
tbody.addEventListener('click', async (e) => {
  const editBtn = e.target.closest('.edit-task-btn');
  const delBtn = e.target.closest('.delete-task-btn');

  if (editBtn) {
    const id = editBtn.dataset.id;
    const res = await fetch(`${APP_URL}/api/task_crud.php?action=get&task_id=${id}`);
    const data = await res.json();
    if (!data.success) { showToast(I18N.couldNotLoad, 'danger'); return; }
    const t = data.task;
    document.getElementById('task_id').value = t.task_id;
    document.getElementById('title').value = t.title;
    document.getElementById('description').value = t.description || '';
    document.getElementById('project_id').value = t.project_id;
    document.getElementById('due_date').value = t.due_date || '';
    document.getElementById('priority').value = t.priority;
    document.getElementById('status').value = t.status;
    document.getElementById('taskModalTitle').textContent = I18N.editTask;
    taskModal.show();
  }

  if (delBtn) {
    if (!confirm(I18N.confirmDelete)) return;
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('task_id', delBtn.dataset.id);
    formData.append('csrf_token', CSRF_TOKEN);
    const res = await fetch(`${APP_URL}/api/task_crud.php`, { method: 'POST', body: formData });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'danger');
    if (data.success) loadTasks(currentPage);
  }
});

/* ---- CSV export ---- */
document.getElementById('exportCsvBtn').addEventListener('click', () => {
  window.location.href = `${APP_URL}/api/export_csv.php`;
});

/* ---- Helpers ---- */
function capitalize(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
function formatDate(d) { return new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }

loadTasks(1);

// Open modal automatically if ?new=1
if (new URLSearchParams(location.search).get('new') === '1') {
  taskModal.show();
}
