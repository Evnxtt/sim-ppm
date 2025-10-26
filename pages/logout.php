<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/lib/helpers.php';
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/flash.php';

auth_logout();
flash_set('app', 'Anda sudah logout', 'info');
redirect('pages/login.php');
