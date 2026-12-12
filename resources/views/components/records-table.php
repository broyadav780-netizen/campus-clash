<?php if ($records && $columns): ?>
    <div class="table-responsive">
        <table class="dashboard-table">
            <thead><tr><?php foreach ($columns as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr><?php foreach ($columns as $key => $label): ?><td><?= e($record[$key] ?? '—') ?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($columns): ?>
    <div class="empty-state compact"><p>No records to show yet.</p></div>
<?php else: ?>
    <div class="dashboard-panel"><p>This section does not have a database-backed workflow yet.</p></div>
<?php endif; ?>
