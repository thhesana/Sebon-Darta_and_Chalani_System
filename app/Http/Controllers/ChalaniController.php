<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Ported 1:1 from CHALANI_MAIN.php and approve_chalani.php, including the
 * Microsoft Graph approval-notification email (now using env-configured
 * credentials instead of hardcoded ones).
 */
class ChalaniController extends Controller
{
    private function fixEncoding($val)
    {
        if (! is_string($val)) {
            return $val;
        }
        if (mb_check_encoding($val, 'UTF-8')) {
            return $val;
        }
        $converted = @mb_convert_encoding($val, 'UTF-8', 'UTF-16LE');
        if ($converted !== false && mb_check_encoding($converted, 'UTF-8')) {
            return $converted;
        }

        return @mb_convert_encoding($val, 'UTF-8', 'Windows-1252');
    }

    private function toNepaliDigits(string $value): string
    {
        return strtr($value, [
            '0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४',
            '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९',
        ]);
    }

    // ── CHALANI_MAIN.php ────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $page = max(1, (int) $request->query('page', 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;

        $totalRows = (int) (DB::selectOne('SELECT COUNT(*) AS total FROM vw_Chalani_Report')->total ?? 0);
        $totalPages = max(1, (int) ceil($totalRows / $limit));

        $sql = '
            SELECT *
            FROM vw_Chalani_Report
            ORDER BY
                CASE WHEN chalani_approved_datetime IS NULL THEN 0 ELSE 1 END,
                fy,
                chalani_number DESC
            OFFSET ? ROWS FETCH NEXT ? ROWS ONLY
        ';
        $rows = DB::select($sql, [$offset, $limit]);

        foreach ($rows as $row) {
            foreach ($row as $k => $v) {
                $row->$k = $this->fixEncoding($v);
            }
        }

        $pendingCount = 0;
        $assignedCount = 0;
        foreach ($rows as $r) {
            if (is_null($r->chalani_approved_datetime)) {
                $pendingCount++;
            } else {
                $assignedCount++;
            }
        }

        return view('chalani.index', compact('rows', 'page', 'limit', 'offset', 'totalRows', 'totalPages', 'pendingCount', 'assignedCount'));
    }

    // ── approve_chalani.php ─────────────────────────────────────────────────
    public function approve(Request $request, $id)
    {
        $approvedByUser = (int) Auth::user()->user_id;
        $approverEmpCode = trim((string) Auth::user()->username);

        if ($approvedByUser <= 0 || $approverEmpCode === '') {
            return response()->json(['success' => false, 'message' => 'Session missing user_id or username.']);
        }

        $chalaniId = (int) $id;
        if ($chalaniId <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid Chalani ID']);
        }

        try {
            DB::select(
                'EXEC [dbo].[usp_Approve_Chalani_SEBON] @Chalani_SEBON_id = ?, @approved_by_user = ?',
                [$chalaniId, $approvedByUser]
            );
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'SP execution FAILED: '.$e->getMessage()]);
        }

        [$mailSent, $mailDebug] = $this->sendApprovalEmail($chalaniId, $approverEmpCode);

        return response()->json([
            'success' => true,
            'message' => $mailSent
                ? 'Chalani approved and notification email sent successfully.'
                : 'Chalani approved. Note: email notification was not sent — check mail_notification for details.',
            'mail_notification' => array_merge(['mail_sent' => $mailSent], $mailDebug),
        ]);
    }

    /**
     * Sends the "Chalani Number Assigned" email to the requester (CC: बोधार्थ)
     * and sets mail_sent_to_requester_emp = 1 on success.
     * Used by approve(); can also be called on its own to resend.
     *
     * @return array{0: bool, 1: array} [mailSent, mailDebug]
     */
    public function sendApprovalEmail(int $chalaniId, string $approverEmpCode): array
    {
        $fetchSql = "
            SELECT TOP 1
                csr.chalani_requester_id,
                csr.Chalani_SEBON_id,
                csr.chalani_requester_empCode,
                csr.mail_sent_to_requester_emp,
                cs.chalani_number,
                fym.fy AS FY_NAME,
                cs.chalani_subject,
                cs.patra_receiver_for_chalani,
                cs.patra_receiver_for_chalani_AS_CC,
                req.EmpName  AS RequesterName,
                req.Email    AS RequesterEmail,
                req.Gender   AS RequesterGender,
                approver.EmpName AS ApproverName
            FROM [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON] cs
            LEFT JOIN [Darta_Chalani_Centralise_System].[dbo].[fiscal_year_master] fym
                ON cs.fiscal_year_master_id = fym.fiscal_year_master_id
            LEFT JOIN [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON_Requester] csr
                ON cs.Chalani_SEBON_id = csr.Chalani_SEBON_id
            LEFT JOIN [".config('database.employee_db_bracket')."].[dbo].[Employee_Information] req
                ON csr.chalani_requester_empCode = req.EmpPersonalCode
            LEFT JOIN [".config('database.employee_db_bracket')."].[dbo].[Employee_Information] approver
                ON approver.EmpPersonalCode = ?
            WHERE cs.Chalani_SEBON_id = ?
        ";

        $row = null;
        try {
            $rows = DB::select($fetchSql, [$approverEmpCode, $chalaniId]);
            $row = $rows[0] ?? null;
        } catch (\Throwable $e) {
            // Mirrors legacy behaviour: fetch failure just skips the email, approval still succeeded.
        }

        $mailDebug = [];
        $mailSent = false;

        $msTokenError = null;
        $msAccessToken = null;

        try {
            $tokenResponse = Http::asForm()->timeout(15)->post(
                'https://login.microsoftonline.com/'.config('services.ms_graph.tenant_id').'/oauth2/v2.0/token',
                [
                    'grant_type' => 'client_credentials',
                    'client_id' => config('services.ms_graph.client_id'),
                    'client_secret' => config('services.ms_graph.client_secret'),
                    'scope' => 'https://graph.microsoft.com/.default',
                ]
            );

            if ($tokenResponse->successful()) {
                $msAccessToken = $tokenResponse->json('access_token');
                if (empty($msAccessToken)) {
                    $msTokenError = 'Token response did not contain access_token.';
                }
            } else {
                $decoded = $tokenResponse->json();
                $msTokenError = 'Token fetch failed (HTTP '.$tokenResponse->status().'): '
                    .($decoded['error_description'] ?? $decoded['error'] ?? $tokenResponse->body());
            }
        } catch (\Throwable $e) {
            $msTokenError = 'Token cURL error: '.$e->getMessage();
        }

        $mailDebug['oauth_token_fetched'] = ($msAccessToken !== null);
        if ($msTokenError) {
            $mailDebug['oauth_token_error'] = $msTokenError;
        }

        if ($msTokenError) {
            $mailDebug['note'] = 'Email skipped — could not obtain Graph access token: '.$msTokenError;
        } elseif (! $row) {
            $mailDebug['requester_mail'] = [
                'skipped' => true,
                'reason' => 'Could not fetch chalani row from DB.',
            ];
        } elseif (empty(trim((string) ($row->RequesterEmail ?? '')))) {
            $mailDebug['requester_mail'] = [
                'skipped' => true,
                'reason' => 'RequesterEmail is empty in Employee_Information for empCode: '
                    .($row->chalani_requester_empCode ?? 'unknown'),
            ];
        } else {
            $requesterName = e($row->RequesterName ?? 'Employee');
            $requesterEmail = trim($row->RequesterEmail);
            $fyName = trim((string) ($row->FY_NAME ?? ''));
            $chalaniNo = e($this->toNepaliDigits(
                ($fyName !== '' ? $fyName.'-' : '').(string) ($row->chalani_number ?? '')
            ));
            $chalaniSubj = e($row->chalani_subject ?? '');
            $receiver = e($row->patra_receiver_for_chalani ?? '');
            $receiverCcRaw = trim((string) ($row->patra_receiver_for_chalani_AS_CC ?? ''));
            $receiverCc = e($receiverCcRaw);
            $approverName = e($row->ApproverName ?? 'Darta and Chalani Unit');

            $gender = strtolower(trim((string) ($row->RequesterGender ?? '')));
            $salutation = ($gender !== '' && $gender[0] === 'm') ? 'Sir' : "Ma'am";

            $ccEmailList = [];
            if ($receiverCcRaw !== '') {
                $ccEmailList = array_values(array_filter(
                    array_map('trim', explode(',', $receiverCcRaw)),
                    fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)
                ));
            }

            $ccRow = $receiverCc !== ''
                ? "<tr><td><strong>बोधार्थ</strong></td><td>{$receiverCc}</td></tr>"
                : '';

            $emailSubject = '✅ Chalani Number Assigned';

            $htmlBody = "
<!DOCTYPE html>
<html lang='en'>
<head><meta charset='UTF-8'></head>
<body style='font-family:Arial,sans-serif;font-size:14px;color:#333;'>
  <p>Dear {$requesterName} {$salutation},</p>
  <p>Your <strong>Chalani Number</strong> request has been assigned by Darta and Chalani Unit.</p>
  <table border='1' cellpadding='8' cellspacing='0'
         style='border-collapse:collapse;width:100%;max-width:600px;'>
    <tr style='background:#f2f2f2;'>
      <th style='text-align:left;width:40%;'>Field</th>
      <th style='text-align:left;'>Details</th>
    </tr>
    <tr>
      <td><strong>चलानी नम्बर</strong></td>
      <td style='font-weight:bold;color:#27ae60;font-size:16px;'>{$chalaniNo}</td>
    </tr>
    <tr>
      <td><strong>विषय</strong></td>
      <td>{$chalaniSubj}</td>
    </tr>
    <tr>
      <td><strong>पत्र चलान गर्ने कार्यालयको नाम</strong></td>
      <td>{$receiver}</td>
    </tr>
    {$ccRow}
  </table>
  <br>Darta and Chalani Unit<br>Securities Board of Nepal
  <p style='color:#888;font-size:12px;'>This is an automated notification. Please do not reply to this email.</p>
</body>
</html>";

            $result = $this->sendViaGraph(
                $msAccessToken,
                config('services.ms_graph.sender_email'),
                config('services.ms_graph.sender_name'),
                $requesterEmail,
                $requesterName,
                $emailSubject,
                $htmlBody,
                $ccEmailList
            );
            $mailSent = ($result === true);

            $mailDebug['requester_mail'] = [
                'to' => $requesterEmail,
                'cc' => $ccEmailList,
                'success' => $mailSent,
                'detail' => $mailSent ? 'Graph 202 Accepted' : $result,
            ];

            if ($mailSent) {
                try {
                    $affected = DB::update('
                        UPDATE [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON_Requester]
                        SET    mail_sent_to_requester_emp = 1
                        WHERE  Chalani_SEBON_id           = ?
                          AND  chalani_requester_id       = ?
                          AND  mail_sent_to_requester_emp = 0
                    ', [$chalaniId, (int) $row->chalani_requester_id]);

                    $mailDebug['update_mail_flag'] = [
                        'status' => 'mail_sent_to_requester_emp set to 1',
                        'rows_affected' => $affected,
                    ];
                } catch (\Throwable $e) {
                    $mailDebug['update_mail_flag'] = [
                        'status' => 'UPDATE failed',
                        'errors' => [$e->getMessage()],
                    ];
                }
            }
        }

        return [$mailSent, $mailDebug];
    }

    private function sendViaGraph(
        string $accessToken,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        array $ccEmails = []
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
            'body' => ['contentType' => 'HTML', 'content' => $htmlBody],
            'from' => ['emailAddress' => ['address' => $fromEmail, 'name' => $fromName]],
            'toRecipients' => [[
                'emailAddress' => ['address' => $toEmail, 'name' => $toName],
            ]],
        ];

        if (! empty($ccRecipients)) {
            $message['ccRecipients'] = $ccRecipients;
        }

        try {
            $response = Http::withToken($accessToken)
                ->timeout(15)
                ->post('https://graph.microsoft.com/v1.0/users/'.rawurlencode($fromEmail).'/sendMail', [
                    'message' => $message,
                    'saveToSentItems' => true,
                ]);

            if ($response->status() === 202) {
                return true;
            }

            $decoded = $response->json();

            return 'Graph error ('.$response->status().'): '
                .($decoded['error']['message'] ?? $decoded['error']['code'] ?? 'HTTP '.$response->status());
        } catch (\Throwable $e) {
            return 'cURL error: '.$e->getMessage();
        }
    }
}
