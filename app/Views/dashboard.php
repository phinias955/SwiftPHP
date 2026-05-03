<?php
$title = 'Dashboard';
$user  = \Core\Auth\Auth::user();

use App\Models\Transaction;

$recentTx    = Transaction::forUser($user['id'] ?? 0, 5);
$totalPaid   = Transaction::totalAmount('completed');
$pendingCount = count(Transaction::pending());
?>

<div class="dashboard-wrap">
    <div class="page-header">
        <h2>Welcome back, <?= e($user['name'] ?? 'User') ?></h2>
        <a href="<?= e(url('pay')) ?>" class="btn-primary">+ New Payment</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Paid</div>
            <div class="stat-value"><?= tzs($totalPaid) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?= $pendingCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Account</div>
            <div class="stat-value" style="font-size:1rem"><?= e($user['email'] ?? '') ?></div>
        </div>
    </div>

    <div class="section-title">Recent Transactions</div>

    <?php if (empty($recentTx)): ?>
        <p class="text-muted">No transactions yet. <a href="<?= e(url('pay')) ?>">Make your first payment →</a></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Phone</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentTx as $tx): ?>
                    <tr>
                        <td><code><?= e($tx['reference']) ?></code></td>
                        <td><?= e($tx['phone']) ?></td>
                        <td><?= tzs((float) $tx['amount']) ?></td>
                        <td>
                            <span class="status-chip status-<?= e($tx['status']) ?>">
                                <?= e(ucfirst($tx['status'])) ?>
                            </span>
                        </td>
                        <td><?= e($tx['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
