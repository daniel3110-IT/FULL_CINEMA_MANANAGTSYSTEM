<?php
/** Rev. 85 admin_templates: DocumentTemplate list + simple edit (locale variants). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireRecht('templates.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/i18n.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $id = (int)($_POST['id'] ?? 0);
    $body = (string)($_POST['body'] ?? '');
    $subj = (string)($_POST['subject'] ?? '');
    if ($id > 0) {
        pdo()->prepare('UPDATE document_templates SET body_html = ?, subject = ? WHERE id = ?')->execute([$body, $subj, $id]);
        $msg = __t('Vorlage gespeichert.', 'Template saved.');
    }
}
$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $st = pdo()->prepare('SELECT * FROM document_templates WHERE id = ?');
    $st->execute([$editId]); $edit = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$rows = pdo()->query('SELECT id, template_key, kind, locale, name, is_active FROM document_templates ORDER BY kind, template_key, locale')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Dokumentvorlagen', 'Document Templates') ?></h1>
<?php if ($msg !== ''): ?><p class="ch-note"><?= e($msg) ?></p><?php endif; ?>
<table class="ch-table"><thead><tr><th>ID</th><th>Key</th><th>Kind</th><th>Locale</th><th>Name</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= (int)$r['id'] ?></td><td><?= e((string)$r['template_key']) ?></td><td><?= e((string)$r['kind']) ?></td><td><?= e((string)$r['locale']) ?></td><td><?= e((string)$r['name']) ?></td><td><a href="?seite=admin_templates&edit=<?= (int)$r['id'] ?>"><?= __t('Bearbeiten', 'Edit') ?></a></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php if (is_array($edit)): ?>
<h2><?= e((string)$edit['name']) ?></h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
<label>Subject <input name="subject" value="<?= e((string)$edit['subject']) ?>"></label>
<textarea name="body" rows="8" style="width:100%"><?= e((string)$edit['body_html']) ?></textarea>
<button class="ch-btn ch-btn--primary" type="submit"><?= __t('Speichern', 'Save') ?></button></form>
<?php endif; ?>
</section>
