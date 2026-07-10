<?php
require_once 'config/session.php';
session_destroy();
header('Location: ' . base_url() . 'login.php');
exit;
