<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../src/bootstrap.php';

[$script, $action, $id, $amount] = array_pad($argv, 4, '');
if (!ctype_digit($id) || (int)$id < 1 || !in_array($action, ['promote', 'simple', 'advanced'], true)
    || ($action !== 'promote' && (!ctype_digit($amount) || $amount < 1 || $amount > 1000000))) {
    fwrite(STDERR, "Usage: php ops/operator.php promote USER_ID | simple USER_ID COUNT | advanced USER_ID COUNT\n");
    exit(2);
}
$db = mf_db();
$db->beginTransaction();
$stmt = $db->prepare("SELECT id FROM users WHERE id=? AND status='active' FOR UPDATE");
$stmt->execute([$id]);
if (!$stmt->fetchColumn()) throw new RuntimeException('No active account with this ID.');
if ($action === 'promote') {
    $db->prepare("UPDATE users SET role='admin' WHERE id=?")->execute([$id]);
} else {
    [$column, $ledger] = $action === 'simple'
        ? ['credits', 'credit_ledger'] : ['verification_credits', 'verification_credit_ledger'];
    $db->prepare("UPDATE users SET $column=$column+? WHERE id=?")->execute([$amount, $id]);
    $db->prepare("INSERT INTO $ledger(user_id, amount, kind, description) VALUES (?, ?, 'adjustment', 'Local operator grant')")
       ->execute([$id, $amount]);
}
$db->commit();
echo "Updated account $id ($action).\n";
