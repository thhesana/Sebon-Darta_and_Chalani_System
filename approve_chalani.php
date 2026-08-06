<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['DC_SYSTEM']['loggedin']) ||
    $_SESSION['DC_SYSTEM']['loggedin'] !== true
) {
    header('Location: index.php');
    exit();
}

$username = $_SESSION['DC_SYSTEM']['username'];

header('Content-Type: application/json; charset=UTF-8');

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    echo json_encode(['success' => false, 'message' => "[PHP ERROR $errno] $errstr in $errfile line $errline"]);
    exit();
});
set_exception_handler(function($e) {
    echo json_encode(['success' => false, 'message' => "[EXCEPTION] " . $e->getMessage()]);
    exit();
});

// ── Auth — use DC_SYSTEM namespace ───────────────────────────
$approved_by_user  = (int)($_SESSION['DC_SYSTEM']['user_id'] ?? 0);
$approver_emp_code = trim($_SESSION['DC_SYSTEM']['username'] ?? '');

if ($approved_by_user <= 0 || $approver_emp_code === '') {
    echo json_encode(['success' => false, 'message' => 'Session missing user_id or username.']);
    exit();
}

$chalani_id = isset($_POST['chalani_id']) ? (int)$_POST['chalani_id'] : 0;
if ($chalani_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid Chalani ID']);
    exit();
}

// ── DB connection ─────────────────────────────────────────────
include 'db.php';

$chalani_server = $serverName ?? 'YOUR_SQL_SERVER';
$chalani_uid    = $uid        ?? 'sa';
$chalani_pwd    = $pwd        ?? 'REDACTED_DB_PASSWORD';

$chalani_conn = sqlsrv_connect($chalani_server, [
    'Database'               => 'Darta_Chalani_Centralise_System',
    'Uid'                    => $chalani_uid,
    'PWD'                    => $chalani_pwd,
    'CharacterSet'           => 'UTF-8',
    'TrustServerCertificate' => true,
]);

if ($chalani_conn === false) {
    $errs = sqlsrv_errors(SQLSRV_ERR_ALL);
    echo json_encode(['success' => false, 'message' => 'DB connect FAILED: '
        . ($errs ? implode(' | ', array_column($errs, 'message')) : 'unknown')]);
    exit();
}

// ── Step 1: Execute approval SP ───────────────────────────────
$sp_stmt = sqlsrv_query($chalani_conn,
    "EXEC [dbo].[usp_Approve_Chalani_SEBON] @Chalani_SEBON_id = ?, @approved_by_user = ?",
    [
        [$chalani_id,       SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_INT],
        [$approved_by_user, SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_INT],
    ]
);

if ($sp_stmt === false) {
    $errs = sqlsrv_errors(SQLSRV_ERR_ALL);
    sqlsrv_close($chalani_conn);
    echo json_encode(['success' => false, 'message' => 'SP execution FAILED: '
        . ($errs ? implode(' | ', array_column($errs, 'message')) : 'unknown')]);
    exit();
}

do { } while (sqlsrv_next_result($sp_stmt));
sqlsrv_free_stmt($sp_stmt);

// ── Step 2: Fetch data for email ──────────────────────────────
$fetch_sql = "
    SELECT TOP 1
        csr.chalani_requester_id,
        csr.Chalani_SEBON_id,
        csr.chalani_requester_empCode,
        csr.mail_sent_to_requester_emp,
        cs.chalani_number,
        cs.chalani_subject,
        cs.patra_receiver_for_chalani,
        cs.patra_receiver_for_chalani_AS_CC,
        req.EmpName  AS RequesterName,
        req.Email    AS RequesterEmail,
        req.Gender   AS RequesterGender,
        approver.EmpName AS ApproverName
    FROM [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON] cs
    LEFT JOIN [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON_Requester] csr
        ON cs.Chalani_SEBON_id = csr.Chalani_SEBON_id
    LEFT JOIN [Employee Insurance Detail ].[dbo].[Employee_Information] req
        ON csr.chalani_requester_empCode = req.EmpPersonalCode
    LEFT JOIN [Employee Insurance Detail ].[dbo].[Employee_Information] approver
        ON approver.EmpPersonalCode = ?
    WHERE cs.Chalani_SEBON_id = ?
";

$fetch_stmt = sqlsrv_query($chalani_conn, $fetch_sql, [
    [$approver_emp_code, SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_VARCHAR(50)],
    [$chalani_id,        SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_INT],
]);

$row        = false;
$fetch_errs = [];
if ($fetch_stmt !== false) {
    $row = sqlsrv_fetch_array($fetch_stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($fetch_stmt);
} else {
    $fetch_errs = sqlsrv_errors(SQLSRV_ERR_ALL) ?? [];
}

// ── Microsoft Graph credentials ───────────────────────────────
// FIX 1: Replace these with your REAL Azure AD credentials.
//         Tenant ID  → Azure Portal → Azure Active Directory → Overview → "Tenant ID"
//         Client ID  → App Registrations → your app → "Application (client) ID"
//         Secret     → App Registrations → your app → Certificates & secrets → Client secrets
//         The app MUST have: Mail.Send (Application permission, NOT Delegated)
//         And Admin Consent must be granted for that permission.

// ── Microsoft Graph credentials ───────────────────────────────
// Fill in the four values below.
define('MS_TENANT_ID',          'REDACTED_TENANT_ID'); // Azure AD Tenant ID
define('MS_CLIENT_ID',          'REDACTED_CLIENT_ID'); // App (client) ID
define('MS_CLIENT_SECRET',      '');  

define('MS_GRAPH_SENDER_EMAIL',       'sebonmis@sebon.gov.np');
define('MS_GRAPH_SENDER_NAME',        'SEBON Chalani System');
define('DARTA_CHALANI_OFFICER_EMAIL', 'jamil.mansur@sebon.gov.np');
define('DARTA_CHALANI_OFFICER_NAME',  'Darta Chalani Officer');

$mail_debug      = [];
$ms_access_token = null;
$ms_token_error  = null;

// ── Fetch OAuth2 token ────────────────────────────────────────
$token_url  = 'https://login.microsoftonline.com/' . MS_TENANT_ID . '/oauth2/v2.0/token';
$token_body = http_build_query([
    'grant_type'    => 'client_credentials',
    'client_id'     => MS_CLIENT_ID,
    'client_secret' => MS_CLIENT_SECRET,
    'scope'         => 'https://graph.microsoft.com/.default',
]);

$ch_token = curl_init($token_url);
curl_setopt_array($ch_token, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $token_body,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_TIMEOUT        => 15,
]);
$token_response = curl_exec($ch_token);
$token_http     = curl_getinfo($ch_token, CURLINFO_HTTP_CODE);
$token_curl_err = curl_error($ch_token);
curl_close($ch_token);

if ($token_curl_err) {
    $ms_token_error = 'Token cURL error: ' . $token_curl_err;
} elseif ($token_http !== 200) {
    $decoded_err    = json_decode($token_response, true);
    $ms_token_error = 'Token fetch failed (HTTP ' . $token_http . '): '
        . ($decoded_err['error_description'] ?? $decoded_err['error'] ?? $token_response);
} else {
    $token_data      = json_decode($token_response, true);
    $ms_access_token = $token_data['access_token'] ?? null;
    if (empty($ms_access_token)) {
        $ms_token_error = 'Token response did not contain access_token.';
    }
}

$mail_debug['oauth_token_fetched'] = ($ms_access_token !== null);
if ($ms_token_error) {
    $mail_debug['oauth_token_error'] = $ms_token_error;
}

// ── Graph send helper ─────────────────────────────────────────
// FIX 2: Added $ccEmails parameter so actual CC recipients are sent via Graph.
$sendViaGraph = function(
    string $accessToken,
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    array  $ccEmails = []
): bool|string {

    $ccRecipients = [];
    foreach ($ccEmails as $cc) {
        $ccAddr = trim($cc);
        if ($ccAddr !== '') {
            $ccRecipients[] = ['emailAddress' => ['address' => $ccAddr]];
        }
    }

    $message = [
        'subject' => $subject,
        'body'    => ['contentType' => 'HTML', 'content' => $htmlBody],
        'from'    => ['emailAddress' => ['address' => $fromEmail, 'name' => $fromName]],
        'toRecipients' => [[
            'emailAddress' => ['address' => $toEmail, 'name' => $toName],
        ]],
    ];

    if (!empty($ccRecipients)) {
        $message['ccRecipients'] = $ccRecipients;
    }

    $payload = json_encode([
        'message'         => $message,
        'saveToSentItems' => True,
    ]);

    $ch = curl_init('https://graph.microsoft.com/v1.0/users/'
        . rawurlencode($fromEmail) . '/sendMail');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
        ],
        CURLOPT_TIMEOUT => 15,
    ]);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err  = curl_error($ch);
    curl_close($ch);

    if ($curl_err)          return 'cURL error: ' . $curl_err;
    if ($http_code === 202) return true;
    $decoded = json_decode($response, true);
    return 'Graph error (' . $http_code . '): '
        . ($decoded['error']['message'] ?? $decoded['error']['code'] ?? "HTTP {$http_code}");
};

// ── Step 3: Build & send email ────────────────────────────────
$mail_sent = false;

if ($ms_token_error) {
    $mail_debug['note'] = 'Email skipped — could not obtain Graph access token: ' . $ms_token_error;

} elseif (!$row) {
    $mail_debug['requester_mail'] = [
        'skipped'      => true,
        'reason'       => 'Could not fetch chalani row from DB.',
        'fetch_errors' => array_column($fetch_errs, 'message'),
    ];

// FIX 3: Removed the mail_sent_to_requester_emp === 1 guard that was blocking
//         retries when the flag was set but email never actually arrived.
//         The flag is still set to 1 after a confirmed successful Graph send.
//         To re-enable idempotency, reset the flag manually in DB and uncomment:
// } elseif ((int)($row['mail_sent_to_requester_emp'] ?? 0) === 1) {
//     $mail_debug['requester_mail'] = ['skipped' => true, 'reason' => 'Already sent.'];

} elseif (empty(trim($row['RequesterEmail'] ?? ''))) {
    $mail_debug['requester_mail'] = [
        'skipped' => true,
        // FIX 4: Show which empCode has no email for easier debugging
        'reason'  => 'RequesterEmail is empty in Employee_Information for empCode: '
                     . ($row['chalani_requester_empCode'] ?? 'unknown'),
    ];

} else {
    $requester_name  = htmlspecialchars($row['RequesterName'] ?? 'Employee');
    $requester_email = trim($row['RequesterEmail']);
    $chalani_no      = htmlspecialchars($row['chalani_number']                   ?? '');
    $chalani_subj    = htmlspecialchars($row['chalani_subject']                  ?? '');
    $receiver        = htmlspecialchars($row['patra_receiver_for_chalani']       ?? '');
    $receiver_cc_raw = trim($row['patra_receiver_for_chalani_AS_CC']             ?? '');
    $receiver_cc     = htmlspecialchars($receiver_cc_raw);
    $approver_name   = htmlspecialchars($row['ApproverName'] ?? 'Darta and Chalani Unit');

    $gender     = strtolower(trim($row['RequesterGender'] ?? ''));
    $salutation = ($gender !== '' && $gender[0] === 'm') ? 'Sir' : 'Ma\'am';

    // FIX 2: Parse CC string into array for actual Graph CC delivery.
    //         Assumes comma-separated emails. Adjust delimiter if needed.
    $cc_email_list = [];
    if ($receiver_cc_raw !== '') {
        $cc_email_list = array_filter(
            array_map('trim', explode(',', $receiver_cc_raw)),
            fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)
        );
    }

    $cc_row = !empty($receiver_cc)
        ? "<tr>
             <td><strong>बोधार्थ</strong></td>
             <td>{$receiver_cc}</td>
           </tr>"
        : "";

    $email_subject = "✅ Chalani Number Assigned";

    // ── Original HTML body — preserved exactly as written ────
    $html_body = "
<!DOCTYPE html>
<html lang='en'>
<head><meta charset='UTF-8'></head>
<body style='font-family:Arial,sans-serif;font-size:14px;color:#333;'>
  <p>Dear {$requester_name} {$salutation},</p>
  <p>Your <strong>Chalani Number</strong> request has been assigned by Darta and Chalani Unit.</p>
  <table border='1' cellpadding='8' cellspacing='0'
         style='border-collapse:collapse;width:100%;max-width:600px;'>
    <tr style='background:#f2f2f2;'>
      <th style='text-align:left;width:40%;'>Field</th>
      <th style='text-align:left;'>Details</th>
    </tr>
    <tr>
      <td><strong>चलानी नम्बर</strong></td>
      <td style='font-weight:bold;color:#27ae60;font-size:16px;'>{$chalani_no}</td>
    </tr>
    <tr>
      <td><strong>विषय</strong></td>
      <td>{$chalani_subj}</td>
    </tr>
    <tr>
      <td><strong>पत्र चलान गर्ने कार्यालयको नाम</strong></td>
      <td>{$receiver}</td>
    </tr>
    {$cc_row}
  </table>
  <br>Darta and Chalani Unit<br>Securities Board of Nepal
  <p style='color:#888;font-size:12px;'>This is an automated notification. Please do not reply to this email.</p>
</body>
</html>";

    // FIX 2: Pass $cc_email_list so CC recipients receive email via Graph
    $result    = $sendViaGraph(
        $ms_access_token,
        MS_GRAPH_SENDER_EMAIL, MS_GRAPH_SENDER_NAME,
        $requester_email, $requester_name,
        $email_subject, $html_body,
        array_values($cc_email_list)
    );
    $mail_sent = ($result === true);

    $mail_debug['requester_mail'] = [
        'to'      => $requester_email,
        'cc'      => array_values($cc_email_list),
        'success' => $mail_sent,
        'detail'  => $mail_sent ? 'Graph 202 Accepted' : $result,
    ];

    if ($mail_sent) {
        $upd_sql  = "
            UPDATE [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON_Requester]
            SET    mail_sent_to_requester_emp = 1
            WHERE  Chalani_SEBON_id           = ?
              AND  chalani_requester_id       = ?
              AND  mail_sent_to_requester_emp = 0
        ";
        $upd_stmt = sqlsrv_query($chalani_conn, $upd_sql, [
            [$chalani_id,                       SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_INT],
            [(int)$row['chalani_requester_id'], SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_INT],
        ]);

        if ($upd_stmt !== false) {
            $mail_debug['update_mail_flag'] = [
                'status'        => 'mail_sent_to_requester_emp set to 1',
                'rows_affected' => sqlsrv_rows_affected($upd_stmt),
            ];
            sqlsrv_free_stmt($upd_stmt);
        } else {
            $upd_errs = sqlsrv_errors(SQLSRV_ERR_ALL);
            $mail_debug['update_mail_flag'] = [
                'status' => 'UPDATE failed',
                'errors' => $upd_errs ? array_column($upd_errs, 'message') : [],
            ];
        }
    }
}

// ── Close DB & respond ────────────────────────────────────────
sqlsrv_close($chalani_conn);

// FIX 5: Response message now clearly states whether mail was sent or not
echo json_encode([
    'success'           => true,
    'message'           => $mail_sent
                            ? 'Chalani approved and notification email sent successfully.'
                            : 'Chalani approved. Note: email notification was not sent — check mail_notification for details.',
    'mail_notification' => array_merge(['mail_sent' => $mail_sent], $mail_debug),
]);
exit();
?>