<?php
require_once __DIR__ . '/config/config.php';

if (is_admin()) {
    redirect('admin/index.php');
}
if (is_pengguna()) {
    redirect('user/index.php');
}

redirect('login.php');
