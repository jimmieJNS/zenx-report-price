<?php
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/**
 * zenX Beat-a-Price / Report a Price — shared manager (catalog + admin + installer).
 *
 * Submissions are always stored in zenx_report_price_submissions. Email is a
 * notification only and is gated twice: ZENX_REPORT_PRICE_EMAIL_ENABLED must
 * be '1' AND Zen Cart SEND_EMAILS must be 'true' before zen_mail() is called.
 * With either off (staging default), sendNotification() is a no-op that
 * reports 'disabled' — that is the test flag; no mail is attempted.
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }

class ZenxReportPriceManager
{
    public static function table(): string
    {
        return (defined('DB_PREFIX') ? (string)DB_PREFIX : '') . 'zenx_report_price_submissions';
    }
    public const GUARANTEE_DEFAULT = "Beat-a-Price Guarantee: We'll beat any competitor's out-the-door price on identical products. (Proof of advertised price required.)";
    public const STATUSES = ['new', 'reviewed', 'contacted', 'closed', 'spam'];

    public static function setting(string $key, string $default = ''): string
    {
        if (defined($key)) return (string)constant($key);
        // Dual-read: pre-rename stores keep the legacy JNS_ configuration
        // key (settings/data preserved); fresh installs use ZENX_.
        if (strpos($key, 'ZENX_') === 0) {
            $legacy = 'JNS_' . substr($key, 5);
            if (defined($legacy)) return (string)constant($legacy);
        }
        return $default;
    }

    public static function enabled(): bool
    {
        return self::setting('ZENX_REPORT_PRICE_ENABLED', '1') === '1';
    }

    public static function guaranteeText(): string
    {
        $text = trim(self::setting('ZENX_REPORT_PRICE_GUARANTEE_TEXT'));
        return $text !== '' ? $text : self::GUARANTEE_DEFAULT;
    }

    public static function rateLimit(): int
    {
        $n = (int)self::setting('ZENX_REPORT_PRICE_RATE_LIMIT', '5');
        return max(1, min(50, $n > 0 ? $n : 5));
    }

    public static function ensureSchema(): void
    {
        global $db;
        $db->Execute("CREATE TABLE IF NOT EXISTS " . self::table() . " (
            id INT NOT NULL AUTO_INCREMENT,
            products_id INT NOT NULL DEFAULT 0,
            products_name VARCHAR(255) NOT NULL DEFAULT '',
            products_model VARCHAR(64) NOT NULL DEFAULT '',
            customers_id INT NULL,
            customer_name VARCHAR(128) NOT NULL DEFAULT '',
            customer_email VARCHAR(192) NOT NULL DEFAULT '',
            customer_phone VARCHAR(64) NOT NULL DEFAULT '',
            competitor_name VARCHAR(192) NOT NULL DEFAULT '',
            competitor_location VARCHAR(255) NOT NULL DEFAULT '',
            competitor_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            competitor_url VARCHAR(1024) NOT NULL DEFAULT '',
            proof_notes TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            admin_notes TEXT NULL,
            email_sent TINYINT(1) NOT NULL DEFAULT 0,
            ip_address VARCHAR(45) NOT NULL DEFAULT '',
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            date_added DATETIME NULL,
            last_modified DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_zenx_rp_status_date (status, date_added),
            KEY idx_zenx_rp_product (products_id),
            KEY idx_zenx_rp_ip_date (ip_address, date_added),
            KEY idx_zenx_rp_email_date (customer_email, date_added)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /** True when this IP or email already hit the hourly limit. */
    public static function rateLimitExceeded(string $ip, string $email): bool
    {
        global $db;
        self::ensureSchema();
        $limit = self::rateLimit();
        $ip = zen_db_input($ip);
        $email = zen_db_input($email);
        $r = $db->Execute("SELECT COUNT(*) AS c FROM " . self::table() . "
            WHERE date_added >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
              AND ((ip_address = '" . $ip . "' AND ip_address <> '')
                   OR (customer_email = '" . $email . "' AND customer_email <> ''))");
        return !$r->EOF && (int)$r->fields['c'] >= $limit;
    }

    /** Insert a validated submission; returns new id (0 on failure). */
    public static function insert(array $d): int
    {
        global $db;
        self::ensureSchema();
        $q = static fn($v) => "'" . zen_db_input((string)$v) . "'";
        $customerId = !empty($d['customers_id']) ? (int)$d['customers_id'] : 'NULL';
        $db->Execute("INSERT INTO " . self::table() . "
            (products_id, products_name, products_model, customers_id,
             customer_name, customer_email, customer_phone,
             competitor_name, competitor_location, competitor_price,
             competitor_url, proof_notes, status, email_sent,
             ip_address, user_agent, date_added, last_modified)
            VALUES (" . (int)$d['products_id'] . ", " . $q($d['products_name'] ?? '') . ", "
            . $q($d['products_model'] ?? '') . ", " . $customerId . ", "
            . $q($d['customer_name']) . ", " . $q($d['customer_email']) . ", "
            . $q($d['customer_phone'] ?? '') . ", "
            . $q($d['competitor_name']) . ", " . $q($d['competitor_location'] ?? '') . ", "
            . number_format((float)$d['competitor_price'], 2, '.', '') . ", "
            . $q($d['competitor_url'] ?? '') . ", " . $q($d['proof_notes'] ?? '') . ", "
            . "'new', 0, " . $q($d['ip_address'] ?? '') . ", "
            . $q(substr((string)($d['user_agent'] ?? ''), 0, 255)) . ", NOW(), NOW())");
        return (int)$db->Insert_ID();
    }

    public static function get(int $id): ?array
    {
        global $db;
        self::ensureSchema();
        $r = $db->Execute("SELECT * FROM " . self::table() . " WHERE id = " . $id . " LIMIT 1");
        return $r->EOF ? null : $r->fields;
    }

    /** @return array{rows:array,total:int} */
    public static function listing(string $status = '', int $page = 1, int $perPage = 50): array
    {
        global $db;
        self::ensureSchema();
        $where = '';
        if (in_array($status, self::STATUSES, true)) {
            $where = "WHERE status = '" . zen_db_input($status) . "'";
        }
        $count = $db->Execute("SELECT COUNT(*) AS c FROM " . self::table() . " $where");
        $total = $count->EOF ? 0 : (int)$count->fields['c'];
        $offset = max(0, ($page - 1) * $perPage);
        $rows = [];
        $r = $db->Execute("SELECT * FROM " . self::table() . " $where
            ORDER BY date_added DESC, id DESC LIMIT " . (int)$perPage . " OFFSET " . (int)$offset);
        while (!$r->EOF) {
            $rows[] = $r->fields;
            $r->MoveNext();
        }
        return ['rows' => $rows, 'total' => $total];
    }

    public static function countsByStatus(): array
    {
        global $db;
        self::ensureSchema();
        $out = array_fill_keys(self::STATUSES, 0);
        $r = $db->Execute("SELECT status, COUNT(*) AS c FROM " . self::table() . " GROUP BY status");
        while (!$r->EOF) {
            if (isset($out[$r->fields['status']])) {
                $out[$r->fields['status']] = (int)$r->fields['c'];
            }
            $r->MoveNext();
        }
        return $out;
    }

    public static function updateStatus(int $id, string $status, ?string $adminNotes = null): bool
    {
        global $db;
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        self::ensureSchema();
        $sql = "UPDATE " . self::table() . " SET status = '" . zen_db_input($status) . "', last_modified = NOW()";
        if ($adminNotes !== null) {
            $sql .= ", admin_notes = '" . zen_db_input($adminNotes) . "'";
        }
        $sql .= " WHERE id = " . $id;
        $db->Execute($sql);
        return true;
    }

    public static function delete(int $id): void
    {
        global $db;
        self::ensureSchema();
        $db->Execute("DELETE FROM " . self::table() . " WHERE id = " . $id);
    }

    /**
     * Notify the store. Returns 'sent', 'disabled', or 'failed'.
     * 'disabled' = email toggle off or SEND_EMAILS off: zen_mail() is NOT
     * called (staging / test path). The submission row is already stored.
     */
    public static function sendNotification(int $id, array $d): string
    {
        global $db;
        if (self::setting('ZENX_REPORT_PRICE_EMAIL_ENABLED', '0') !== '1'
            || !defined('SEND_EMAILS') || SEND_EMAILS !== 'true') {
            return 'disabled';
        }
        $to = trim(self::setting('ZENX_REPORT_PRICE_EMAIL_TO'));
        if ($to === '' && defined('EMAIL_FROM')) {
            $to = trim((string)EMAIL_FROM);
        }
        if ($to === '' || !zen_validate_email($to)) {
            return 'failed';
        }
        $storeName = defined('STORE_NAME') ? STORE_NAME : 'Your Store';
        $productUrl = '';
        if (!empty($d['products_id']) && function_exists('zen_href_link')) {
            $productUrl = zen_href_link(FILENAME_PRODUCT_INFO, 'products_id=' . (int)$d['products_id']);
        }
        $price = '$' . number_format((float)$d['competitor_price'], 2);
        $subject = 'Beat-a-Price / Report a Price #' . $id . ' — ' . ($d['products_name'] ?? '');
        $text = "A customer reported a competitor price.\n\n"
            . 'Product: ' . ($d['products_name'] ?? '') . ' (' . ($d['products_model'] ?? '') . ")\n"
            . ($productUrl !== '' ? $productUrl . "\n" : '')
            . 'Customer: ' . $d['customer_name'] . ' <' . $d['customer_email'] . ">\n"
            . 'Phone: ' . ($d['customer_phone'] ?? '') . "\n"
            . 'Competitor: ' . $d['competitor_name'] . "\n"
            . 'Competitor location: ' . ($d['competitor_location'] ?? '') . "\n"
            . 'Competitor price: ' . $price . "\n"
            . 'Competitor URL: ' . ($d['competitor_url'] ?? '') . "\n"
            . "Proof / notes:\n" . ($d['proof_notes'] ?? '') . "\n\n"
            . 'Review it in Admin > Tools > Report a Price (submission #' . $id . ").\n";
        $html = '<p>A customer reported a competitor price.</p>'
            . '<p><strong>Product:</strong> ' . htmlspecialchars((string)($d['products_name'] ?? ''), ENT_QUOTES, 'UTF-8')
            . ' (' . htmlspecialchars((string)($d['products_model'] ?? ''), ENT_QUOTES, 'UTF-8') . ')<br>'
            . '<strong>Customer:</strong> ' . htmlspecialchars((string)$d['customer_name'], ENT_QUOTES, 'UTF-8')
            . ' &lt;' . htmlspecialchars((string)$d['customer_email'], ENT_QUOTES, 'UTF-8') . '&gt;<br>'
            . '<strong>Phone:</strong> ' . htmlspecialchars((string)($d['customer_phone'] ?? ''), ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>Competitor:</strong> ' . htmlspecialchars((string)$d['competitor_name'], ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>Competitor price:</strong> ' . $price . '<br>'
            . '<strong>Competitor URL:</strong> ' . htmlspecialchars((string)($d['competitor_url'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><strong>Proof / notes:</strong><br>'
            . nl2br(htmlspecialchars((string)($d['proof_notes'] ?? ''), ENT_QUOTES, 'UTF-8')) . '</p>';
        $ok = zen_mail($storeName, $to, $subject, $text, $d['customer_name'], $d['customer_email'],
            ['EMAIL_MESSAGE_HTML' => $html], 'report_a_price');
        if ($ok) {
            self::ensureSchema();
            $db->Execute("UPDATE " . self::table() . " SET email_sent = 1, last_modified = NOW() WHERE id = " . $id);
            return 'sent';
        }
        return 'failed';
    }
}
