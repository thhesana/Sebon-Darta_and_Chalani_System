<?php
// subject_suggest.php  — returns JSON array of distinct subjects
session_start();
if (!isset($_SESSION['user_id'])) { http_response_code(403); exit; }

require_once 'db.php';

$q   = '%' . trim($_GET['q'] ?? '') . '%';
$sql = "
    SELECT DISTINCT TOP 10 subject
    FROM (
        SELECT chalani_subject AS subject FROM [dbo].[Chalani_SEBON]
        UNION ALL
        SELECT darta_subject   AS subject FROM [dbo].[Darta_SEBON]
    ) AS AllSubjects
    WHERE subject IS NOT NULL
      AND LTRIM(RTRIM(subject)) <> ''
      AND subject LIKE ?
    ORDER BY subject
";
$result = sqlsrv_query($conn, $sql, [$q]);
$rows   = [];
if ($result) {
    while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
        $rows[] = $row['subject'];
    }
}
header('Content-Type: application/json');
echo json_encode($rows);