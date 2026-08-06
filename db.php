<?php
$serverName = "YOUR_SQL_SERVER";

$connectionOptions = [
    "Database" => "Darta_Chalani_Centralise_System",
    "Uid" => "sa",
    "PWD" => "REDACTED_DB_PASSWORD",
    "CharacterSet" => "UTF-8",
	 "TrustServerCertificate" => true,
];

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die("Database connection failed: " . print_r(sqlsrv_errors(), true));
}
?>