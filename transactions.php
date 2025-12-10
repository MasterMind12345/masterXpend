<?php
require_once 'config.php';
$page_title = "Transactions";

$user_id = $_SESSION['user_id'];
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Gestion de la suppression
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    try {
        $deleted = DB::delete('transactions', ['id' => $id, 'user_id' => $user_id]);
        
        if ($deleted) {
            $_SESSION['success_message'] = "Transaction supprimée avec succès!";
        } else {
            $_SESSION['error_message'] = "Erreur lors de la suppression ou transaction non trouvée.";
        }
        
        header('Location: transactions.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur de base de données: " . $e->getMessage();
        header('Location: transactions.php');
        exit();
    }
}

// Gestion de l'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    $amount = floatval($_POST['amount']);
    $description = trim($_POST['description']);
    $type = $_POST['type'];
    $date = $_POST['date'];
    $category_id = $_POST['category_id'] ? intval($_POST['category_id']) : null;
    
    $data = [
        'amount' => $amount,
        'description' => $description,
        'type' => $type,
        'date' => $date,
        'category_id' => $category_id,
        'user_id' => $user_id
    ];
    
    try {
        if ($id) {
            // Mise à jour
            DB::update('transactions', $data, ['id' => $id, 'user_id' => $user_id]);
            $_SESSION['success_message'] = "Transaction mise à jour avec succès!";
        } else {
            // Insertion
            DB::insert('transactions', $data);
            $_SESSION['success_message'] = "Transaction ajoutée avec succès!";
        }
        
        header('Location: transactions.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur: " . $e->getMessage();
        header('Location: transactions.php');
        exit();
    }
}

// Récupérer les transactions
$transactions = DB::fetchAll("
    SELECT t.*, c.name as category_name, c.color as category_color 
    FROM transactions t 
    LEFT JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = :user_id 
    ORDER BY t.date DESC, t.created_at DESC
", ['user_id' => $user_id]);

// Récupérer les catégories pour le formulaire
$categories = DB::fetchAll("SELECT * FROM categories ORDER BY name");

require_once 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1><i class="fas fa-exchange-alt me-2"></i>Transactions</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transactionModal">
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
                                <th>Date</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Montant</th>
                                <th>Catégorie</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($transaction['date'])) ?></td>
                                <td><?= htmlspecialchars($transaction['description']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $transaction['type'] == 'income' ? 'success' : 'danger' ?>">
                                        <?= $transaction['type'] == 'income' ? 'Revenu' : 'Dépense' ?>
                                    </span>
                                </td>
                                <td class="fw-bold <?= $transaction['type'] == 'income' ? 'text-success' : 'text-danger' ?>">
                                    <?= $transaction['type'] == 'income' ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?> FCFA
                                </td>
                                <td>
                                    <?php if ($transaction['category_id']): ?>
                                    <span class="badge" style="background-color: <?= $transaction['category_color'] ?>">
                                        <?= $transaction['category_name'] ?>
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary edit-btn" 
                                            data-id="<?= $transaction['id'] ?>"
                                            data-amount="<?= $transaction['amount'] ?>"
                                            data-description="<?= htmlspecialchars($transaction['description']) ?>"
                                            data-type="<?= $transaction['type'] ?>"
                                            data-date="<?= $transaction['date'] ?>"
                                            data-category-id="<?= $transaction['category_id'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="transactions.php?delete=<?= $transaction['id'] ?>" 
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

<!-- Modal pour ajouter/modifier une transaction -->
<div class="modal fade" id="transactionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Ajouter une transaction</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="transactionForm">
                <input type="hidden" name="id" id="transactionId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="income">Revenu</option>
                            <option value="expense">Dépense</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="amount" class="form-label">Montant</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" required>
                            <span class="input-group-text">FCFA</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control" id="description" name="description">
                    </div>
                    <div class="mb-3">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Catégorie</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">-- Aucune catégorie --</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" data-color="<?= $category['color'] ?>">
                                <?= $category['name'] ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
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
    // Préparer le modal pour l'édition
    const editButtons = document.querySelectorAll('.edit-btn');
    const transactionModal = new bootstrap.Modal(document.getElementById('transactionModal'));
    const modalTitle = document.getElementById('modalTitle');
    const transactionId = document.getElementById('transactionId');
    const transactionForm = document.getElementById('transactionForm');
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            modalTitle.textContent = 'Modifier la transaction';
            transactionId.value = this.dataset.id;
            document.getElementById('amount').value = this.dataset.amount;
            document.getElementById('description').value = this.dataset.description;
            document.getElementById('type').value = this.dataset.type;
            document.getElementById('date').value = this.dataset.date;
            document.getElementById('category_id').value = this.dataset.categoryId || '';
            
            transactionModal.show();
        });
    });
    
    // Réinitialiser le modal pour l'ajout
    transactionModal._element.addEventListener('hidden.bs.modal', function() {
        modalTitle.textContent = 'Ajouter une transaction';
        transactionForm.reset();
        transactionId.value = '';
    });
    
    // Définir la date par défaut à aujourd'hui
    document.getElementById('date').valueAsDate = new Date();
});
</script>

<?php
require_once 'includes/footer.php';
?>