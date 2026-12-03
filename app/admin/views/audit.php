<?php /** @var list<array<string,mixed>> $rows @var int $page @var bool $hasMore */ ?>
<section class="card">
    <h1>Audit log</h1>
    <table class="audit">
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['created_at']) ?></td>
                <td><?= e($row['admin_name'] ?? ($row['admin_id'] ? '#' . $row['admin_id'] : '—')) ?></td>
                <td><?= e($row['action']) ?></td>
                <td><?= e(trim(($row['entity_type'] ?? '') . ' ' . ($row['entity_id'] ?? ''))) ?></td>
                <td><code><?= e($row['details'] ?? '') ?></code></td>
                <td><?= e($row['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="pager">
        <?php if ($page > 1): ?><a href="/admin/audit?page=<?= e($page - 1) ?>">← Newer</a><?php endif; ?>
        <?php if ($hasMore): ?><a href="/admin/audit?page=<?= e($page + 1) ?>">Older →</a><?php endif; ?>
    </p>
</section>
