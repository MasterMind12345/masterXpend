<?php
require_once 'config.php';
$page_title = "Budgets";

$user_id = $_SESSION['user_id'];
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);


if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    try {
        $deleted = DB::delete('budgets', ['id' => $id, 'user_id' => $user_id]);
        
        if ($deleted) {
            $_SESSION['success_message'] = "Budget supprimé avec succès!";
        } else {
            $_SESSION['error_message'] = "Erreur lors de la suppression ou budget non trouvé.";
        }
        
        header('Location: budgets.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur de base de données: " . $e->getMessage();
        header('Location: budgets.php');
        exit();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    $amount = floatval($_POST['amount']);
    $category_id = intval($_POST['category_id']);
    $month = $_POST['month'];
    
    $data = [
        'amount' => $amount,
        'category_id' => $category_id,
        'month' => $month,
        'user_id' => $user_id
    ];
    
    try {
        if ($id) {
            // Mise à jour
            DB::update('budgets', $data, ['id' => $id, 'user_id' => $user_id]);
            $_SESSION['success_message'] = "Budget mis à jour avec succès!";
        } else {
            // Insertion
            DB::insert('budgets', $data);
            $_SESSION['success_message'] = "Budget ajouté avec succès!";
        }
        
        header('Location: budgets.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur: " . $e->getMessage();
        header('Location: budgets.php');
        exit();
    }
}


$budgets = DB::fetchAll("
    SELECT b.*, c.name as category_name, c.color as category_color 
    FROM budgets b 
    JOIN categories c ON b.category_id = c.id 
    WHERE b.user_id = :user_id 
    ORDER BY b.month DESC, c.name
", ['user_id' => $user_id]);

$categories = DB::fetchAll("SELECT * FROM categories ORDER BY name");

require_once 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1><i class="fas fa-chart-pie me-2"></i>Budgets</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#budgetModal">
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
                                <th>Mois</th>
                                <th>Catégorie</th>
                                <th>Montant</th>
                                <th>Dépenses</th>
                                <th>Reste</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($budgets as $budget): 
                                // Calculer les dépenses pour ce budget
                                $expenses = DB::fetch("
                                    SELECT SUM(amount) as total 
                                    FROM transactions 
                                    WHERE user_id = :user_id 
                                    AND category_id = :category_id 
                                    AND type = 'expense' 
                                    AND DATE_FORMAT(date, '%Y-%m') = DATE_FORMAT(:month, '%Y-%m')
                                ", [
                                    'user_id' => $user_id,
                                    'category_id' => $budget['category_id'],
                                    'month' => $budget['month']
                                ]);
                                
                                $expenses_total = $expenses['total'] ?? 0;
                                $remaining = $budget['amount'] - $expenses_total;
                                $percentage = $budget['amount'] > 0 ? ($expenses_total / $budget['amount']) * 100 : 0;
                            ?>
                            <tr>
                                <td><?= date('m/Y', strtotime($budget['month'])) ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?= $budget['category_color'] ?>">
                                        <?= $budget['category_name'] ?>
                                    </span>
                                </td>
                                <td><?= number_format($budget['amount'], 2) ?> FCFA</td>
                                <td><?= number_format($expenses_total, 2) ?> FCFA</td>
                                <td>
                                    <span class="<?= $remaining >= 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= number_format($remaining, 2) ?> FCFA
                                    </span>
                                    <div class="progress mt-1" style="height: 5px;">
                                        <div class="progress-bar <?= $percentage > 100 ? 'bg-danger' : 'bg-success' ?>" 
                                             role="progressbar" 
                                             style="width: <?= min($percentage, 100) ?>%">
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary edit-btn" 
                                            data-id="<?= $budget['id'] ?>"
                                            data-amount="<?= $budget['amount'] ?>"
                                            data-category-id="<?= $budget['category_id'] ?>"
                                            data-month="<?= $budget['month'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="budgets.php?delete=<?= $budget['id'] ?>" 
                                       class="btn btn-sm btn-outline-danger delete-btn">
                                        <i class="fas fa-trash"></i>
                                    </a>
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


<div class="modal fade" id="budgetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Ajouter un budget</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="budgetForm">
                <input type="hidden" name="id" id="budgetId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="month" class="form-label">Mois</label>
                        <input type="month" class="form-control" id="month" name="month" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Catégorie</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">-- Sélectionner une catégorie --</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" data-color="<?= $category['color'] ?>">
                                <?= $category['name'] ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="amount" class="form-label">Montant</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" required>
                            <span class="input-group-text">FCFA</span>
                        </div>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
 
    const editButtons = document.querySelectorAll('.edit-btn');
    const budgetModal = new bootstrap.Modal(document.getElementById('budgetModal'));
    const modalTitle = document.getElementById('modalTitle');
    const budgetId = document.getElementById('budgetId');
    const budgetForm = document.getElementById('budgetForm');
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            modalTitle.textContent = 'Modifier le budget';
            budgetId.value = this.dataset.id;
            document.getElementById('amount').value = this.dataset.amount;
            document.getElementById('category_id').value = this.dataset.categoryId;
            document.getElementById('month').value = this.dataset.month;
            
            budgetModal.show();
        });
    });
    
    // Réinitialiser le modal pour l'ajout
    budgetModal._element.addEventListener('hidden.bs.modal', function() {
        modalTitle.textContent = 'Ajouter un budget';
        budgetForm.reset();
        budgetId.value = '';
        
        // Définir le mois par défaut au mois courant
        const now = new Date();
        document.getElementById('month').value = now.toISOString().slice(0, 7);
    });
    
    // Définir le mois par défaut au mois courant
    const now = new Date();
    document.getElementById('month').value = now.toISOString().slice(0, 7);
});
</script>

<?php
require_once 'includes/footer.php';
?>