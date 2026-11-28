<?php if (!empty($accessDenied)): ?>
    <section class="alert alert-danger" role="alert">
        <h1 class="h4">Administrator access required</h1>
        <p class="mb-0">Your account is not permitted to view database records.</p>
    </section>
<?php else: ?>
    <section class="card feature-card shadow-sm">
        <div class="card-body">
            <h1 class="h3 brand-accent">Admin data dashboard</h1>
            <p class="text-secondary">Read-only view of database tables. Password hashes are hidden.</p>
            <p><?= count($tables) ?> tables found.</p>

            <?php foreach ($tables as $tableName => $rows): ?>
                <?php $columns = $rows ? array_keys($rows[0]) : []; ?>
                <details class="card mb-3">
                    <summary class="card-header">
                        <?= htmlspecialchars((string)$tableName, ENT_QUOTES, 'UTF-8') ?>
                        <span class="text-secondary">(<?= count($rows) ?> rows)</span>
                    </summary>
                    <div class="card-body">
                        <?php if (!$columns): ?>
                            <p class="mb-0 text-secondary">This table is empty.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <?php foreach ($columns as $column): ?>
                                                <th scope="col"><?= htmlspecialchars((string)$column, ENT_QUOTES, 'UTF-8') ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rows as $row): ?>
                                            <tr>
                                                <?php foreach ($columns as $column): ?>
                                                    <?php
                                                    $value = $row[$column] ?? null;
                                                    if ($column === 'password') {
                                                        $displayValue = '[hidden]';
                                                    } elseif ($value === null) {
                                                        $displayValue = '(NULL)';
                                                    } elseif (is_scalar($value)) {
                                                        $displayValue = (string)$value;
                                                    } else {
                                                        $displayValue = (string)json_encode($value);
                                                    }
                                                    ?>
                                                    <td><?= htmlspecialchars($displayValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
