<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\NotificationModel;
use Throwable;

class Mailer
{
    /**
     * Send an HTML email via configured SMTP or PHP mail(), and always record in email_logs + storage/mail.log.
     */
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $emailType = 'general',
        ?int $assetId = null,
        ?int $userId = null
    ): array {
        $config = require __DIR__ . '/../../config/app.php';
        $mail = $config['mail'] ?? [];
        $fromEmail = $mail['from_address'] ?? 'noreply@lelang.maka.id';
        $fromName = $mail['from_name'] ?? 'LELANG MAKA';

        $deliveryStatus = 'logged';
        $errorMessage = null;

        if (!($mail['enabled'] ?? true)) {
            $deliveryStatus = 'disabled';
        } elseif ($toEmail !== '' && filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            if (!empty($mail['host'])) {
                try {
                    self::sendViaSmtp($mail, $fromEmail, $fromName, $toEmail, $toName, $subject, $htmlBody);
                    $deliveryStatus = 'sent_smtp';
                } catch (Throwable $e) {
                    $deliveryStatus = 'failed_smtp';
                    $errorMessage = $e->getMessage();
                }
            } else {
                // Attempt native PHP mail() when sendmail is configured (common on cPanel), otherwise keep logged
                $sendmailPath = (string) ini_get('sendmail_path');
                $smtpIni = (string) ini_get('SMTP');
                $canTryMail = ($sendmailPath !== '') || (PHP_OS_FAMILY !== 'Windows' && $smtpIni !== '');
                if ($canTryMail && function_exists('mail')) {
                    $headers = [
                        'MIME-Version: 1.0',
                        'Content-type: text/html; charset=UTF-8',
                        'From: ' . sprintf('"%s" <%s>', addslashes($fromName), $fromEmail),
                    ];
                    $ok = @mail($toEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $htmlBody, implode("\r\n", $headers));
                    $deliveryStatus = $ok ? 'sent_mail' : 'logged';
                }
            }
        } else {
            $deliveryStatus = 'skipped_no_email';
        }

        // Persist to database audit log
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO email_logs (asset_id, user_id, recipient_email, recipient_name, email_type, subject, body_html, delivery_status, error_message)
                 VALUES (:asset_id, :user_id, :recipient_email, :recipient_name, :email_type, :subject, :body_html, :delivery_status, :error_message)'
            );
            $stmt->execute([
                ':asset_id' => $assetId,
                ':user_id' => $userId,
                ':recipient_email' => $toEmail,
                ':recipient_name' => $toName,
                ':email_type' => $emailType,
                ':subject' => $subject,
                ':body_html' => $htmlBody,
                ':delivery_status' => $deliveryStatus,
                ':error_message' => $errorMessage,
            ]);
        } catch (Throwable) {
            // Never crash application flow on mail log failure
        }

        // Append lightweight file log for troubleshooting
        $logLine = sprintf(
            "[%s] [%s] [%s] To: %s <%s> | Subject: %s\n",
            date('Y-m-d H:i:s'),
            $emailType,
            $deliveryStatus,
            $toName,
            $toEmail,
            $subject
        );
        @file_put_contents(dirname(__DIR__, 2) . '/storage/mail.log', $logLine, FILE_APPEND);

        return ['status' => $deliveryStatus, 'error' => $errorMessage];
    }

    /**
     * Triggered atomically once when an auction transitions to closed.
     * Sends Winner Invoice email (with Company Bank Account + Upload Proof button),
     * Loser apology emails, and creates corresponding in-app notifications.
     */
    public static function dispatchAuctionClosureEmails(int $assetId): void
    {
        $pdo = Database::getConnection();

        // Atomic guard so emails are never dispatched twice
        $deadlineStr = Helpers::addWorkingDays(date('Y-m-d H:i:s'), 3);
        $guard = $pdo->prepare(
            "UPDATE assets
             SET status = 'closed',
                 closed_notified_at = NOW(),
                 payment_deadline_at = COALESCE(payment_deadline_at, :deadline),
                 payment_reminder_sent_at = NULL
             WHERE id = :id AND closed_notified_at IS NULL"
        );
        $guard->execute([':deadline' => $deadlineStr, ':id' => $assetId]);
        if ($guard->rowCount() !== 1) {
            return;
        }

        $assetStmt = $pdo->prepare(
            'SELECT a.*, c.name AS company_name, c.bank_name, c.account_number, c.account_holder
             FROM assets a
             LEFT JOIN companies c ON c.id = a.company_id
             WHERE a.id = :id
             LIMIT 1'
        );
        $assetStmt->execute([':id' => $assetId]);
        $asset = $assetStmt->fetch();
        if (!$asset) {
            return;
        }

        // Fetch all distinct active (non-forfeited) bidders for this asset along with winning flag
        $biddersStmt = $pdo->prepare(
            'SELECT
                b.user_id,
                u.nip,
                u.full_name,
                u.department,
                u.email,
                MAX(b.bid_amount) AS my_max_bid,
                MAX(b.is_highest) AS is_winner
             FROM biddings b
             JOIN users u ON u.id = b.user_id
             WHERE b.asset_id = :asset_id AND b.is_forfeited = 0
             GROUP BY b.user_id, u.nip, u.full_name, u.department, u.email'
        );
        $biddersStmt->execute([':asset_id' => $assetId]);
        $participants = $biddersStmt->fetchAll();

        if (empty($participants)) {
            return;
        }

        $winner = null;
        $losers = [];
        foreach ($participants as $p) {
            if ((int) $p['is_winner'] === 1) {
                $winner = $p;
            } else {
                $losers[] = $p;
            }
        }

        $config = require __DIR__ . '/../../config/app.php';
        $gaExtra = (string) ($config['mail']['ga_notify_email'] ?? '');
        $gaRecipients = self::resolveRoleRecipients(['admin_aset'], $gaExtra, 'Tim GA MAKA');
        $companyName = $asset['company_name'] ?: 'PT Makna Angan Karya Andanu';
        $bankName = $asset['bank_name'] ?: 'BCA';
        $accountNumber = $asset['account_number'] ?: '-';
        $accountHolder = $asset['account_holder'] ?: $companyName;

        if ($winner) {
            $finalPrice = (float) $winner['my_max_bid'];
            $finalPriceFmt = Helpers::formatRupiah($finalPrice);
            $uploadUrl = Helpers::absoluteUrl('/pembayaran/' . $assetId);
            $deadline = (string) ($asset['payment_deadline_at'] ?: $deadlineStr);
            $deadlineFmt = Helpers::formatDateWib($deadline);
            $subject = "Selamat Anda Memenangkan Lelang {$asset['title']} ({$asset['asset_code']})";

            $html = self::buildWinnerInvoiceEmail(
                $winner,
                $asset,
                $companyName,
                $bankName,
                $accountNumber,
                $accountHolder,
                $finalPriceFmt,
                $uploadUrl,
                $deadline
            );

            self::send(
                (string) ($winner['email'] ?? ''),
                (string) $winner['full_name'],
                $subject,
                $html,
                'winner_invoice',
                $assetId,
                (int) $winner['user_id']
            );

            NotificationModel::create(
                (int) $winner['user_id'],
                $assetId,
                'auction_won',
                'Selamat! Anda Memenangkan Lelang',
                "Anda memenangkan lelang {$asset['title']} ({$asset['asset_code']}) seharga {$finalPriceFmt}. Transfer ke {$bankName} {$accountNumber} ({$companyName}) sebelum {$deadlineFmt} lalu upload bukti bayar.",
                '/pembayaran/' . $assetId
            );

            // Notify Tim GA via email + web notification about the auction winner and invoice amount
            $gaSubject = "Notifikasi Tim GA: {$winner['full_name']} Memenangkan Lelang {$asset['title']} ({$asset['asset_code']})";
            $gaHtml = self::buildGaWinnerAlertEmail(
                $winner,
                $asset,
                $companyName,
                $bankName,
                $accountNumber,
                $finalPriceFmt,
                Helpers::absoluteUrl('/admin?tab=finance'),
                $deadline
            );
            self::sendToRecipients($gaRecipients, $gaSubject, $gaHtml, 'ga_winner_alert', $assetId);

            NotificationModel::notifyRoles(
                ['super_admin', 'admin_aset'],
                $assetId,
                'auction_won_ga',
                'Lelang Ditutup — Pemenang Ditentukan',
                "{$winner['full_name']} (NIP {$winner['nip']}) memenangkan {$asset['title']} ({$asset['asset_code']}) dan harus membayar seharga {$finalPriceFmt} (tenggat {$deadlineFmt}).",
                '/admin?tab=finance'
            );
        }

        $finalWinningAmount = $winner ? Helpers::formatRupiah((float) $winner['my_max_bid']) : Helpers::formatRupiah((float) $asset['open_bid']);
        $katalogUrl = Helpers::absoluteUrl('/katalog');

        foreach ($losers as $loser) {
            $subject = "Maaf Anda Tidak Memenangkan Lelang Product {$asset['title']} ({$asset['asset_code']})";
            $html = self::buildLoserNoticeEmail($loser, $asset, $finalWinningAmount, $katalogUrl);

            self::send(
                (string) ($loser['email'] ?? ''),
                (string) $loser['full_name'],
                $subject,
                $html,
                'loser_notice',
                $assetId,
                (int) $loser['user_id']
            );

            NotificationModel::create(
                (int) $loser['user_id'],
                $assetId,
                'auction_lost',
                'Lelang Selesai — Belum Beruntung',
                "Maaf Anda tidak memenangkan lelang product {$asset['title']} ({$asset['asset_code']}). Cek aset menarik lainnya di Katalog!",
                '/katalog'
            );
        }
    }

    /**
     * H-1 Payment Reminder: sent 1 working day before payment_deadline_at if winner has not uploaded payment proof yet.
     */
    public static function sendPaymentReminderH1(int $assetId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT a.*, c.name AS company_name, c.bank_name, c.account_number, c.account_holder,
                    b.user_id AS winner_user_id, b.bid_amount AS winner_bid_amount,
                    u.nip AS winner_nip, u.full_name AS winner_name, u.email AS winner_email
             FROM assets a
             LEFT JOIN companies c ON c.id = a.company_id
             JOIN biddings b ON b.asset_id = a.id AND b.is_highest = 1 AND b.is_forfeited = 0
             JOIN users u ON u.id = b.user_id
             WHERE a.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $assetId]);
        $row = $stmt->fetch();
        if (!$row) {
            return;
        }

        $companyName = $row['company_name'] ?: 'PT Makna Angan Karya Andanu';
        $bankName = $row['bank_name'] ?: 'BCA';
        $accountNumber = $row['account_number'] ?: '-';
        $accountHolder = $row['account_holder'] ?: $companyName;
        $amountFmt = Helpers::formatRupiah((float) $row['winner_bid_amount']);
        $deadlineFmt = Helpers::formatDateWib((string) $row['payment_deadline_at']);
        $uploadUrl = Helpers::absoluteUrl('/pembayaran/' . $assetId);
        $invoiceNo = 'INV-' . date('Ymd') . '-' . str_pad((string) $assetId, 3, '0', STR_PAD_LEFT);
        $rekeningHtml = 'Bank ' . Helpers::e($bankName) . ' • ' . Helpers::e($accountNumber)
            . '<br><span style="font-weight: 400; font-size: 12px; color: #4B5563;">a.n. ' . Helpers::e($accountHolder) . '</span>';

        $subject = "Pengingat Pembayaran H-1: {$row['title']} ({$row['asset_code']})";
        $html = self::renderMakaEmail([
            'greeting' => 'Hai ' . ($row['winner_name'] ?: 'Pemenang Lelang') . ',',
            'headline' => "Reminder H-1: Segera Selesaikan Pembayaran {$row['title']}",
            'intro' => "Kami mengingatkan bahwa tenggat pembayaran untuk lelang yang Anda menangkan tinggal <strong>1 hari kerja lagi</strong>. Jika hingga tenggat bayar belum mengunggah bukti transfer, maka hak pemenang akan dipindahtangankan ke pemenang ke-2.",
            'rows' => [
                ['label' => 'No. Invoice', 'value' => $invoiceNo, 'highlight' => true],
                ['label' => 'Nama Barang', 'value' => $row['title'] . ' (' . $row['asset_code'] . ')'],
                ['label' => 'Company', 'value' => $companyName],
                ['label' => 'Rekening Tujuan', 'value' => $rekeningHtml, 'rawHtml' => true],
                ['label' => 'Tenggat Bayar', 'value' => $deadlineFmt],
                ['label' => 'Total Harga', 'value' => $amountFmt, 'boldLarge' => true],
            ],
            'ctaPrompt' => 'Segera lakukan pembayaran dan unggah bukti transfer sebelum tenggat berakhir:',
            'ctaLabel' => 'Upload Bukti Pembayaran',
            'ctaUrl' => $uploadUrl,
            'ctaBg' => '#D97706',
        ]);

        self::send(
            (string) ($row['winner_email'] ?? ''),
            (string) $row['winner_name'],
            $subject,
            $html,
            'payment_reminder_h1',
            $assetId,
            (int) $row['winner_user_id']
        );

        NotificationModel::create(
            (int) $row['winner_user_id'],
            $assetId,
            'payment_reminder',
            'Reminder H-1 Pembayaran Lelang',
            "Pengingat H-1: Segera transfer {$amountFmt} dan unggah bukti pembayaran untuk {$row['title']} sebelum {$deadlineFmt} agar tidak dipindahtangankan ke pemenang ke-2.",
            '/pembayaran/' . $assetId
        );
    }

    /**
     * Triggered after 3 working days with no payment proof:
     * sends apology/forfeit notice to previous winner and winner invoice + GA alert for 2nd winner (if any).
     */
    public static function sendWinnerForfeitAndTransferEmails(
        int $assetId,
        array $forfeitedWinner,
        ?array $nextWinner,
        ?string $newDeadline
    ): void {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT a.*, c.name AS company_name, c.bank_name, c.account_number, c.account_holder
             FROM assets a
             LEFT JOIN companies c ON c.id = a.company_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $assetId]);
        $asset = $stmt->fetch();
        if (!$asset) {
            return;
        }

        $config = require __DIR__ . '/../../config/app.php';
        $gaExtra = (string) ($config['mail']['ga_notify_email'] ?? '');
        $gaRecipients = self::resolveRoleRecipients(['admin_aset'], $gaExtra, 'Tim GA MAKA');
        $companyName = $asset['company_name'] ?: 'PT Makna Angan Karya Andanu';
        $bankName = $asset['bank_name'] ?: 'BCA';
        $accountNumber = $asset['account_number'] ?: '-';
        $accountHolder = $asset['account_holder'] ?: $companyName;

        $oldPriceFmt = Helpers::formatRupiah((float) $forfeitedWinner['bid_amount']);
        $katalogUrl = Helpers::absoluteUrl('/katalog');

        // 1. Apology email + web notification to previous winner who missed the 3-working-day deadline
        $forfeitMsg = $nextWinner
            ? "Mohon maaf, batas waktu pembayaran maksimal 3 hari kerja untuk product <strong>" . Helpers::e($asset['title']) . " (" . Helpers::e($asset['asset_code']) . ")</strong> telah berakhir tanpa bukti pembayaran, sehingga status pemenang <strong>dipindahtangankan ke pemenang ke-2</strong>."
            : "Mohon maaf, batas waktu pembayaran maksimal 3 hari kerja untuk product <strong>" . Helpers::e($asset['title']) . " (" . Helpers::e($asset['asset_code']) . ")</strong> telah berakhir tanpa bukti pembayaran, sehingga hak pemenang dibatalkan.";

        $forfeitSubject = "Mohon Maaf: Hak Pemenang Lelang Dipindahtangankan — {$asset['title']} ({$asset['asset_code']})";
        $forfeitHtml = self::renderMakaEmail([
            'greeting' => 'Hai ' . ($forfeitedWinner['full_name'] ?? 'Karyawan MAKA') . ',',
            'headline' => "Mohon Maaf, Lelang {$asset['title']} Dipindahtangankan ke Pemenang Ke-2",
            'intro' => $forfeitMsg,
            'boxTitle' => 'Detail Pembatalan Lelang',
            'rows' => [
                ['label' => 'Pemenang Sebelumnya', 'value' => $forfeitedWinner['full_name'] . ' (' . $forfeitedWinner['nip'] . ')'],
                ['label' => 'Kode & Nama Barang', 'value' => $asset['asset_code'] . ' — ' . $asset['title']],
                ['label' => 'Nominal Tawaran', 'value' => $oldPriceFmt],
                ['label' => 'Keterangan', 'value' => $nextWinner ? 'Melewati tenggat 3 hari kerja — dipindahtangankan ke pemenang ke-2' : 'Melewati tenggat 3 hari kerja — hak pemenang gugur'],
            ],
            'ctaPrompt' => 'Anda tetap dapat mengikuti penawaran aset lainnya di Portal LELANG MAKA:',
            'ctaLabel' => 'Lihat Katalog Lelang',
            'ctaUrl' => $katalogUrl,
            'ctaBg' => '#DC2626',
        ]);

        self::send(
            (string) ($forfeitedWinner['email'] ?? ''),
            (string) $forfeitedWinner['full_name'],
            $forfeitSubject,
            $forfeitHtml,
            'winner_forfeit_notice',
            $assetId,
            (int) $forfeitedWinner['user_id']
        );

        NotificationModel::create(
            (int) $forfeitedWinner['user_id'],
            $assetId,
            'winner_forfeited',
            'Batas Pembayaran Berakhir (3 Hari Kerja)',
            "Maaf, karena belum ada bukti pembayaran hingga 3 hari kerja, lelang {$asset['title']} ({$asset['asset_code']}) dipindahtangankan ke pemenang ke-2.",
            '/katalog'
        );

        // 2. If 2nd winner exists, send them full Winner Invoice + notify Tim GA
        if ($nextWinner) {
            $nextWinner['my_max_bid'] = $nextWinner['bid_amount'];
            $newPriceFmt = Helpers::formatRupiah((float) $nextWinner['bid_amount']);
            $uploadUrl = Helpers::absoluteUrl('/pembayaran/' . $assetId);
            $deadline = $newDeadline ?: Helpers::addWorkingDays(date('Y-m-d H:i:s'), 3);
            $deadlineFmt = Helpers::formatDateWib($deadline);

            $winSubject = "Selamat Anda Memenangkan Lelang {$asset['title']} ({$asset['asset_code']})";
            $winHtml = self::buildWinnerInvoiceEmail(
                $nextWinner,
                $asset,
                $companyName,
                $bankName,
                $accountNumber,
                $accountHolder,
                $newPriceFmt,
                $uploadUrl,
                $deadline
            );
            self::send(
                (string) ($nextWinner['email'] ?? ''),
                (string) $nextWinner['full_name'],
                $winSubject,
                $winHtml,
                'winner_invoice',
                $assetId,
                (int) $nextWinner['user_id']
            );

            NotificationModel::create(
                (int) $nextWinner['user_id'],
                $assetId,
                'auction_won',
                'Selamat! Anda Menjadi Pemenang Lelang',
                "Lelang {$asset['title']} ({$asset['asset_code']}) dipindahtangankan kepada Anda seharga {$newPriceFmt}. Transfer ke {$bankName} {$accountNumber} sebelum {$deadlineFmt} dan upload bukti bayar.",
                '/pembayaran/' . $assetId
            );

            $gaSubject = "Notifikasi Tim GA: Pemenang {$asset['title']} Dipindahtangankan ke {$nextWinner['full_name']}";
            $gaHtml = self::buildGaWinnerAlertEmail(
                $nextWinner,
                $asset,
                $companyName,
                $bankName,
                $accountNumber,
                $newPriceFmt,
                Helpers::absoluteUrl('/admin?tab=finance'),
                $deadline
            );
            self::sendToRecipients($gaRecipients, $gaSubject, $gaHtml, 'ga_winner_alert', $assetId);

            NotificationModel::notifyRoles(
                ['super_admin', 'admin_aset'],
                $assetId,
                'auction_won_ga',
                'Pemenang Dipindahtangankan (Ke-2)',
                "{$forfeitedWinner['full_name']} tidak membayar dalam 3 hari kerja. Pemenang {$asset['title']} dipindahtangankan ke {$nextWinner['full_name']} ({$newPriceFmt}, tenggat {$deadlineFmt}).",
                '/admin?tab=finance'
            );
        } else {
            NotificationModel::notifyRoles(
                ['super_admin', 'admin_aset'],
                $assetId,
                'winner_forfeited',
                'Pemenang Gugur (Tidak Ada Penawar Ke-2)',
                "{$forfeitedWinner['full_name']} tidak membayar {$asset['title']} dalam 3 hari kerja dan tidak ada penawar ke-2.",
                '/admin?tab=aset'
            );
        }
    }

    /**
     * Triggered when the auction winner uploads payment proof:
     * emails Finance (with "Verifikasi Lunas" button -> /admin?tab=finance) + creates in-app alerts.
     */
    public static function sendPaymentUploadedAlertToFinance(array $asset, array $winner, float $amount): void
    {
        $config = require __DIR__ . '/../../config/app.php';
        $financeExtra = (string) ($config['mail']['finance_notify_email'] ?? '');
        $financeRecipients = self::resolveRoleRecipients(['admin_finance'], $financeExtra, 'Tim Finance MAKA');
        $amountFmt = Helpers::formatRupiah($amount);
        $reviewUrl = Helpers::absoluteUrl('/admin?tab=finance');
        $companyName = $asset['company_name'] ?: 'PT Makna Angan Karya Andanu';
        $invoiceNo = 'INV-' . date('Ymd') . '-' . str_pad((string) $asset['id'], 3, '0', STR_PAD_LEFT);

        $subject = "Verifikasi Pembayaran: {$winner['full_name']} Sudah Bayar {$asset['title']} ({$asset['asset_code']})";
        $html = self::renderMakaEmail([
            'greeting' => 'Halo Tim Finance MAKA,',
            'headline' => "{$winner['full_name']} Sudah Membayar untuk {$asset['title']}",
            'intro' => "User <strong>" . Helpers::e($winner['full_name']) . " (NIP " . Helpers::e($winner['nip']) . ")</strong> sudah mengunggah bukti pembayaran untuk product <strong>" . Helpers::e($asset['title']) . " (" . Helpers::e($asset['asset_code']) . ")</strong> dengan harga <strong>" . Helpers::e($amountFmt) . "</strong>.",
            'rows' => [
                ['label' => 'No. Invoice', 'value' => $invoiceNo, 'highlight' => true],
                ['label' => 'Pembeli / NIP', 'value' => $winner['full_name'] . ' (' . $winner['nip'] . ' • ' . ($winner['department'] ?? '-') . ')'],
                ['label' => 'Product Lelang', 'value' => $asset['title'] . ' (' . $asset['asset_code'] . ')'],
                ['label' => 'Company Pemilik', 'value' => $companyName],
                ['label' => 'Harga Dibayar', 'value' => $amountFmt, 'boldLarge' => true],
                ['label' => 'Status', 'value' => 'Menunggu Verifikasi Lunas Finance'],
            ],
            'ctaPrompt' => 'Silakan periksa bukti transfer dan klik tombol di bawah untuk memverifikasi pelunasan:',
            'ctaLabel' => 'Verifikasi Lunas',
            'ctaUrl' => $reviewUrl,
        ]);

        self::sendToRecipients($financeRecipients, $subject, $html, 'finance_payment_alert', (int) $asset['id']);

        NotificationModel::notifyRoles(
            ['admin_finance', 'super_admin', 'admin_aset'],
            (int) $asset['id'],
            'payment_uploaded',
            'Pembayaran Lelang Masuk',
            "{$winner['full_name']} (NIP {$winner['nip']}) sudah membayar untuk product {$asset['title']} ({$asset['asset_code']}) seharga {$amountFmt}.",
            '/admin?tab=finance'
        );
    }

    public static function sendPaymentUploadedAlertToGA(array $asset, array $winner, float $amount): void
    {
        self::sendPaymentUploadedAlertToFinance($asset, $winner, $amount);
    }

    /**
     * Triggered when Finance clicks "Verifikasi Lunas":
     * notifies BOTH the winning user and Tim GA via email + in-app notification.
     */
    public static function sendPaymentVerifiedNotifications(array $asset, array $payer, float $amount, ?array $verifier = null): void
    {
        $config = require __DIR__ . '/../../config/app.php';
        $gaExtra = (string) ($config['mail']['ga_notify_email'] ?? '');
        $gaRecipients = self::resolveRoleRecipients(['admin_aset'], $gaExtra, 'Tim GA MAKA');
        $amountFmt = Helpers::formatRupiah($amount);
        $assetId = (int) $asset['id'];
        $payerId = (int) $payer['id'];
        $payerName = (string) ($payer['full_name'] ?? 'Karyawan MAKA');
        $payerNip = (string) ($payer['nip'] ?? '-');
        $verifierName = $verifier ? (string) ($verifier['full_name'] ?? 'Tim Finance') : 'Tim Finance';
        $invoiceNo = 'INV-' . date('Ymd') . '-' . str_pad((string) $assetId, 3, '0', STR_PAD_LEFT);
        $payUrl = Helpers::absoluteUrl('/pembayaran/' . $assetId);
        $adminUrl = Helpers::absoluteUrl('/admin?tab=finance');

        // 1. User notification + email
        NotificationModel::create(
            $payerId,
            $assetId,
            'payment_verified',
            'Pembayaran Anda Sudah Diverifikasi',
            "Pembayaran Anda Sudah Diverifikasi untuk product {$asset['title']} ({$asset['asset_code']}) seharga {$amountFmt}. Tim GA akan segera menghubungi Anda untuk serah terima unit.",
            '/pembayaran/' . $assetId
        );

        $userSubject = "Pembayaran Anda Sudah Diverifikasi — {$asset['title']} ({$asset['asset_code']})";
        $userHtml = self::renderMakaEmail([
            'greeting' => "Hai {$payerName},",
            'headline' => 'Pembayaran Anda Sudah Diverifikasi!',
            'intro' => "Pembayaran Anda untuk product lelang <strong>" . Helpers::e($asset['title']) . " (" . Helpers::e($asset['asset_code']) . ")</strong> telah diverifikasi sebagai <strong>LUNAS</strong> oleh Tim Finance. Tim GA akan segera menghubungi Anda untuk jadwal serah terima unit.",
            'rows' => [
                ['label' => 'No. Invoice', 'value' => $invoiceNo, 'highlight' => true],
                ['label' => 'Nama Barang', 'value' => $asset['title'] . ' (' . $asset['asset_code'] . ')'],
                ['label' => 'Total Dibayar', 'value' => $amountFmt, 'boldLarge' => true],
                ['label' => 'Status Pembayaran', 'value' => 'Lunas Terverifikasi'],
            ],
            'ctaPrompt' => 'Lihat status invoice & bukti pembayaran Anda di portal:',
            'ctaLabel' => 'Lihat Status Pembayaran',
            'ctaUrl' => $payUrl,
        ]);
        self::send((string) ($payer['email'] ?? ''), $payerName, $userSubject, $userHtml, 'payment_verified_user', $assetId, $payerId);

        // 2. Tim GA notification + email
        $gaMsg = "Tim Finance telah memverifikasi pembayaran untuk product lelang {$asset['title']} ({$asset['asset_code']}) dari user {$payerName} (NIP {$payerNip}) sebesar {$amountFmt}.";
        NotificationModel::notifyRoles(
            ['super_admin', 'admin_aset'],
            $assetId,
            'ga_payment_verified',
            'Pembayaran Diverifikasi Tim Finance',
            $gaMsg,
            '/admin?tab=finance'
        );

        $gaSubject = "Tim Finance Telah Memverifikasi Pembayaran — {$asset['title']} ({$asset['asset_code']})";
        $gaHtml = self::renderMakaEmail([
            'greeting' => 'Halo Tim GA MAKA,',
            'headline' => 'Pembayaran Lelang Telah Diverifikasi Lunas',
            'intro' => "Tim Finance (<strong>" . Helpers::e($verifierName) . "</strong>) telah memverifikasi pembayaran untuk product lelang <strong>" . Helpers::e($asset['title']) . " (" . Helpers::e($asset['asset_code']) . ")</strong> dari user <strong>" . Helpers::e($payerName) . " (NIP " . Helpers::e($payerNip) . ")</strong>.",
            'rows' => [
                ['label' => 'No. Invoice', 'value' => $invoiceNo, 'highlight' => true],
                ['label' => 'Pemenang / NIP', 'value' => "{$payerName} ({$payerNip})"],
                ['label' => 'Product Lelang', 'value' => $asset['title'] . ' (' . $asset['asset_code'] . ')'],
                ['label' => 'Nominal Lunas', 'value' => $amountFmt, 'boldLarge' => true],
                ['label' => 'Diverifikasi Oleh', 'value' => $verifierName],
            ],
            'ctaPrompt' => 'Silakan lanjutkan proses serah terima unit kepada pemenang melalui panel admin:',
            'ctaLabel' => 'Buka Panel Admin',
            'ctaUrl' => $adminUrl,
        ]);
        self::sendToRecipients($gaRecipients, $gaSubject, $gaHtml, 'ga_payment_verified', $assetId);
    }

    /**
     * Resolve email recipients dynamically from Database Karyawan (`users`) by role,
     * plus an optional extra/group address from .env (deduplicated).
     *
     * @return array<int, array{user_id: ?int, name: string, email: string}>
     */
    private static function resolveRoleRecipients(array $roles, string $optionalExtraEmail = '', string $extraName = 'Tim MAKA'): array
    {
        $recipients = [];
        $seen = [];

        $addRecipient = static function (?int $userId, string $name, string $email) use (&$recipients, &$seen): void {
            $cleanEmail = trim($email);
            if ($cleanEmail === '' || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $key = strtolower($cleanEmail);
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $recipients[] = [
                'user_id' => $userId,
                'name' => trim($name) !== '' ? trim($name) : $cleanEmail,
                'email' => $cleanEmail,
            ];
        };

        try {
            if (!empty($roles)) {
                $pdo = Database::getConnection();
                $placeholders = implode(', ', array_fill(0, count($roles), '?'));
                $stmt = $pdo->prepare(
                    "SELECT id, full_name, email FROM users WHERE role IN ({$placeholders}) AND email IS NOT NULL AND email <> ''"
                );
                $stmt->execute(array_values($roles));
                foreach ($stmt->fetchAll() as $row) {
                    $addRecipient((int) $row['id'], (string) ($row['full_name'] ?? ''), (string) ($row['email'] ?? ''));
                }

                // Fallback to super_admin only if no admin_aset users exist with an email
                if (empty($recipients) && in_array('admin_aset', $roles, true)) {
                    $fallback = $pdo->query(
                        "SELECT id, full_name, email FROM users WHERE role = 'super_admin' AND email IS NOT NULL AND email <> ''"
                    );
                    foreach ($fallback->fetchAll() as $row) {
                        $addRecipient((int) $row['id'], (string) ($row['full_name'] ?? ''), (string) ($row['email'] ?? ''));
                    }
                }
            }
        } catch (Throwable) {
            // Fall back cleanly to optional configured email below
        }

        if ($optionalExtraEmail !== '') {
            $addRecipient(null, $extraName, $optionalExtraEmail);
        }

        return $recipients;
    }

    /**
     * @param array<int, array{user_id: ?int, name: string, email: string}> $recipients
     */
    private static function sendToRecipients(
        array $recipients,
        string $subject,
        string $htmlBody,
        string $emailType,
        ?int $assetId = null
    ): void {
        foreach ($recipients as $r) {
            self::send(
                $r['email'],
                $r['name'],
                $subject,
                $htmlBody,
                $emailType,
                $assetId,
                $r['user_id']
            );
        }
    }

    /**
     * Shared LELANG MAKA email layout (clean white card + rounded Detail Transaksi box + CTA button).
     */
    private static function renderMakaEmail(array $opts): string
    {
        $greeting = Helpers::e((string) ($opts['greeting'] ?? 'Hai,'));
        $headline = Helpers::e((string) ($opts['headline'] ?? ''));
        $intro = (string) ($opts['intro'] ?? '');
        $boxTitle = Helpers::e((string) ($opts['boxTitle'] ?? 'Detail Transaksi'));
        $ctaPrompt = Helpers::e((string) ($opts['ctaPrompt'] ?? ''));
        $ctaLabel = Helpers::e((string) ($opts['ctaLabel'] ?? 'Buka Portal Lelang'));
        $ctaUrl = (string) ($opts['ctaUrl'] ?? Helpers::absoluteUrl('/'));
        $ctaBg = (string) ($opts['ctaBg'] ?? '#03AC0E');
        $rows = $opts['rows'] ?? [];

        $rowsHtml = '';
        foreach ($rows as $row) {
            $label = Helpers::e((string) ($row['label'] ?? ''));
            $valHtml = !empty($row['rawHtml']) ? (string) $row['value'] : Helpers::e((string) ($row['value'] ?? ''));
            $isHighlight = !empty($row['highlight']);
            $isBoldLarge = !empty($row['boldLarge']);

            $tdBorder = $isBoldLarge ? 'border-top: 1px solid #E5E7EB; padding-top: 10px;' : '';
            $valColor = $isHighlight ? '#03AC0E' : '#111827';
            $valSize = $isBoldLarge ? 'font-size: 16px;' : '';

            $rowsHtml .= '
                <tr>
                  <td style="padding: 6px 8px 6px 0; color: #6B7280; width: 42%; vertical-align: top; ' . $tdBorder . '">' . $label . '</td>
                  <td style="padding: 6px 0; font-weight: 700; color: ' . $valColor . '; vertical-align: top; ' . $valSize . $tdBorder . '">' . $valHtml . '</td>
                </tr>';
        }

        $headerImgUrl = Helpers::absoluteUrl('/uploads/assets/header-email.png');

        return '
        <div style="background: #F9FAFB; padding: 24px 12px; font-family: Lato, Arial, sans-serif; color: #111827;">
          <div style="max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #E5E7EB; border-radius: 12px; padding: 32px 28px;">
            <div style="margin-bottom: 24px;">
              <img src="' . Helpers::e($headerImgUrl) . '" alt="LELANG MAKA" style="height: 40px; width: auto; max-width: 240px; display: block; border: 0;">
            </div>

            <p style="margin: 0 0 14px; font-size: 14px; color: #374151;">' . $greeting . '</p>

            <h1 style="margin: 0 0 8px; font-size: 19px; font-weight: 700; line-height: 1.35; color: #111827;">
              ' . $headline . '
            </h1>
            <p style="margin: 0 0 22px; font-size: 14px; line-height: 1.55; color: #4B5563;">
              ' . $intro . '
            </p>

            <div style="background: #F4F5F7; border-radius: 10px; padding: 20px; margin: 0 0 22px;">
              <div style="font-size: 14px; font-weight: 700; color: #111827; margin-bottom: 14px;">' . $boxTitle . '</div>
              <table role="presentation" style="width: 100%; border-collapse: collapse; font-size: 13px; line-height: 1.5;">
                ' . $rowsHtml . '
              </table>
            </div>

            <p style="margin: 0 0 14px; font-size: 14px; font-weight: 700; color: #111827;">
              ' . $ctaPrompt . '
            </p>

            <a href="' . Helpers::e($ctaUrl) . '" style="display: block; width: 100%; box-sizing: border-box; text-align: center; padding: 14px 20px; background: ' . $ctaBg . '; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 15px;">
              ' . $ctaLabel . '
            </a>

            <p style="margin: 22px 0 0; font-size: 12px; line-height: 1.55; color: #6B7280;">
              E-mail ini dibuat otomatis, mohon tidak membalas. Jika butuh bantuan, silakan hubungi <a href="mailto:support@maka.id" style="color: #03AC0E; font-weight: 700; text-decoration: none;">Tim GA MAKA (support@maka.id)</a>.
            </p>
            <p style="margin: 6px 0 0; font-size: 11px; color: #9CA3AF; word-break: break-all;">
              Tautan langsung: <a href="' . Helpers::e($ctaUrl) . '" style="color: #6B7280;">' . Helpers::e($ctaUrl) . '</a>
            </p>
          </div>
        </div>';
    }

    private static function buildWinnerInvoiceEmail(
        array $winner,
        array $asset,
        string $companyName,
        string $bankName,
        string $accountNumber,
        string $accountHolder,
        string $finalPriceFmt,
        string $uploadUrl,
        ?string $paymentDeadline = null
    ): string {
        $invoiceNo = 'INV-' . date('Ymd') . '-' . str_pad((string) $asset['id'], 3, '0', STR_PAD_LEFT);
        $closedRef = !empty($asset['closed_notified_at']) ? (string) $asset['closed_notified_at'] : date('Y-m-d H:i:s');
        $deadlineStr = $paymentDeadline ?: (!empty($asset['payment_deadline_at']) ? (string) $asset['payment_deadline_at'] : Helpers::addWorkingDays($closedRef, 3));
        $deadlineHtml = Helpers::e(Helpers::formatDateWib($deadlineStr))
            . '<br><span style="font-weight: 400; font-size: 11px; color: #DC2626;">Maks. 3 hari kerja (Sabtu, Minggu &amp; tanggal merah tidak dihitung)</span>';
        $recipientFirstName = trim((string) ($winner['full_name'] ?? 'Karyawan MAKA'));
        $rekeningHtml = 'Bank ' . Helpers::e($bankName) . ' • ' . Helpers::e($accountNumber)
            . '<br><span style="font-weight: 400; font-size: 12px; color: #4B5563;">a.n. ' . Helpers::e($accountHolder) . '</span>';

        return self::renderMakaEmail([
            'greeting' => "Hai {$recipientFirstName},",
            'headline' => "Selamat Anda Memenangkan Lelang {$asset['title']}!",
            'intro' => 'Terima kasih sudah berpartisipasi di LELANG MAKA. Berikut detail transaksi dan invoice pemenangmu:',
            'rows' => [
                ['label' => 'No. Invoice', 'value' => $invoiceNo, 'highlight' => true],
                ['label' => 'Pemenang / NIP', 'value' => $winner['full_name'] . ' (' . $winner['nip'] . ')'],
                ['label' => 'Kode Barang', 'value' => $asset['asset_code']],
                ['label' => 'Nama Barang', 'value' => $asset['title']],
                ['label' => 'Company', 'value' => $companyName],
                ['label' => 'Rekening Tujuan', 'value' => $rekeningHtml, 'rawHtml' => true],
                ['label' => 'Tenggat Bayar', 'value' => $deadlineHtml, 'rawHtml' => true],
                ['label' => 'Total Harga', 'value' => $finalPriceFmt, 'boldLarge' => true],
            ],
            'ctaPrompt' => 'Segera lakukan transfer sesuai total harga di atas lalu unggah bukti pembayaranmu!',
            'ctaLabel' => 'Upload Bukti Pembayaran',
            'ctaUrl' => $uploadUrl,
        ]);
    }

    private static function buildGaWinnerAlertEmail(
        array $winner,
        array $asset,
        string $companyName,
        string $bankName,
        string $accountNumber,
        string $finalPriceFmt,
        string $adminUrl,
        ?string $paymentDeadline = null
    ): string {
        $invoiceNo = 'INV-' . date('Ymd') . '-' . str_pad((string) $asset['id'], 3, '0', STR_PAD_LEFT);
        $closedRef = !empty($asset['closed_notified_at']) ? (string) $asset['closed_notified_at'] : date('Y-m-d H:i:s');
        $deadlineStr = $paymentDeadline ?: (!empty($asset['payment_deadline_at']) ? (string) $asset['payment_deadline_at'] : Helpers::addWorkingDays($closedRef, 3));
        $deadlineFmt = Helpers::formatDateWib($deadlineStr);

        return self::renderMakaEmail([
            'greeting' => 'Halo Tim GA MAKA,',
            'headline' => "Lelang Ditutup: {$winner['full_name']} Memenangkan {$asset['title']}",
            'intro' => "User <strong>" . Helpers::e($winner['full_name']) . " (NIP " . Helpers::e($winner['nip']) . ")</strong> memenangkan product <strong>" . Helpers::e($asset['title']) . " (" . Helpers::e($asset['asset_code']) . ")</strong> dan harus membayar seharga <strong>" . Helpers::e($finalPriceFmt) . "</strong>.",
            'rows' => [
                ['label' => 'No. Invoice', 'value' => $invoiceNo, 'highlight' => true],
                ['label' => 'Pemenang / NIP', 'value' => $winner['full_name'] . ' (' . $winner['nip'] . ' • ' . ($winner['department'] ?? '-') . ')'],
                ['label' => 'Product Lelang', 'value' => $asset['title'] . ' (' . $asset['asset_code'] . ')'],
                ['label' => 'Company Pemilik', 'value' => $companyName],
                ['label' => 'Rekening Tujuan', 'value' => "Bank {$bankName} • {$accountNumber}"],
                ['label' => 'Tenggat Bayar', 'value' => $deadlineFmt],
                ['label' => 'Total Tagihan', 'value' => $finalPriceFmt, 'boldLarge' => true],
            ],
            'ctaPrompt' => 'Pantau status pembayaran pemenang melalui Panel Admin:',
            'ctaLabel' => 'Pantau di Panel Admin',
            'ctaUrl' => $adminUrl,
            'ctaBg' => '#3B2314',
        ]);
    }

    private static function buildLoserNoticeEmail(array $loser, array $asset, string $finalWinningAmount, string $katalogUrl): string
    {
        $closedAtFmt = Helpers::formatDateWib(!empty($asset['closed_notified_at']) ? (string) $asset['closed_notified_at'] : date('Y-m-d H:i:s'));
        return self::renderMakaEmail([
            'greeting' => 'Hai ' . ($loser['full_name'] ?? 'Karyawan MAKA') . ',',
            'headline' => "Maaf Anda Tidak Memenangkan Lelang Product {$asset['title']}",
            'intro' => "Terima kasih telah berpartisipasi pada lelang internal MAKA. Saat ini Anda belum beruntung memenangkan lelang product <strong>" . Helpers::e($asset['title']) . " (" . Helpers::e($asset['asset_code']) . ")</strong>.",
            'boxTitle' => 'Detail Penutupan Lelang',
            'rows' => [
                ['label' => 'Kode Barang', 'value' => $asset['asset_code']],
                ['label' => 'Nama Barang', 'value' => $asset['title']],
                ['label' => 'Waktu Ditutup', 'value' => $closedAtFmt],
                ['label' => 'Harga Penutupan', 'value' => $finalWinningAmount, 'boldLarge' => true],
            ],
            'ctaPrompt' => 'Masih banyak aset berkualitas lainnya yang siap Anda tawar di katalog:',
            'ctaLabel' => 'Lihat Katalog Lelang Lainnya',
            'ctaUrl' => $katalogUrl,
            'ctaBg' => '#3B2314',
        ]);
    }

    private static function sendViaSmtp(
        array $mail,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody
    ): void {
        $host = (string) $mail['host'];
        $port = (int) ($mail['port'] ?? 587);
        $enc = (string) ($mail['encryption'] ?? 'tls');
        $target = ($enc === 'ssl' ? 'ssl://' : '') . $host;

        $fp = @fsockopen($target, $port, $errno, $errstr, 10);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: {$errstr} ({$errno})");
        }

        $read = static function () use ($fp): string {
            $resp = '';
            while (($line = fgets($fp, 515)) !== false) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $resp;
        };
        $cmd = static function (string $command, int $expectedCode) use ($fp, $read): string {
            fwrite($fp, $command . "\r\n");
            $resp = $read();
            $code = (int) substr($resp, 0, 3);
            if ($code !== $expectedCode) {
                throw new \RuntimeException("SMTP error after '{$command}': {$resp}");
            }
            return $resp;
        };

        $read(); // 220 banner
        $senderDomain = 'lelang.maka.id';
        if (str_contains($fromEmail, '@')) {
            $parts = explode('@', $fromEmail, 2);
            if (!empty($parts[1])) {
                $senderDomain = preg_replace('/[^a-zA-Z0-9.-]/', '', $parts[1]) ?: 'lelang.maka.id';
            }
        }
        $rawHost = $_SERVER['HTTP_HOST'] ?? '';
        $cleanHost = preg_replace('/:\d+$/', '', (string) $rawHost);
        $cleanHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) $cleanHost);
        $ehloHost = ($cleanHost !== '' && $cleanHost !== 'localhost' && !filter_var($cleanHost, FILTER_VALIDATE_IP))
            ? $cleanHost
            : $senderDomain;
        $cmd('EHLO ' . $ehloHost, 250);

        if ($enc === 'tls') {
            $cmd('STARTTLS', 220);
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('Failed to enable STARTTLS crypto');
            }
            $cmd('EHLO ' . $ehloHost, 250);
        }

        if (!empty($mail['username'])) {
            $cmd('AUTH LOGIN', 334);
            $cmd(base64_encode((string) $mail['username']), 334);
            $cmd(base64_encode((string) ($mail['password'] ?? '')), 235);
        }

        $cmd("MAIL FROM:<{$fromEmail}>", 250);
        $cmd("RCPT TO:<{$toEmail}>", 250);
        $cmd('DATA', 354);

        $msgId = '<' . bin2hex(random_bytes(12)) . '@' . $senderDomain . '>';
        $headerImgPath = dirname(__DIR__, 2) . '/uploads/assets/header-email.png';
        $hasInlineHeader = str_contains($htmlBody, '/uploads/assets/header-email.png') && is_file($headerImgPath);

        $headers = [
            'Date: ' . date('r'),
            'Message-ID: ' . $msgId,
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>',
            'Reply-To: ' . $fromEmail,
            'To: =?UTF-8?B?' . base64_encode($toName ?: $toEmail) . '?= <' . $toEmail . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
        ];

        if ($hasInlineHeader) {
            $boundary = '=_MakaRel_' . bin2hex(random_bytes(8));
            $cid = 'header-email@' . $senderDomain;
            $smtpHtml = preg_replace('#(?:https?://[^"\'\s]+)?/uploads/assets/header-email\.png#', 'cid:' . $cid, $htmlBody) ?? $htmlBody;
            $imgBytes = @file_get_contents($headerImgPath);

            if ($imgBytes !== false) {
                $headers[] = 'Content-Type: multipart/related; boundary="' . $boundary . '"';
                $parts = [
                    '--' . $boundary,
                    'Content-Type: text/html; charset=UTF-8',
                    'Content-Transfer-Encoding: base64',
                    '',
                    rtrim(chunk_split(base64_encode($smtpHtml), 76, "\r\n")),
                    '--' . $boundary,
                    'Content-Type: image/png; name="header-email.png"',
                    'Content-Transfer-Encoding: base64',
                    'Content-ID: <' . $cid . '>',
                    'Content-Disposition: inline; filename="header-email.png"',
                    '',
                    rtrim(chunk_split(base64_encode($imgBytes), 76, "\r\n")),
                    '--' . $boundary . '--',
                ];
                $body = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $parts) . "\r\n";
            } else {
                $headers[] = 'Content-Type: text/html; charset=UTF-8';
                $headers[] = 'Content-Transfer-Encoding: base64';
                $body = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody), 76, "\r\n");
            }
        } else {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody), 76, "\r\n");
        }

        fwrite($fp, $body . ".\r\n");
        $dataResp = $read();
        if ((int) substr($dataResp, 0, 3) !== 250) {
            throw new \RuntimeException("SMTP DATA rejected: {$dataResp}");
        }
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
    }
}
