<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/init.php';

logout_super_admin();
redirect('/super/login.php');
