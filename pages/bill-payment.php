<?php
require_once 'layout.php';
requireLogin();

$searchTerm = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? 'all';

// Fetch bills
try
