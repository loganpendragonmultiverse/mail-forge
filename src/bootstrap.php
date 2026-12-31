<?php
declare(strict_types=1);

const MF_ROOT = __DIR__ . '/..';
const MF_VERSION = '2.2.0';
require_once __DIR__.'/list_review.php';
require_once __DIR__.'/audience.php';
const MF_LEGAL_VERSION = '2026-08-25';
const MF_REMEMBER_COOKIE = 'mailforge_remember';
const MF_REMEMBER_SECONDS = 2592000;

ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (Throwable $e): never {
    error_log('[MailForge] ' . $e::class . ': ' . $e->getMessage());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><meta name="robots" content="noindex"><style>body{background:#08110f;color:#e9f4ef;font:16px system-ui;padding:10vw}main{max-width:640px}</style><main><p>MAIL FORGE</p><h1>The forge needs a moment.</h1><p>The error was recorded. Please try again shortly.</p><a href="/" style="color:#79e7ba">Return home</a></main>';
    exit;
});

function mf_env(): array {
    static $env;
    if (is_array($env)) return $env;
    $file = getenv('MAILFORGE_ENV_FILE') ?: MF_ROOT . '/.env';
    $env = [];
    if (is_readable($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"");
        }
    }
    return $env;
}

function mf_config(string $key, mixed $default = null): mixed { return mf_env()[$key] ?? getenv($key) ?: $default; }

function mf_db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO((string) mf_config('DB_DSN'), (string) mf_config('DB_USER'), (string) mf_config('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

function mf_security_headers(): void {
    $indexable=['/','/methodology/','/how-to-clean-email-list/','/pricing/','/about/','/privacy/','/terms/','/acceptable-use/','/refunds/'];
    $indexable[]='/changelog/';
    $robots=in_array(mf_path(),$indexable,true)?'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1':'noindex, nofollow, noarchive, nosnippet';
    header('X-Robots-Tag: '.$robots);
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; connect-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; frame-src 'self' blob:; base-uri 'none'; form-action 'self' https://checkout.stripe.com; frame-ancestors 'none'");
}

function mf_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.gc_maxlifetime', '43200');
    session_name('mailforge_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function mf_path(): string {
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $path = '/' . trim(rawurldecode($path), '/');
    return $path === '/' ? '/' : $path . '/';
}
function mf_e(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function mf_redirect(string $to, int $status = 303): never { header('Location: ' . $to, true, $status); exit; }
function mf_json(array $data, int $status = 200): never { http_response_code($status); header('Content-Type: application/json'); header('Cache-Control: no-store'); echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); exit; }

function mf_csrf(): string { mf_session_start(); if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return (string) $_SESSION['csrf']; }
function mf_verify_csrf(): void { $v = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')); if ($v === '' || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $v)) { mf_flash('error', 'Your session expired. Please try again.'); mf_redirect(mf_path()); } }
function mf_flash(string $type, string $message): void { $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; }
function mf_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return is_array($f) ? $f : []; }

function mf_consume_job_request_token(string$token): bool {
    mf_session_start();$tokens=is_array($_SESSION['job_request_tokens']??null)?$_SESSION['job_request_tokens']:[];
    foreach($tokens as$key=>$created)if((int)$created<time()-3600)unset($tokens[$key]);
    if(!preg_match('/^[a-f0-9]{32,64}$/D',$token))return false;
    if(array_key_exists($token,$tokens))return false;
    while(count($tokens)>=24)array_shift($tokens);
    $tokens[$token]=time();$_SESSION['job_request_tokens']=$tokens;return true;
}

function mf_remember_cookie_options(int $expires): array { return ['expires'=>$expires,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']; }
function mf_clear_remember_cookie(): void { setcookie(MF_REMEMBER_COOKIE,'',mf_remember_cookie_options(time()-3600)); unset($_COOKIE[MF_REMEMBER_COOKIE]); }
function mf_issue_remember_token(int $userId): void {
    $selector=bin2hex(random_bytes(12));$validator=bin2hex(random_bytes(32));$expires=time()+MF_REMEMBER_SECONDS;
    $ua=hash('sha256',(string)($_SERVER['HTTP_USER_AGENT']??''));
    mf_db()->prepare('DELETE FROM remember_tokens WHERE user_id=? OR expires_at<UTC_TIMESTAMP()')->execute([$userId]);
    mf_db()->prepare('INSERT INTO remember_tokens(user_id,selector,validator_hash,user_agent_hash,expires_at) VALUES(?,?,?,?,FROM_UNIXTIME(?))')->execute([$userId,$selector,hash('sha256',$validator),$ua,$expires]);
    setcookie(MF_REMEMBER_COOKIE,$selector.'.'.$validator,mf_remember_cookie_options($expires));
    $_COOKIE[MF_REMEMBER_COOKIE]=$selector.'.'.$validator;
}
function mf_revoke_remember_token(): void {
    $parts=explode('.',(string)($_COOKIE[MF_REMEMBER_COOKIE]??''),2);
    if(count($parts)===2&&preg_match('/^[a-f0-9]{24}$/',$parts[0]))mf_db()->prepare('UPDATE remember_tokens SET revoked_at=UTC_TIMESTAMP() WHERE selector=?')->execute([$parts[0]]);
    mf_clear_remember_cookie();
}
function mf_restore_remembered_user(): int {
    $parts=explode('.',(string)($_COOKIE[MF_REMEMBER_COOKIE]??''),2);
    if(count($parts)!==2||!preg_match('/^[a-f0-9]{24}$/',$parts[0])||!preg_match('/^[a-f0-9]{64}$/',$parts[1])){if(!empty($_COOKIE[MF_REMEMBER_COOKIE]))mf_clear_remember_cookie();return 0;}
    $s=mf_db()->prepare('SELECT t.*,u.status FROM remember_tokens t JOIN users u ON u.id=t.user_id WHERE t.selector=? AND t.revoked_at IS NULL AND t.expires_at>UTC_TIMESTAMP()');$s->execute([$parts[0]]);$token=$s->fetch();
    $ua=hash('sha256',(string)($_SERVER['HTTP_USER_AGENT']??''));
    if(!$token||!hash_equals((string)$token['validator_hash'],hash('sha256',$parts[1]))||!hash_equals((string)$token['user_agent_hash'],$ua)||$token['status']!=='active'){if($token)mf_db()->prepare('UPDATE remember_tokens SET revoked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$token['id']]);mf_clear_remember_cookie();return 0;}
    mf_db()->prepare('UPDATE remember_tokens SET last_used_at=UTC_TIMESTAMP() WHERE id=?')->execute([$token['id']]);
    $_SESSION['user_id']=(int)$token['user_id'];session_regenerate_id(true);mf_audit('login.remembered',(int)$token['user_id']);return(int)$token['user_id'];
}

function mf_current_user(): ?array {
    static $memo = false, $user = null;
    if ($memo) return $user;
    $memo = true;
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if(!$id)$id=mf_restore_remembered_user();
    if (!$id) return null;
    $s = mf_db()->prepare('SELECT * FROM users WHERE id=? AND status="active"'); $s->execute([$id]);
    $user = $s->fetch() ?: null;
    return $user;
}
function mf_require_user(): array { $u = mf_current_user(); if (!$u) { mf_flash('notice', 'Log in to continue.'); mf_redirect('/login/'); } return $u; }
function mf_require_admin(): array { $u = mf_require_user(); if ($u['role'] !== 'admin') { http_response_code(403); mf_render('Not authorized', '<section class="empty"><h1>Operator access only.</h1></section>'); exit; } return $u; }

function mf_rate_limit(string $bucket, int $limit, int $seconds): void {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $key = hash('sha256', $bucket . '|' . $ip . '|' . mf_config('APP_KEY'));
    $db = mf_db(); $db->exec('DELETE FROM rate_limits WHERE expires_at < UTC_TIMESTAMP()');
    $s = $db->prepare('SELECT hits FROM rate_limits WHERE bucket_key=?'); $s->execute([$key]); $row = $s->fetch();
    if (!$row) { $s=$db->prepare('INSERT INTO rate_limits(bucket_key,hits,expires_at) VALUES(?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? SECOND))'); $s->execute([$key,$seconds]); return; }
    if ((int)$row['hits'] >= $limit) mf_json(['ok'=>false,'error'=>'Rate limit reached. Try again later.'],429);
    $db->prepare('UPDATE rate_limits SET hits=hits+1 WHERE bucket_key=?')->execute([$key]);
}

function mf_audit(string $event, ?int $userId = null, array $data = []): void {
    $ip = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'cli') . mf_config('APP_KEY'));
    mf_db()->prepare('INSERT INTO audit_events(user_id,event_type,ip_hash,payload) VALUES(?,?,?,?)')->execute([$userId,$event,$ip,$data?json_encode($data,JSON_UNESCAPED_SLASHES):null]);
}

function mf_register(): never {
    $email = strtolower(trim((string)($_POST['email'] ?? ''))); $name = trim((string)($_POST['name'] ?? '')); $password=(string)($_POST['password'] ?? '');
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($name)<2 || mb_strlen($password)<12 || empty($_POST['terms']) || empty($_POST['authority'])) { mf_flash('error','Complete every field, use a valid email and a 12-character password, and accept both attestations.'); mf_redirect('/register/'); }
    // Registration does not prove ownership of an operator address.
    $role = 'user';
    try { $s=mf_db()->prepare('INSERT INTO users(email,name,password_hash,role,credits,legal_version,authority_attested_at) VALUES(?,?,?,?,10,?,UTC_TIMESTAMP())'); $s->execute([$email,$name,password_hash($password,PASSWORD_DEFAULT),$role,MF_LEGAL_VERSION]); $id=(int)mf_db()->lastInsertId(); }
    catch (PDOException $e) { if ((int)$e->errorInfo[1]===1062) { mf_flash('error','An account already exists for that email.'); mf_redirect('/login/'); } throw $e; }
    $_SESSION['user_id']=$id; session_regenerate_id(true); if(!empty($_POST['remember']))mf_issue_remember_token($id); mf_audit('account.created',$id,['remembered'=>!empty($_POST['remember'])]); mf_flash('success','Account created with 10 free checks.'); mf_redirect('/dashboard/');
}
function mf_login(): never {
    $email=strtolower(trim((string)($_POST['email']??''))); $s=mf_db()->prepare('SELECT * FROM users WHERE email=? AND status="active"'); $s->execute([$email]); $u=$s->fetch();
    if(!$u || !password_verify((string)($_POST['password']??''),$u['password_hash'])) { mf_audit('login.failed',null,['email_hash'=>hash('sha256',$email)]); mf_flash('error','Email or password is incorrect.'); mf_redirect('/login/'); }
    $_SESSION['user_id']=(int)$u['id']; session_regenerate_id(true); if(!empty($_POST['remember']))mf_issue_remember_token((int)$u['id']);else mf_revoke_remember_token(); mf_db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$u['id']]); mf_audit('login.succeeded',(int)$u['id'],['remembered'=>!empty($_POST['remember'])]); mf_redirect('/dashboard/');
}
function mf_logout(): void { $id=(int)($_SESSION['user_id']??0); mf_revoke_remember_token(); $_SESSION=[]; session_destroy(); if($id) mf_audit('logout',$id); }

function mf_encrypt_secret(string $plain): string {$key=hash('sha256',(string)mf_config('APP_KEY'),true);$iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag);if($cipher===false)throw new RuntimeException('Secret encryption failed.');return base64_encode($iv.$tag.$cipher);}
function mf_decrypt_secret(string $encoded): string {$raw=base64_decode($encoded,true);if($raw===false||strlen($raw)<29)return'';$iv=substr($raw,0,12);$tag=substr($raw,12,16);$cipher=substr($raw,28);$plain=openssl_decrypt($cipher,'aes-256-gcm',hash('sha256',(string)mf_config('APP_KEY'),true),OPENSSL_RAW_DATA,$iv,$tag);return$plain===false?'':$plain;}
function mf_public_webhook_target(string $url): ?array {
    $p=parse_url($url);if(!is_array($p)||strtolower((string)($p['scheme']??''))!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||(isset($p['port'])&&(int)$p['port']!==443))return null;
    $host=strtolower(rtrim((string)$p['host'],'.'));$ips=[];if(filter_var($host,FILTER_VALIDATE_IP))$ips[]=$host;else{$records=@dns_get_record($host,DNS_A|DNS_AAAA);if(!is_array($records))return null;foreach($records as$r){$ip=(string)($r['ip']??$r['ipv6']??'');if($ip!=='')$ips[]=$ip;}}
    if(!$ips)return null;foreach($ips as$ip){if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return null;}return['url'=>$url,'host'=>$host,'ip'=>$ips[0]];
}
function mf_mark_notifications_read(array$user): never {mf_db()->prepare('UPDATE notifications SET read_at=COALESCE(read_at,UTC_TIMESTAMP()) WHERE user_id=?')->execute([$user['id']]);mf_redirect('/dashboard/');}

function mf_job_summary(int$jobId): array {
    $s=mf_db()->prepare('SELECT status,reason_codes,details,duplicate_count FROM job_items WHERE job_id=?');$s->execute([$jobId]);$summary=['reasons'=>[],'providers'=>[],'suggested_domains'=>[],'duplicates_saved'=>0];
    while($r=$s->fetch()){$summary['duplicates_saved']+=max(0,(int)$r['duplicate_count']-1);foreach(json_decode((string)($r['reason_codes']??'[]'),true)?:[]as$reason)$summary['reasons'][$reason]=($summary['reasons'][$reason]??0)+1;$d=json_decode((string)($r['details']??'{}'),true)?:[];$provider=(string)($d['provider_type']??'unknown');$summary['providers'][$provider]=($summary['providers'][$provider]??0)+1;if(!empty($d['suggested_domain']))$summary['suggested_domains'][$d['suggested_domain']]=($summary['suggested_domains'][$d['suggested_domain']]??0)+1;}
    arsort($summary['reasons']);arsort($summary['providers']);arsort($summary['suggested_domains']);return$summary;
}
function mf_queue_job_notifications(array$job): void {
    $db=mf_db();$s=$db->prepare('SELECT * FROM user_settings WHERE user_id=?');$s->execute([$job['user_id']]);$settings=$s->fetch()?:['in_app_notifications'=>1,'webhook_enabled'=>0];
    if((int)$settings['in_app_notifications']===1)$db->prepare('INSERT IGNORE INTO notifications(user_id,job_id,title,message) VALUES(?,?,?,?)')->execute([$job['user_id'],$job['id'],'Bulk job complete',$job['name'].' finished with '.number_format((int)$job['total_rows']).' unique addresses.']);
    if((int)$settings['webhook_enabled']===1&&!empty($settings['webhook_url'])&&!empty($settings['webhook_secret_cipher']))$db->prepare('INSERT IGNORE INTO webhook_deliveries(user_id,job_id) VALUES(?,?)')->execute([$job['user_id'],$job['id']]);
}
function mf_deliver_webhook(array$delivery): void {
    $db=mf_db();$s=$db->prepare('SELECT d.*,j.name,j.status job_status,j.total_rows,j.clean_rows,j.risky_rows,j.invalid_rows,j.unknown_rows,u.webhook_url,u.webhook_secret_cipher FROM webhook_deliveries d JOIN jobs j ON j.id=d.job_id AND j.user_id=d.user_id JOIN user_settings u ON u.user_id=d.user_id WHERE d.id=?');$s->execute([$delivery['id']]);$row=$s->fetch();if(!$row)return;$target=mf_public_webhook_target((string)$row['webhook_url']);$secret=mf_decrypt_secret((string)$row['webhook_secret_cipher']);if(!$target||$secret===''){$db->prepare('UPDATE webhook_deliveries SET status="failed",attempts=attempts+1,last_error="Webhook configuration is no longer valid" WHERE id=?')->execute([$row['id']]);return;}
    $payload=json_encode(['event'=>'job.completed','job'=>['id'=>(int)$row['job_id'],'name'=>$row['name'],'status'=>$row['job_status'],'total'=>(int)$row['total_rows'],'passed'=>(int)$row['clean_rows'],'review'=>(int)$row['risky_rows'],'invalid'=>(int)$row['invalid_rows'],'inconclusive'=>(int)$row['unknown_rows']]],JSON_UNESCAPED_SLASHES);$sig=hash_hmac('sha256',$payload,$secret);$pinned=str_contains($target['ip'],':')?'['.$target['ip'].']':$target['ip'];$resolve=$target['host'].':443:'.$pinned;$ch=curl_init($target['url']);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>10,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$resolve],CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Mail-Forge-Event: job.completed','X-Mail-Forge-Signature: sha256='.$sig]]);curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);$attempt=(int)$row['attempts']+1;if($code>=200&&$code<300)$db->prepare('UPDATE webhook_deliveries SET status="delivered",attempts=?,response_code=?,last_error=NULL,delivered_at=UTC_TIMESTAMP() WHERE id=?')->execute([$attempt,$code,$row['id']]);else$db->prepare('UPDATE webhook_deliveries SET status=?,attempts=?,response_code=?,last_error=?,next_attempt_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? MINUTE) WHERE id=?')->execute([$attempt>=3?'failed':'queued',$attempt,$code?:null,mb_substr($error?:'HTTP '.$code,0,500),$attempt*5,$row['id']]);
}

function mf_single_validation(array $user): never {
    $tier=(string)($_POST['verification_tier']??'hygiene');if(!in_array($tier,['hygiene','full'],true))$tier='hygiene';$column=$tier==='full'?'verification_credits':'credits';$label=$tier==='full'?'Advanced Check':'Simple Check';
    if($tier==='full'&&!mf_full_verification_enabled()){mf_flash('error','Advanced Check is temporarily unavailable.');mf_redirect('/validate/#advanced-check-tab');}
    if ((int)($user[$column]??0) < 1) { mf_flash('error','You need at least one '.$label.' credit.'); mf_redirect('/pricing/'); }
    $email=(string)($_POST['email']??'');$result=mf_validate_email($email,(int)$user['id']);$provider=null;if($tier==='full'){$provider=mf_mv_single($result['normalized']?:$email);$result=mf_mv_merge($result,$provider);}else$result['details']['verification_tier']='hygiene';
    $db=mf_db(); $db->beginTransaction();
    try { $spend=$db->prepare('UPDATE users SET '.$column.'='.$column.'-1 WHERE id=? AND '.$column.'>=1');$spend->execute([$user['id']]);if($spend->rowCount()!==1){$db->rollBack();mf_flash('error','You need at least one '.$label.' credit.');mf_redirect('/pricing/');}if($tier==='full')$db->prepare('INSERT INTO verification_credit_ledger(user_id,amount,kind,reference_type,description) VALUES(?,-1,"usage","single","Single Advanced Check")')->execute([$user['id']]);else$db->prepare('INSERT INTO credit_ledger(user_id,amount,kind,reference_type,description) VALUES(?,-1,"usage","single","Single Simple Check")')->execute([$user['id']]);$db->prepare('INSERT INTO validation_results(user_id,verification_tier,original_email,normalized_email,status,reason_codes,details,checked_at,expires_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 DAY))')->execute([$user['id'],$tier,$result['original'],$result['normalized'],$result['status'],json_encode($result['reasons']),json_encode($result['details'])]); $resultId=(int)$db->lastInsertId();if($provider)mf_mv_record_usage((int)$user['id'],$result['normalized']?:$email,$provider,null,$resultId); $db->commit(); }
    catch(Throwable $e){$db->rollBack();throw $e;}
    mf_audit('validation.single',(int)$user['id'],['status'=>$result['status'],'result_id'=>$resultId]); mf_redirect('/results/'.$resultId.'/');
}

function mf_xlsx_cells(string $path,bool $withColumns=false): array {
    if(!class_exists('ZipArchive'))throw new RuntimeException('Excel import is temporarily unavailable. Use CSV or TXT instead.');
    $zip=new ZipArchive();if($zip->open($path)!==true)throw new InvalidArgumentException('The XLSX file could not be opened.');
    try{
        if($zip->numFiles>1000)throw new InvalidArgumentException('The XLSX file contains too many internal files.');
        $expanded=0;for($i=0;$i<$zip->numFiles;$i++){$stat=$zip->statIndex($i);$expanded+=(int)($stat['size']??0);if($expanded>30*1024*1024)throw new InvalidArgumentException('The XLSX file expands beyond the 30 MB safety limit.');}
        $shared=[];$sharedXml=$zip->getFromName('xl/sharedStrings.xml');
        if(is_string($sharedXml)){$xml=@simplexml_load_string($sharedXml,SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOCDATA|LIBXML_COMPACT);if($xml===false)throw new InvalidArgumentException('The XLSX shared strings are invalid.');$xml->registerXPathNamespace('m','http://schemas.openxmlformats.org/spreadsheetml/2006/main');foreach($xml->xpath('//m:si')?:[]as$si){$si->registerXPathNamespace('m','http://schemas.openxmlformats.org/spreadsheetml/2006/main');$text='';foreach($si->xpath('.//m:t')?:[]as$t)$text.=(string)$t;$shared[]=$text;}}
        $sheetPath='xl/worksheets/sheet1.xml';$workbookXml=$zip->getFromName('xl/workbook.xml');$relsXml=$zip->getFromName('xl/_rels/workbook.xml.rels');
        if(is_string($workbookXml)&&is_string($relsXml)){$book=@simplexml_load_string($workbookXml,SimpleXMLElement::class,LIBXML_NONET|LIBXML_COMPACT);$rels=@simplexml_load_string($relsXml,SimpleXMLElement::class,LIBXML_NONET|LIBXML_COMPACT);if($book!==false&&$rels!==false){$book->registerXPathNamespace('m','http://schemas.openxmlformats.org/spreadsheetml/2006/main');$book->registerXPathNamespace('r','http://schemas.openxmlformats.org/officeDocument/2006/relationships');$sheets=$book->xpath('//m:sheets/m:sheet')?:[];$rid=$sheets?(string)$sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id']:'';$rels->registerXPathNamespace('p','http://schemas.openxmlformats.org/package/2006/relationships');foreach($rels->xpath('//p:Relationship')?:[]as$rel){if((string)$rel['Id']!==$rid)continue;$target=str_replace('\\','/',(string)$rel['Target']);$candidate=str_starts_with($target,'/')?ltrim($target,'/'):'xl/'.ltrim($target,'/');if(!str_contains($candidate,'..'))$sheetPath=$candidate;break;}}}
        $sheetXml=$zip->getFromName($sheetPath);if(!is_string($sheetXml))throw new InvalidArgumentException('The first XLSX worksheet could not be read.');
        $sheet=@simplexml_load_string($sheetXml,SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOCDATA|LIBXML_COMPACT);if($sheet===false)throw new InvalidArgumentException('The first XLSX worksheet is invalid.');$sheet->registerXPathNamespace('m','http://schemas.openxmlformats.org/spreadsheetml/2006/main');$cells=[];
        foreach($sheet->xpath('//m:sheetData/m:row/m:c')?:[]as$cell){$type=(string)$cell['t'];$value='';if($type==='inlineStr'){$cell->registerXPathNamespace('m','http://schemas.openxmlformats.org/spreadsheetml/2006/main');foreach($cell->xpath('.//m:is//m:t')?:[]as$t)$value.=(string)$t;}else{$children=$cell->children('http://schemas.openxmlformats.org/spreadsheetml/2006/main');$raw=(string)($children->v??'');$value=$type==='s'?($shared[(int)$raw]??''):$raw;}if($value!==''){
            if($withColumns){
                if(!preg_match('/^([A-Z]{1,3})[0-9]+$/iD',(string)$cell['r'],$coord))throw new InvalidArgumentException('This workbook cannot be mapped by column. Export it as CSV and try again.');
                $cells[]=[strtoupper($coord[1]),trim($value)];
            }else $cells[]=trim($value);
        }if(count($cells)>100000)throw new InvalidArgumentException('The XLSX worksheet contains too many populated cells.');}
        return$cells;
    }finally{$zip->close();}
}

function mf_process_small_hygiene_job(int$jobId): bool {
    $db=mf_db();$s=$db->prepare('SELECT * FROM jobs WHERE id=? AND verification_tier="hygiene" AND total_rows<=100 AND status IN ("queued","processing")');$s->execute([$jobId]);$job=$s->fetch();if(!$job)return false;
    $db->prepare('UPDATE jobs SET status="processing",error_message=NULL WHERE id=?')->execute([$jobId]);
    $s=$db->prepare('SELECT * FROM job_items WHERE job_id=? AND status="queued" ORDER BY id');$s->execute([$jobId]);
    foreach($s->fetchAll()as$item){
        try{$db->prepare('UPDATE job_items SET status="processing" WHERE id=? AND status="queued"')->execute([$item['id']]);$r=mf_validate_email((string)$item['original_email'],(int)$job['user_id']);$r['details']['verification_tier']='hygiene';$db->prepare('UPDATE job_items SET normalized_email=?,status=?,reason_codes=?,details=?,checked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$r['normalized'],$r['status'],json_encode($r['reasons']),json_encode($r['details']),$item['id']]);}
        catch(Throwable$e){error_log('[MailForge Immediate Worker] '.$e->getMessage());$db->prepare('UPDATE job_items SET status="failed",reason_codes=? WHERE id=?')->execute([json_encode(['worker_error']),$item['id']]);}
    }
    $s=$db->prepare("SELECT COUNT(*) total,SUM(status='clean') clean_rows,SUM(status='risky') risky_rows,SUM(status='invalid') invalid_rows,SUM(status IN ('unknown','failed')) unknown_rows,SUM(status NOT IN ('queued','processing')) processed FROM job_items WHERE job_id=?");$s->execute([$jobId]);$c=$s->fetch();$done=(int)$c['processed']===(int)$c['total'];$summary=$done?json_encode(mf_job_summary($jobId)):null;
    $db->prepare('UPDATE jobs SET processed_rows=?,clean_rows=?,risky_rows=?,invalid_rows=?,unknown_rows=?,status=?,summary_json=?,completed_at=IF(?,UTC_TIMESTAMP(),NULL) WHERE id=?')->execute([(int)$c['processed'],(int)$c['clean_rows'],(int)$c['risky_rows'],(int)$c['invalid_rows'],(int)$c['unknown_rows'],$done?'complete':'processing',$summary,$done?1:0,$jobId]);
    if($done){$s=$db->prepare('SELECT * FROM jobs WHERE id=?');$s->execute([$jobId]);$complete=$s->fetch();if($complete)mf_queue_job_notifications($complete);}return$done;
}

function mf_create_job(array $user): never {
    $token=(string)($_POST['job_request_token']??'');
    $source=isset($_POST['pasted_emails'])?'paste':'upload';
    try{
        if(($_POST['mf_confirm']??'')!=='yes'||isset($_POST['mf_review']))throw new InvalidArgumentException('Preview the list and confirm its credit cost before submitting.');
        $plan=mf_import_plan($user);
        mf_list_receipt($plan,$token,false);
        if(!mf_consume_job_request_token($token))mf_redirect('/dashboard/');
    }catch(InvalidArgumentException|RuntimeException $e){
        mf_flash('error',$e->getMessage());
        mf_redirect(isset($_SESSION['job_request_tokens'][$token])?'/dashboard/':'/validate/#'.$source);
    }
    ['counts'=>$counts,'display'=>$display,'name'=>$name,'unique'=>$unique,'duplicates'=>$duplicates,'sourceRows'=>$sourceRows,'tier'=>$tier,'balance'=>$balance,'selected'=>$selection]=$plan;
    $hasPaste=$source==='paste';
    $column=$tier==='full'?'verification_credits':'credits';
    $label=$tier==='full'?'Advanced Check':'Simple Check';
    if($tier==='full'&&!mf_full_verification_enabled()){mf_flash('error','Advanced Check is temporarily unavailable. No credits used.');mf_redirect('/validate/#advanced-check-tab');}
    if($unique<1||$balance<$unique){mf_flash('error','Review the list and your balance. No credits used.');mf_redirect('/validate/#'.$source);}
    $db=mf_db();$db->beginTransaction();
    try{
        $db->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$user['id']]);
        if (array_intersect_key($counts,mf_exclusions((int)$user['id']))) {
            $db->rollBack();
            mf_flash('error','Suppression rules changed. Preview again. No credits used.');
            mf_redirect('/validate/');
        }
        $spend=$db->prepare('UPDATE users SET '.$column.'='.$column.'-? WHERE id=? AND '.$column.'=? AND '.$column.'>=?');$spend->execute([$unique,$user['id'],$balance,$unique]);if($spend->rowCount()!==1){$db->rollBack();mf_flash('error','Your credit balance changed. Review the current balance and try again.');mf_redirect('/pricing/');}$db->prepare('INSERT INTO jobs(user_id,name,verification_tier,total_rows,source_rows,duplicate_rows,status,expires_at) VALUES(?,?,?,?,?, ?,"queued",DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 DAY))')->execute([$user['id'],mb_substr($name,0,190),$tier,$unique,$sourceRows,$duplicates]);$job=(int)$db->lastInsertId();$s=$db->prepare('INSERT INTO job_items(job_id,original_email,duplicate_count,status) VALUES(?,?,?,"queued")');foreach($counts as$key=>$count)$s->execute([$job,$display[$key],$count]);if($tier==='full')$db->prepare('INSERT INTO verification_credit_ledger(user_id,amount,kind,reference_type,reference_id,description) VALUES(?, ?,"usage","job",?,?)')->execute([$user['id'],-$unique,$job,'Bulk Advanced Check job']);else$db->prepare('INSERT INTO credit_ledger(user_id,amount,kind,reference_type,reference_id,description) VALUES(?, ?,"usage","job",?,?)')->execute([$user['id'],-$unique,$job,'Bulk Simple Check job']);$db->commit();}
    catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    mf_audit('job.created',(int)$user['id'],['job_id'=>$job,'tier'=>$tier,'source'=>$hasPaste?'paste':'file','source_rows'=>$sourceRows,'unique_rows'=>$unique,'duplicates'=>$duplicates,'email_column'=>$selection]);
    $finishedNow=$tier==='hygiene'&&$unique<=100&&mf_process_small_hygiene_job($job);$duplicateNote=$duplicates>0?number_format($duplicates).' duplicate '.($duplicates===1?'address was':'addresses were').' removed.':'No duplicate addresses were found.';
    mf_flash('success',$duplicateNote.' '.number_format($unique).' unique '.($unique===1?'address was':'addresses were').' charged. '.($finishedNow?'Your report is ready.':'The job is queued and normally starts within one minute.'));mf_redirect('/jobs/'.$job.'/');
}

function mf_download_job(array $user, int $id, mixed $filter = 'all'): never {
    $db = mf_db();
    $jobStatement = $db->prepare('SELECT verification_tier FROM jobs WHERE id=? AND user_id=?');
    $jobStatement->execute([$id, $user['id']]);
    $job = $jobStatement->fetch();
    if (!$job) { http_response_code(404); exit; }
    if (!in_array($filter, ['all', 'clean', 'risky', 'invalid', 'unknown'], true)) {
        http_response_code(400);
        header('Cache-Control: no-store');
        echo 'Choose Full CSV, Passed, Review, Invalid, or Inconclusive.';
        exit;
    }

    $sql = 'SELECT original_email,normalized_email,status,duplicate_count,reason_codes,details,checked_at FROM job_items WHERE job_id=?';
    $params = [$id];
    if ($filter !== 'all') {
        $sql .= ' AND status=?';
        $params[] = $filter;
    }
    $statement = $db->prepare($sql.' ORDER BY id');
    $statement->execute($params);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mailforge-job-'.$id.'-'.$filter.'.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['original_email','normalized_email','status','verification_tier','mailbox_status','catch_all','mailbox_subresult','duplicate_count','provider_type','plus_alias','spf','dmarc','suggested_domain','reason_codes','checked_at']);
    $rules=mf_exclusions((int)$user['id']);
    while ($row = $statement->fetch()) {
        if (mf_export_decision($row,$rules,$filter)!=='Included') continue;
        $details = json_decode((string)($row['details'] ?? '{}'), true) ?: [];
        // Keep formula-like cells inert when an export is opened in a spreadsheet.
        $cells = [
            $row['original_email'], $row['normalized_email'], $row['status'],
            $details['verification_tier'] ?? $job['verification_tier'], $details['mailbox_status'] ?? '',
            !empty($details['catch_all']) ? 'yes' : 'no', $details['mailbox_subresult'] ?? '',
            $row['duplicate_count'], $details['provider_type'] ?? 'unknown', !empty($details['plus_alias']) ? 'yes' : 'no',
            $details['spf_status'] ?? 'not_found', $details['dmarc_status'] ?? 'not_found',
            $details['suggested_domain'] ?? $details['provider_suggestion'] ?? '', $row['reason_codes'], $row['checked_at'],
        ];
        fputcsv($out, array_map(static function ($value) {
            return preg_match('/^[\x00-\x20]*[=+@-]/', (string)$value) ? "'".$value : $value;
        }, $cells), ',', '"', '');
    }
    fclose($out);
    exit;
}

function mf_delete_job(array $user,int $id): never { mf_db()->prepare('DELETE FROM jobs WHERE id=? AND user_id=?')->execute([$id,$user['id']]); mf_audit('job.deleted',(int)$user['id'],['job_id'=>$id]); mf_flash('success','Job and results deleted.'); mf_redirect('/validate/#bulk-history'); }

function mf_delete_account(array $user): never { $db=mf_db();$db->beginTransaction();try{$db->prepare('DELETE FROM notifications WHERE user_id=?')->execute([$user['id']]);$db->prepare('DELETE FROM webhook_deliveries WHERE user_id=?')->execute([$user['id']]);$db->prepare('DELETE FROM list_suppressions WHERE user_id=?')->execute([$user['id']]);$db->prepare('DELETE FROM account_rules WHERE user_id=?')->execute([$user['id']]);$db->prepare('DELETE FROM user_settings WHERE user_id=?')->execute([$user['id']]);$db->prepare('UPDATE users SET email=CONCAT("deleted+",id,"@invalid.local"),name="Deleted user",password_hash="!",status="deleted",deleted_at=UTC_TIMESTAMP() WHERE id=?')->execute([$user['id']]);$db->prepare('DELETE FROM jobs WHERE user_id=?')->execute([$user['id']]);$db->prepare('DELETE FROM validation_results WHERE user_id=?')->execute([$user['id']]);$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}mf_logout();mf_redirect('/'); }

function mf_start_checkout(array $user): never {
    $pack=(string)($_POST['pack']??'');$packs=mf_packs();if(!isset($packs[$pack])){mf_flash('error','Choose a current credit pack to continue.');mf_redirect('/pricing/');}
    if(empty($_POST['no_refunds'])){mf_flash('error','Confirm the final-sale policy before checkout.');mf_redirect('/pricing/');}
    if(mf_config('STRIPE_SECRET_KEY','')===''){mf_flash('notice','Checkout is not available yet. No charge was attempted.');mf_redirect('/pricing/');}
    mf_audit('checkout.started',(int)$user['id'],['pack'=>$pack,'credits'=>$packs[$pack]['credits'],'credit_type'=>$packs[$pack]['credit_type'],'legal_version'=>MF_LEGAL_VERSION,'final_sale_acknowledged'=>true]);
    $params = http_build_query(mf_checkout_parameters($user, $pack, $packs[$pack]));
    $ch=curl_init('https://api.stripe.com/v1/checkout/sessions');curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$params,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.mf_config('STRIPE_SECRET_KEY')]]);$raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);$data=json_decode((string)$raw,true);curl_close($ch);if($status<200||$status>=300||empty($data['url'])){error_log('[MailForge] Stripe checkout failure '.$status);mf_flash('error','Checkout could not be started. Please try again.');mf_redirect('/pricing/');}mf_redirect($data['url'],303);
}
function mf_checkout_parameters(array $user, string $packKey, array $pack): array {
    return [
        'mode' => 'payment',
        'managed_payments[enabled]' => 'false',
        'success_url' => mf_config('APP_URL').'/purchase-complete/?session_id={CHECKOUT_SESSION_ID}&checkout=success',
        'cancel_url' => mf_config('APP_URL').'/pricing/?checkout=cancelled',
        'customer_email' => $user['email'],
        'client_reference_id' => (string)$user['id'],
        'metadata[user_id]' => (string)$user['id'],
        'metadata[pack]' => $packKey,
        'metadata[credits]' => (string)$pack['credits'],
        'metadata[credit_type]' => $pack['credit_type'],
        'metadata[legal_version]' => MF_LEGAL_VERSION,
        'metadata[final_sale_acknowledged]' => 'yes',
        'line_items[0][quantity]' => '1',
        'line_items[0][price_data][currency]' => 'usd',
        'line_items[0][price_data][unit_amount]' => (string)$pack['amount_cents'],
        'line_items[0][price_data][product_data][name]' => 'Mail Forge '.$pack['label'].' — '.number_format($pack['credits']).' credits',
        'line_items[0][price_data][product_data][metadata][service]' => 'mailforge',
        'line_items[0][price_data][product_data][metadata][credit_type]' => $pack['credit_type'],
    ];
}

function mf_stripe_checkout_session(string$sessionId): array {
    if(!preg_match('/^cs_(?:live|test)_[A-Za-z0-9]+$/',$sessionId))throw new InvalidArgumentException('That payment confirmation link is invalid.');
    $secret=(string)mf_config('STRIPE_SECRET_KEY','');if($secret==='')throw new RuntimeException('Payment confirmation is temporarily unavailable.');
    $ch=curl_init('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($sessionId));curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$secret]]);$raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);$data=json_decode((string)$raw,true);curl_close($ch);
    if($status<200||$status>=300||!is_array($data)||($data['id']??'')!==$sessionId)throw new RuntimeException('Stripe has not confirmed this payment yet.');return$data;
}
function mf_fulfill_stripe_session(array$session,?int$expectedUserId=null): array {
    $sessionId=(string)($session['id']??'');$metadata=is_array($session['metadata']??null)?$session['metadata']:[];$userId=(int)($metadata['user_id']??0);$packKey=(string)($metadata['pack']??'');$pack=mf_purchase_pack($packKey);
    if(!preg_match('/^cs_(?:live|test)_[A-Za-z0-9]+$/',$sessionId)||($session['payment_status']??'')!=='paid'||$userId<1||$pack===null)throw new RuntimeException('This purchase is not ready to be applied.');
    if($expectedUserId!==null&&$userId!==$expectedUserId)throw new RuntimeException('This payment belongs to a different Mail Forge account.');
    $credits=(int)($metadata['credits']??0);$type=(string)($metadata['credit_type']??'');$amount=(int)($session['amount_total']??-1);$currency=strtolower((string)($session['currency']??''));
    if($credits!==(int)$pack['credits']||$type!==$pack['credit_type']||$amount!==(int)$pack['amount_cents']||$currency!=='usd')throw new RuntimeException('The confirmed payment does not match the selected credit pack.');
    $ledger=$type==='full'?'verification_credit_ledger':'credit_ledger';$column=$type==='full'?'verification_credits':'credits';$label=$type==='full'?'Advanced':'Simple';$db=mf_db();$credited=false;$db->beginTransaction();
    try{$lock=$db->prepare('SELECT id FROM users WHERE id=? AND status="active" FOR UPDATE');$lock->execute([$userId]);if(!$lock->fetch())throw new RuntimeException('The purchasing account is unavailable.');$existing=$db->prepare('SELECT id FROM '.$ledger.' WHERE user_id=? AND kind="purchase" AND reference_type="stripe" AND reference_id=? LIMIT 1');$existing->execute([$userId,$sessionId]);if(!$existing->fetch()){$db->prepare('UPDATE users SET '.$column.'='.$column.'+? WHERE id=?')->execute([$credits,$userId]);$db->prepare('INSERT INTO '.$ledger.'(user_id,amount,kind,reference_type,reference_id,description) VALUES(?, ?,"purchase","stripe",?,?)')->execute([$userId,$credits,$sessionId,'Stripe '.$label.' Check credit purchase']);$credited=true;}$balanceStatement=$db->prepare('SELECT '.$column.' FROM users WHERE id=?');$balanceStatement->execute([$userId]);$balance=(int)$balanceStatement->fetchColumn();$db->commit();}catch(Throwable$exception){if($db->inTransaction())$db->rollBack();throw$exception;}
    if($credited)mf_audit('purchase.credited',$userId,['session_id'=>$sessionId,'pack'=>$packKey,'credit_type'=>$type,'credits'=>$credits]);return['session_id'=>$sessionId,'pack_key'=>$packKey,'credit_type'=>$type,'credit_label'=>$label,'credits'=>$credits,'amount_cents'=>$amount,'balance'=>$balance,'credited_now'=>$credited];
}
function mf_handle_stripe_webhook(): never {
    $payload=file_get_contents('php://input')?:'';$header=(string)($_SERVER['HTTP_STRIPE_SIGNATURE']??'');$secret=(string)mf_config('STRIPE_WEBHOOK_SECRET','');if($secret===''||!mf_stripe_signature_valid($payload,$header,$secret))mf_json(['ok'=>false],400);$event=json_decode($payload,true);if(!is_array($event)||empty($event['id']))mf_json(['ok'=>false],400);$db=mf_db();try{$db->prepare('INSERT INTO webhook_events(provider_event_id,event_type,payload_hash) VALUES(?,?,?)')->execute([$event['id'],$event['type']??'unknown',hash('sha256',$payload)]);}catch(PDOException$exception){if((int)$exception->errorInfo[1]===1062)mf_json(['ok'=>true,'duplicate'=>true]);throw$exception;}
    try{if(($event['type']??'')==='checkout.session.completed'&&($event['data']['object']['payment_status']??'')==='paid')mf_fulfill_stripe_session($event['data']['object']);}catch(Throwable$exception){$db->prepare('DELETE FROM webhook_events WHERE provider_event_id=?')->execute([$event['id']]);throw$exception;}mf_json(['ok'=>true]);
}
function mf_stripe_signature_valid(string $payload,string $header,string $secret): bool { $parts=[];foreach(explode(',',$header)as$p){[$k,$v]=array_pad(explode('=',$p,2),2,'');$parts[$k][]=$v;}$t=(int)($parts['t'][0]??0);if(!$t||abs(time()-$t)>300)return false;$expected=hash_hmac('sha256',$t.'.'.$payload,$secret);foreach($parts['v1']??[]as$sig)if(hash_equals($expected,$sig))return true;return false; }
function mf_packs(): array {
    $prices = [
        'hygiene' => [1000 => 149, 5000 => 399, 10000 => 699, 25000 => 1499,
                      50000 => 2499, 100000 => 3999, 500000 => 14999, 1000000 => 24999],
        'full' => [1000 => 299, 5000 => 799, 10000 => 1499, 25000 => 3499,
                   50000 => 5999, 100000 => 9999, 500000 => 44999, 1000000 => 74999],
    ];
    $packs = [];
    foreach ($prices as $type => $tiers) {
        foreach ($tiers as $credits => $amount) {
            $packs[$type.'_'.$credits.'_v2'] = [
                'credits' => $credits,
                'credit_type' => $type,
                'label' => $type === 'full' ? 'Advanced Check' : 'Simple Check',
                'price' => '$'.number_format($amount / 100, 2),
                'amount_cents' => $amount,
            ];
        }
    }
    return $packs;
}

function mf_purchase_pack(string $key): ?array {
    $packs = mf_packs();
    if (isset($packs[$key])) return $packs[$key];

    return null;
}

function mf_billing_enabled(): bool {
    return mf_config('ENABLE_BILLING') === 'yes'
        && str_starts_with((string)mf_config('APP_URL'), 'https://')
        && trim((string)mf_config('STRIPE_SECRET_KEY')) !== ''
        && trim((string)mf_config('STRIPE_WEBHOOK_SECRET')) !== '';
}
