<?php
require_once 'config.php';
$page_title = "Tableau de bord";

$user_id = $_SESSION['user_id'];

$expense_categories = DB::fetchAll("
    SELECT c.name, c.color, SUM(t.amount) as total 
    FROM transactions t 
    JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = :user_id AND t.type = 'expense' AND t.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
    GROUP BY c.id 
    ORDER BY total DESC
", ['user_id' => $user_id]);

$expense_chart_data = [
    'labels' => [],
    'data' => [],
    'colors' => []
];

foreach ($expense_categories as $cat) {
    $expense_chart_data['labels'][] = $cat['name'];
    $expense_chart_data['data'][] = $cat['total'];
    $expense_chart_data['colors'][] = $cat['color'];
}

$monthly_expenses = DB::fetchAll("
    SELECT DATE_FORMAT(date, '%Y-%m') as month, SUM(amount) as total 
    FROM transactions 
    WHERE user_id = :user_id AND type = 'expense' AND date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
    GROUP BY month 
    ORDER BY month
", ['user_id' => $user_id]);

$monthly_chart_data = [
    'labels' => [],
    'data' => []
];

foreach ($monthly_expenses as $expense) {
    $monthly_chart_data['labels'][] = date('M Y', strtotime($expense['month'] . '-01'));
    $monthly_chart_data['data'][] = $expense['total'];
}

$current_month = date('Y-m') . '-01';
$budget_vs_expenses = DB::fetchAll("
    SELECT c.name, b.amount as budget, IFNULL(SUM(t.amount), 0) as expenses 
    FROM budgets b 
    JOIN categories c ON b.category_id = c.id 
    LEFT JOIN transactions t ON t.category_id = c.id AND t.user_id = b.user_id AND t.type = 'expense' 
        AND DATE_FORMAT(t.date, '%Y-%m') = DATE_FORMAT(b.month, '%Y-%m') 
    WHERE b.user_id = :user_id AND b.month = :month 
    GROUP BY c.id, b.amount
", ['user_id' => $user_id, 'month' => $current_month]);

$budget_chart_data = [
    'labels' => [],
    'budgetData' => [],
    'expenseData' => []
];

foreach ($budget_vs_expenses as $item) {
    $budget_chart_data['labels'][] = $item['name'];
    $budget_chart_data['budgetData'][] = $item['budget'];
    $budget_chart_data['expenseData'][] = $item['expenses'];
}

$stats = DB::fetch("
    SELECT 
        (SELECT SUM(amount) FROM transactions WHERE user_id = :user_id AND type = 'income' AND MONTH(date) = MONTH(CURDATE())) as monthly_income,
        (SELECT SUM(amount) FROM transactions WHERE user_id = :user_id AND type = 'expense' AND MONTH(date) = MONTH(CURDATE())) as monthly_expense,
        (SELECT SUM(amount) FROM budgets WHERE user_id = :user_id AND MONTH(month) = MONTH(CURDATE())) as monthly_budget
", ['user_id' => $user_id]);

$savings = $stats['monthly_income'] - $stats['monthly_expense'];
$budget_usage = $stats['monthly_budget'] > 0 ? ($stats['monthly_expense'] / $stats['monthly_budget']) * 100 : 0;

require_once 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-money-bill-wave text-success"></i> Revenus</h5>
                <h2 class="card-text"><?= number_format($stats['monthly_income'], 2) ?> FCFA</h2>
                <p class="text-muted">Ce mois</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-shopping-cart text-danger"></i> Dépenses</h5>
                <h2 class="card-text"><?= number_format($stats['monthly_expense'], 2) ?> FCFA</h2>
                <p class="text-muted">Ce mois</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-piggy-bank text-primary"></i> Économies</h5>
                <h2 class="card-text <?= $savings >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= number_format($savings, 2) ?> FCFA
                </h2>
                <p class="text-muted">Ce mois</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-chart-line text-warning"></i> Budget</h5>
                <h2 class="card-text"><?= number_format($budget_usage, 1) ?>%</h2>
                <div class="progress mt-2" style="height: 10px;">
                    <div class="progress-bar <?= $budget_usage > 100 ? 'bg-danger' : 'bg-success' ?>" 
                         role="progressbar" 
                         style="width: <?= min($budget_usage, 100) ?>%">
                    </div>
                </div>
                <p class="text-muted">Utilisation</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-chart-pie me-2"></i>Dépenses par catégorie</h5>
            </div>
            <div class="card-body">
                <canvas id="expenseChart" height="300" 
                        data-chart-data='<?= json_encode($expense_chart_data) ?>'></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-chart-line me-2"></i>Dépenses mensuelles</h5>
            </div>
            <div class="card-body">
                <canvas id="monthlyChart" height="300" 
                        data-chart-data='<?= json_encode($monthly_chart_data) ?>'></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-balance-scale me-2"></i>Budget vs Dépenses</h5>
            </div>
            <div class="card-body">
                <canvas id="budgetChart" height="300" 
                        data-chart-data='<?= json_encode($budget_chart_data) ?>'></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="fas fa-clock me-2"></i>Dernières transactions</h5>
                <a href="transactions.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Montant</th>
                                <th>Catégorie</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $transactions = DB::fetchAll("
                                SELECT t.*, c.name as category_name, c.color as category_color 
                                FROM transactions t 
                                LEFT JOIN categories c ON t.category_id = c.id 
                                WHERE t.user_id = :user_id 
                                ORDER BY t.date DESC, t.created_at DESC 
                                LIMIT 5
                            ", ['user_id' => $user_id]);
                            
                            foreach ($transactions as $transaction):
                            ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($transaction['date'])) ?></td>
                                <td><?= htmlspecialchars($transaction['description']) ?></td>
                                <td class="<?= $transaction['type'] == 'income' ? 'text-success' : 'text-danger' ?>">
                                    <?= $transaction['type'] == 'income' ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?> FCFA
                                </td>
                                <td>
                                    <?php if ($transaction['category_id']): ?>
                                    <span class="badge" style="background-color: <?= $transaction['category_color'] ?>">
                                        <?= $transaction['category_name'] ?>
                                    </span>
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
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="fas fa-tags me-2"></i>Budgets du mois</h5>
                <a href="budgets.php" class="btn btn-sm btn-outline-primary">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Catégorie</th>
                                <th>Budget</th>
                                <th>Dépenses</th>
                                <th>Reste</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($budget_vs_expenses as $budget): 
                                $remaining = $budget['budget'] - $budget['expenses'];
                                $percentage = $budget['budget'] > 0 ? ($budget['expenses'] / $budget['budget']) * 100 : 0;
                            ?>
                            <tr>
                                <td><?= $budget['name'] ?></td>
                                <td><?= number_format($budget['budget'], 2) ?> FCFA</td>
                                <td><?= number_format($budget['expenses'], 2) ?> FCFA</td>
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
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>