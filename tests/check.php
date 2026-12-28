<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
require __DIR__.'/../src/validator.php';
require __DIR__.'/../src/millionverifier.php';
require __DIR__.'/../src/articles.php';
require __DIR__.'/../src/free_tools.php';
function check(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
check(!mf_billing_enabled() && !mf_full_verification_enabled(), 'Use a clean environment for these tests');
check(mf_validate_email('bad')['status'] === 'invalid', 'Syntax failure');
check(count(mf_articles()) === 42 && count(mf_free_tools()) === 89, 'Library entries missing');
check(count(mf_packs()) === 16 && mf_purchase_pack('invalid') === null, 'Pack lookup');
$_SESSION = [];
$_POST = ['verification_tier'=>'hygiene','pasted_emails'=>'a@example.org,A@example.org ignored b@example.net'];
$user = ['id'=>1, 'credits'=>10, 'verification_credits'=>0];
$plan = mf_list_plan($user);
$token = bin2hex(random_bytes(20));
$preview = mf_list_receipt($plan, $token, true);
check($preview['unique'] === 2 && $preview['duplicates'] === 1 && $preview['ignored'] === 1, 'Preview counts');
check(!isset($preview['display']), 'Unexpected address data');
foreach (['credits'=>9, 'id'=>2] as $key=>$value) {
    mf_list_receipt($plan, $token, true);
    try {
        mf_list_receipt(mf_list_plan([$key=>$value]+$user), $token, false);
        throw new RuntimeException("Changed $key accepted");
    } catch (InvalidArgumentException $expected) {}
}
mf_list_receipt($plan, $token, true);
mf_list_receipt($plan, $token, false);
try {
    mf_list_receipt($plan, $token, false);
    throw new RuntimeException('Replayed confirmation');
} catch (InvalidArgumentException $expected) {}
echo "Offline checks passed.\n";
