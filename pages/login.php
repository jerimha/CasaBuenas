<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$error = '';
if ($_POST) {
    $username
