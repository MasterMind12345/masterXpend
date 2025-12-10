<?php
require_once 'config.php';
$page_title = "Catégories";

$user_id = $_SESSION['user_id'];
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Gestion de la suppression
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    try {
        // Vérifier si la catégorie est utilisée dans des transactions ou budgets
        $used_in_transactions = DB::fetch("SELECT COUNT(*) as count FROM transactions WHERE category_id = :id", ['id' => $id]);
        $used_in_budgets = DB::fetch("SELECT COUNT(*) as count FROM budgets WHERE category_id = :id", ['id' => $id]);
        
        if ($used_in_transactions['count'] > 0 || $used_in_budgets['count'] > 0) {
            $_SESSION['error_message'] = "Cette catégorie est utilisée dans des transactions ou budgets et ne peut pas être supprimée.";
        } else {
            $deleted = DB::delete('categories', ['id' => $id, 'user_id' => $user_id]);
            
            if ($deleted) {
                $_SESSION['success_message'] = "Catégorie supprimée avec succès!";
            } else {
                $_SESSION['error_message'] = "Erreur lors de la suppression ou catégorie non trouvée.";
            }
        }
        
        header('Location: categories.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur de base de données: " . $e->getMessage();
        header('Location: categories.php');
        exit();
    }
}

// Gestion de l'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    $name = trim($_POST['name']);
    $color = $_POST['color'];
    
    $data = [
        'name' => $name,
        'color' => $color,
        'user_id' => $user_id
    ];
    
    try {
        if ($id) {
            // Mise à jour
            DB::update('categories', $data, ['id' => $id, 'user_id' => $user_id]);
            $_SESSION['success_message'] = "Catégorie mise à jour avec succès!";
        } else {
            // Insertion
            DB::insert('categories', $data);
            $_SESSION['success_message'] = "Catégorie ajoutée avec succès!";
        }
        
        header('Location: categories.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur: " . $e->getMessage();
        header('Location: categories.php');
        exit();
    }
}

// Récupérer les catégories
$categories = DB::fetchAll("SELECT * FROM categories WHERE user_id = :user_id OR user_id IS NULL ORDER BY name", ['user_id' => $user_id]);

// Couleurs prédéfinies
$predefined_colors = [
    '#7C3AED', '#4F46E5', '#1E3A8A', '#D9027D', 
    '#10B981', '#3B82F6', '#A7BED3', '#F59E0B',
    '#EF4444', '#6366F1', '#EC4899', '#14B8A6'
];

require_once 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1><i class="fas fa-tags me-2"></i>Catégories</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal">
                <i class="fas fa-plus me-1"></i> Ajouter
            </button>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Couleur</th>
                                <th>Utilisation</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): 
                                // Compter les transactions et budgets utilisant cette catégorie
                                $transactions_count = DB::fetch("SELECT COUNT(*) as count FROM transactions WHERE category_id = :id", ['id' => $category['id']]);
                                $budgets_count = DB::fetch("SELECT COUNT(*) as count FROM budgets WHERE category_id = :id", ['id' => $category['id']]);
                                $total_usage = $transactions_count['count'] + $budgets_count['count'];
                            ?>
                            <tr>
                                <td><?= $category['name'] ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?= $category['color'] ?>">
                                        <?= $category['color'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $total_usage ?> utilisation<?= $total_usage > 1 ? 's' : '' ?>
                                </td>
                                <td>
                                    <?php if ($category['user_id'] == $user_id || is_null($category['user_id'])): ?>
                                    <button class="btn btn-sm btn-outline-primary edit-btn" 
                                            data-id="<?= $category['id'] ?>"
                                            data-name="<?= htmlspecialchars($category['name']) ?>"
                                            data-color="<?= $category['color'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="categories.php?delete=<?= $category['id'] ?>" 
                                       class="btn btn-sm btn-outline-danger delete-btn">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php else: ?>
                                    <span class="text-muted">Système</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour ajouter/modifier une catégorie -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Ajouter une catégorie</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="categoryForm">
                <input type="hidden" name="id" id="categoryId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="color" class="form-label">Couleur</label>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <?php foreach ($predefined_colors as $color): ?>
                            <div class="color-option" style="background-color: <?= $color ?>;" 
                                 data-color="<?= $color ?>" 
                                 onclick="document.getElementById('color').value = '<?= $color ?>'; 
                                          document.getElementById('color').style.backgroundColor = '<?= $color ?>';">
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="text" class="form-control" id="color" name="color" required 
                               style="background-color: #7C3AED;" 
                               onchange="this.style.backgroundColor = this.value;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.color-option {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.color-option:hover {
    transform: scale(1.1);
    border-color: #ffffff;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Préparer le modal pour l'édition
    const editButtons = document.querySelectorAll('.edit-btn');
    const categoryModal = new bootstrap.Modal(document.getElementById('categoryModal'));
    const modalTitle = document.getElementById('modalTitle');
    const categoryId = document.getElementById('categoryId');
    const categoryForm = document.getElementById('categoryForm');
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            modalTitle.textContent = 'Modifier la catégorie';
            categoryId.value = this.dataset.id;
            document.getElementById('name').value = this.dataset.name;
            document.getElementById('color').value = this.dataset.color;
            document.getElementById('color').style.backgroundColor = this.dataset.color;
            
            categoryModal.show();
        });
    });
    
    // Réinitialiser le modal pour l'ajout
    categoryModal._element.addEventListener('hidden.bs.modal', function() {
        modalTitle.textContent = 'Ajouter une catégorie';
        categoryForm.reset();
        categoryId.value = '';
        document.getElementById('color').style.backgroundColor = '#7C3AED';
    });
});
</script>

<?php
require_once 'includes/footer.php';
?>