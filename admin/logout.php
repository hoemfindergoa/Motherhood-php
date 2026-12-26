<?php
require __DIR__ . '/_admin.php';
unset($_SESSION['admin_id']);
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('admin/login.php');
