<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/validator.php';
require dirname(__DIR__) . '/src/millionverifier.php';
require dirname(__DIR__) . '/src/views.php';
require dirname(__DIR__) . '/src/articles.php';
require dirname(__DIR__) . '/src/free_tools.php';

if (strlen((string)mf_config('APP_KEY')) < 32 || !mf_config('DB_DSN') || !mf_config('APP_URL')) {
    http_response_code(503);
    exit('Set APP_KEY, APP_URL and DB_DSN before starting Mail Forge.');
}
mf_security_headers();
mf_session_start();

$path = mf_path();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/suppression/') mf_manage_exclusions(mf_require_user());
if (preg_match('#^/jobs/(\d+)/review/$#',$path,$m)) mf_export_review(mf_require_user(),(int)$m[1]);

if ($path === '/health/') {
    mf_json(['ok' => true, 'service' => 'mailforge', 'version' => MF_VERSION, 'full_verification' => mf_full_verification_enabled()]);
}

if (in_array($path, ['/checkout/', '/purchase-complete/', '/webhooks/stripe/'], true) && !mf_billing_enabled()) {
    mf_json(['error' => 'Billing is disabled on this instance.'], 404);
}

if ($path === '/webhooks/stripe/' && $method === 'POST') {
    mf_handle_stripe_webhook();
}

if ($path === '/logout/' && $method === 'POST') {
    mf_verify_csrf();
    mf_logout();
    mf_redirect('/');
}

if ($path === '/register/' && $method === 'POST') {
    mf_rate_limit('register', 8, 3600);
    mf_verify_csrf();
    mf_register();
}

if ($path === '/login/' && $method === 'POST') {
    mf_rate_limit('login', 12, 900);
    mf_verify_csrf();
    mf_login();
}

if ($path === '/validate/' && $method === 'POST') {
    $user = mf_require_user();
    mf_verify_csrf();
    mf_single_validation($user);
}

if ($path === '/validate/preview/' && $method === 'POST') {
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    $user=mf_require_user();
    mf_verify_csrf();
    try {
        $plan=mf_import_plan($user);
        if($plan['tier']==='full'&&!mf_full_verification_enabled())throw new InvalidArgumentException('Advanced checks are temporarily unavailable. No credits used.');
        mf_json(mf_list_receipt($plan,(string)($_POST['job_request_token']??''),true)+['changes'=>$plan['changes']]);
    } catch (InvalidArgumentException|RuntimeException $e) {
        mf_json(['error'=>$e->getMessage()],422);
    }
}

if ($path === '/jobs/' && $method === 'POST') {
    $user = mf_require_user();
    mf_verify_csrf();
    mf_create_job($user);
}

if ($path === '/notifications/read/' && $method === 'POST') {
    $user = mf_require_user();
    mf_verify_csrf();
    mf_mark_notifications_read($user);
}

if (preg_match('#^/jobs/(\d+)/download/$#', $path, $m)) {
    $user = mf_require_user();
    mf_download_job($user, (int) $m[1], $_GET['filter'] ?? 'all');
}

if (preg_match('#^/jobs/(\d+)/delete/$#', $path, $m) && $method === 'POST') {
    $user = mf_require_user();
    mf_verify_csrf();
    mf_delete_job($user, (int) $m[1]);
}

if (preg_match('#^/jobs/(\d+)/items/(\d+)/$#', $path, $m)) {
    $user = mf_require_user();
    mf_render('Individual email report', mf_job_item_page($user, (int) $m[1], (int) $m[2]));
    exit;
}

if (preg_match('#^/jobs/(\d+)/$#', $path, $m)) {
    $user = mf_require_user();
    mf_render('Validation job', mf_job_page_with_reports($user, (int) $m[1]));
    exit;
}

if ($path === '/jobs/' && $method === 'GET') {
    mf_require_user();
    mf_redirect('/validate/#upload');
}

if (preg_match('#^/results/(\d+)/$#', $path, $m)) {
    $user = mf_require_user();
    mf_render('Email check report', mf_result_page($user, (int) $m[1]));
    exit;
}

if ($path === '/checkout/' && $method === 'POST') {
    $user = mf_require_user();
    mf_verify_csrf();
    mf_start_checkout($user);
}

if ($path === '/purchase-complete/' && $method === 'GET') {
    $user = mf_require_user();
    mf_render('Payment confirmed', mf_purchase_complete_page($user, (string) ($_GET['session_id'] ?? '')));
    exit;
}

if ($path === '/account/delete/' && $method === 'POST') {
    $user = mf_require_user();
    mf_verify_csrf();
    mf_delete_account($user);
}

if (preg_match('#^/free-tools/([a-z0-9-]+)/$#', $path, $match)) {
    $slug = $match[1];
    $tool = mf_free_tools()[$slug] ?? null;
    if ($tool !== null) {
        $result = null;
        if ($method === 'POST' && $slug !== 'duplicate-email-remover') {
            mf_verify_csrf();
            if (!empty($tool['dns']) || str_contains($slug, 'record-')) mf_rate_limit('public-dns-tools', 30, 300);
            $input = $_POST['input'] ?? '';
            $selector = $_POST['selector'] ?? '';
            if (!is_string($input) || !is_string($selector) || strlen($input) > 1000 || strlen($selector) > 253) {
                http_response_code(400);
                $result = ['Enter a single value in each field.', []];
            } else {
                $result = mf_free_tool_check($slug, $input, $selector);
            }
            header('Cache-Control: no-store');
        }
        mf_render($tool['title'], mf_free_tool_page($slug, $tool, $result));
        exit;
    }
}

$routes = [
    '/free-tools/' => ['Free email and DNS tools', fn() => mf_free_tools_hub()],
    '/' => ['Mail Forge', fn() => mf_home_page()],
    '/register/' => ['Create account', fn() => mf_auth_page('register')],
    '/login/' => ['Log in', fn() => mf_auth_page('login')],
    '/dashboard/' => ['Dashboard', fn() => mf_dashboard_ordered_page(mf_require_user())],
    '/validate/' => ['Check emails', fn() => mf_validate_page(mf_require_user())],
    '/pricing/' => ['Pricing', fn() => mf_pricing_page(mf_current_user())],
    '/methodology/' => ['What We Check', fn() => mf_methodology_page()],
    '/how-to-clean-email-list/' => ['How to clean an email list', fn() => mf_clean_list_guide_page()],
    '/changelog/' => ['Changelog', fn() => mf_changelog_page()],
    '/about/' => ['About', fn() => mf_about_page()],
    '/privacy/' => ['Privacy', fn() => mf_policy_page('privacy')],
    '/terms/' => ['Terms', fn() => mf_policy_page('terms')],
    '/acceptable-use/' => ['Acceptable use', fn() => mf_policy_page('acceptable-use')],
    '/refunds/' => ['Refund policy', fn() => mf_policy_page('refunds')],
    '/account/' => ['Account', fn() => mf_account_page(mf_require_user())],
    '/admin/' => ['Operations', fn() => mf_admin_page(mf_require_admin())],
];

$routes['/articles/']=['Email verification and delivery guides', fn()=>mf_articles_hub()];
foreach(mf_articles() as $article) { $routes['/articles/'.$article['slug'].'/']=[$article['title'], fn()=>mf_article_page($article)]; }

if (isset($routes[$path])) {
    [$title, $handler] = $routes[$path];
    mf_render($title, $handler());
    exit;
}

http_response_code(404);
mf_render('Not found', '<section class="empty"><p class="kicker">404</p><h1>That signal is outside the map.</h1><p>Return to Mail Forge and start a new check.</p><a class="button primary" href="/">Return home</a></section>');
