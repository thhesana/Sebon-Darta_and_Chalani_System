<?php
include 'db.php';

$tables = [
    'Chalani_SEBON',
    'Chalani_SEBON_Requester',
    'Employee_Information',
    'fiscal_year_master',
    'inv_department',
    'inv_division',
    'inv_Section',
    'DartaChalaniUsers',
];

foreach($tables as $tbl){
    $r = sqlsrv_query($conn, "SELECT TOP 1 * FROM $tbl");
    if($r){
        $row = sqlsrv_fetch_array($r, SQLSRV_FETCH_ASSOC);
        $cols = $row ? array_keys($row) : ['(empty table)'];
        echo "<b>$tbl:</b> " . implode(', ', $cols) . "<br><br>";
    } else {
        $err = sqlsrv_errors();
        echo "<b>$tbl ERROR:</b> " . ($err[0]['message'] ?? 'unknown') . "<br><br>";
    }
}
?>