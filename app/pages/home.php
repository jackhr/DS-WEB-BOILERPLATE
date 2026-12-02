<?php
$page = 'home';
$title = 'Site Name';
$description = 'One or two sentences describing the site, for search results and link previews.';
$path = '/';
include __DIR__ . '/../partials/header.php';
?>

    <section>
        <h1>Welcome</h1>
        <p>Page text is plain HTML: edit the words between the tags. Leave anything inside
           <code>&lt;?= ... ?&gt;</code> or <code>&lt;?php ... ?&gt;</code> alone.</p>
    </section>

<?php include __DIR__ . '/../partials/footer.php'; ?>
