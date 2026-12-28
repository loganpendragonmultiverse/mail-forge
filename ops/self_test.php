<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';require __DIR__.'/../src/validator.php';
$tests=[['bad','invalid',['invalid_syntax']],['admin@example.com','invalid',['null_mx','no_mail_service']],['person@gamil.com','risky',['possible_domain_typo']],['person+campaign@gmail.com','clean',['plus_address']]];$failed=0;foreach($tests as[$email,$status,$acceptedReasons]){$r=mf_validate_email($email);$ok=$r['status']===$status&&(bool)array_intersect($acceptedReasons,$r['reasons']);echo($ok?'PASS':'FAIL')." $email => {$r['status']} [".implode(',',$r['reasons'])."]\n";if(!$ok)$failed++;}exit($failed?1:0);
