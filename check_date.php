<?php
// Simple date checker - remove the first line and add proper closing
require_once 'config/database.php';

// Get both dates
$phpDate = date('Y-m-d');
$mysqlDate = $pdo->query("SELECT CURDATE() as d")->fetch()['d'];

echo "PHP Date: $phpDate\n";
echo "MySQL Date: $mysqlDate\n";

if ($phpDate !== $mysqlDate) {
    echo "DATES DON'T MATCH!\n";
    echo "Fixing by using MySQL date...\n";
    
    // Use MySQL date in index.php
    $content = file_get_contents('index.php');
    $content = str_replace("\$today = date('Y-m-d');", "// Use MySQL date instead of PHP date\n\$stmt = \$pdo->query(\"SELECT CURDATE() as today\");\n\$today = \$stmt->fetch()['today'];", $content);
    file_put_contents('index.php', $content);
    echo "Fixed index.php to use MySQL date\n";
} else {
    echo "Dates match - no fix needed\n";
}
?>
Done. <a href="index.php">Go to dashboard</a>
