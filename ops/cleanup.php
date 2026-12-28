<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
$db=mf_db();$db->exec('DELETE FROM jobs WHERE expires_at<UTC_TIMESTAMP()');$db->exec('DELETE FROM validation_results WHERE expires_at<UTC_TIMESTAMP()');$db->exec('DELETE FROM domain_cache WHERE expires_at<UTC_TIMESTAMP()');$db->exec('DELETE FROM rate_limits WHERE expires_at<UTC_TIMESTAMP()');
