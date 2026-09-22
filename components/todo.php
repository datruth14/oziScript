<?php

require "cores/todo.php";

$filter = $_GET['filter'] ?? 'all';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = (int)$_GET['id'];
    if ($action === 'toggle') todo_toggle($id);
    if ($action === 'delete') todo_delete($id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'create' && !empty(trim($_POST['title'] ?? ''))) {
        todo_create($_POST['title'], $_POST['description'] ?? '');
    }
    if ($action === 'update' && !empty(trim($_POST['title'] ?? ''))) {
        todo_update((int)$_POST['id'], $_POST['title'], $_POST['description'] ?? '');
    }
}

$todos = todo_get_all($filter);

ozi_nav_simple(
    brand: '<i class="fas fa-check-circle me-2"></i>oziTodo',
    links: [
        "Home" => linkTo("homepage"),
        "Todo" => linkTo("todo"),
    ]
);

?>

<div class="container py-5" style="min-height: 80vh;">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">

            <div class="text-center mb-5 animate__animated animate__fadeInDown">
                <h1 class="display-5 fw-bold">
                    <i class="fas fa-list-check text-primary me-2"></i> My Tasks
                </h1>
                <p class="lead text-muted">Organize your life, one task at a time</p>
            </div>

            <div class="card border-0 shadow-sm mb-4 animate__animated animate__fadeIn">
                <div class="card-body p-4">
                    <form method="POST" action="<?= linkTo('todo') ?>" class="row g-2">
                        <input type="hidden" name="action" value="create">
                        <div class="col-12 col-md-6">
                            <input type="text" name="title" class="form-control form-control-lg" placeholder="What needs to be done?" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <input type="text" name="description" class="form-control form-control-lg" placeholder="Add a note (optional)">
                        </div>
                        <div class="col-12 col-md-2">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-plus"></i> Add
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="d-flex gap-2 mb-4 animate__animated animate__fadeIn">
                <a href="<?= linkTo('todo') ?>" class="btn <?= $filter === 'all' ? 'btn-dark' : 'btn-outline-secondary' ?> btn-sm rounded-pill px-3">
                    <i class="fas fa-list me-1"></i> All
                </a>
                <a href="<?= linkTo('todo&&filter=pending') ?>" class="btn <?= $filter === 'pending' ? 'btn-dark' : 'btn-outline-secondary' ?> btn-sm rounded-pill px-3">
                    <i class="fas fa-clock me-1"></i> Pending
                </a>
                <a href="<?= linkTo('todo&&filter=completed') ?>" class="btn <?= $filter === 'completed' ? 'btn-dark' : 'btn-outline-secondary' ?> btn-sm rounded-pill px-3">
                    <i class="fas fa-check-circle me-1"></i> Completed
                </a>
            </div>

            <?php if (empty($todos)): ?>
                <div class="text-center py-5 animate__animated animate__fadeIn">
                    <i class="fas fa-clipboard-list text-muted" style="font-size: 4rem;"></i>
                    <h4 class="text-muted mt-3">No tasks yet</h4>
                    <p class="text-muted">Add your first task above!</p>
                </div>
            <?php else: ?>
                <div class="todo-list">
                    <?php foreach ($todos as $todo): 
                        $is_completed = $todo['status'] === 'completed';
                    ?>
                        <div class="card border-0 shadow-sm mb-3 animate__animated animate__fadeInUp todo-item <?= $is_completed ? 'bg-light' : '' ?>">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-start gap-3">
                                    <a href="<?= linkTo('todo&&action=toggle&&id=' . $todo['id'] . '&&filter=' . $filter) ?>" 
                                       class="btn btn-link text-decoration-none p-0 mt-1 <?= $is_completed ? 'text-success' : 'text-secondary' ?>"
                                       style="font-size: 1.5rem;">
                                        <i class="fas <?= $is_completed ? 'fa-circle-check' : 'fa-circle' ?>"></i>
                                    </a>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h5 class="mb-1 <?= $is_completed ? 'text-muted text-decoration-line-through' : '' ?>">
                                                    <?= htmlspecialchars($todo['title']) ?>
                                                </h5>
                                                <?php if (!empty($todo['description'])): ?>
                                                    <p class="mb-2 text-muted small <?= $is_completed ? 'text-decoration-line-through' : '' ?>">
                                                        <?= htmlspecialchars($todo['description']) ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            <span class="badge <?= $is_completed ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> rounded-pill">
                                                <?= $is_completed ? 'Done' : 'Pending' ?>
                                            </span>
                                        </div>
                                        <div class="d-flex gap-2 mt-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" data-bs-target="#editModal"
                                                    data-id="<?= $todo['id'] ?>"
                                                    data-title="<?= htmlspecialchars($todo['title'], ENT_QUOTES) ?>"
                                                    data-description="<?= htmlspecialchars($todo['description'], ENT_QUOTES) ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <a href="<?= linkTo('todo&&action=delete&&id=' . $todo['id'] . '&&filter=' . $filter) ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Delete this task?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit text-primary me-2"></i>Edit Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= linkTo('todo') ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit-id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Title</label>
                        <input type="text" name="title" id="edit-title" class="form-control form-control-lg" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Description</label>
                        <textarea name="description" id="edit-description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('editModal');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('edit-id').value = button.dataset.id;
            document.getElementById('edit-title').value = button.dataset.title;
            document.getElementById('edit-description').value = button.dataset.description;
        });
    }
});
</script>

<?php ozi_footer_clean(copyright: "oziScript Todo App"); ?>
