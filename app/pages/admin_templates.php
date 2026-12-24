<?php
/** Rev. 85 admin_templates: DocumentTemplate list + simple edit (locale variants). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf'] ?? '')) {
    $id = (int)($_POST['id'] ?? 0);
    $body = (string)($_POST['body'] ?? '');
    $subj = (string)($_POST['subject'] ?? '');
    if ($id > 0) {
        pdo()->prepare('UPDATE DocumentTemplate SET BodyHtml = ?, Subject = ? WHERE ID_Template = ?')->execute([$body, $subj, $id]);
        $msg = __('Vorlage gespeichert.', 'Template saved.');
    }
}
$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $st = pdo()->prepare('SELECT * FROM DocumentTemplate WHERE ID_Template = ?');
    $st->execute([$editId]); $edit = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$rows = pdo()->query('SELECT ID_Template, TemplateKey, Kind, Locale, Name, IsActive FROM DocumentTemplate ORDER BY Kind, TemplateKey, Locale')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Dokumentvorlagen', 'Document Templates') ?></h1>
<?php if ($msg !== ''): ?><p class="ch-note"><?= e($msg) ?></p><?php endif; ?>
<table class="ch-table"><thead><tr><th>ID</th><th>Key</th><th>Kind</th><th>Locale</th><th>Name</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= (int)$r['ID_Template'] ?></td><td><?= e((string)$r['TemplateKey']) ?></td><td><?= e((string)$r['Kind']) ?></td><td><?= e((string)$r['Locale']) ?></td><td><?= e((string)$r['Name']) ?></td><td><a href="?seite=admin_templates&edit=<?= (int)$r['ID_Template'] ?>"><?= __t('Bearbeiten', 'Edit') ?></a></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php if (is_array($edit)): ?>
<h2><?= e((string)$edit['Name']) ?></h2>
<form method="post"><?= csrf_token() ?><input type="hidden" name="id" value="<?= (int)$edit['ID_Template'] ?>">
<label>Subject <input name="subject" value="<?= e((string)$edit['Subject']) ?>"></label>
<textarea name="body" rows="8" style="width:100%"><?= e((string)$edit['BodyHtml']) ?></textarea>
<button class="ch-btn ch-btn--primary" type="submit"><?= __t('Speichern', 'Save') ?></button></form>
<?php endif; ?>
</section>
