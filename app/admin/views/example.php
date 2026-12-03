<?php /** @var list<array{id:int,name:string}> $rows */ ?>
<section class="card">
    <h1>Example</h1>
    <table>
        <thead><tr><th>#</th><th>Name</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr><td><?= e($row['id']) ?></td><td><?= e($row['name']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="card narrow">
    <h2>Save something</h2>
    <form method="post" action="/admin/example">
        <?= csrf_field() ?>
        <label>Name <input type="text" name="name" required maxlength="191"></label>
        <button type="submit">Save</button>
    </form>
</section>
