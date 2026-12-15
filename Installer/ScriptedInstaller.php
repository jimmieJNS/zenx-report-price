<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs()
    {
        // key => [title, default]
        return [
            'JNS_REPORT_PRICE_ENABLED' => ['Report a Price Enabled', '1'],
            // Off by default so staging never sends mail; turn on in
            // Tools > Report a Price (SEND_EMAILS must also be true).
            'JNS_REPORT_PRICE_EMAIL_ENABLED' => ['Report a Price Email Notification Enabled', '0'],
            'JNS_REPORT_PRICE_EMAIL_TO' => ['Report a Price Notification Email (blank = store email)', ''],
            'JNS_REPORT_PRICE_RATE_LIMIT' => ['Report a Price Max Submissions Per Hour (per IP/email)', '5'],
            'JNS_REPORT_PRICE_GUARANTEE_TEXT' => ['Beat-a-Price Guarantee Text',
                "Beat-a-Price Guarantee: We'll beat any competitor's out-the-door price on identical products. (Proof of advertised price required.)"],
        ];
    }

    protected function executeInstall()
    {
        global $db;
        if (!defined('IS_ADMIN_FLAG')) define('IS_ADMIN_FLAG', true);
        require_once dirname(__DIR__) . '/catalog/includes/classes/JnsReportPriceManager.php';
        JnsReportPriceManager::ensureSchema();

        // Resolve the configuration group by title so a preferred id already
        // used by another plugin on a vanilla store is never hijacked.
        $groupId = 0;
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Report a Price' LIMIT 1");
        if (!$check->EOF) {
            $groupId = (int)$check->fields['configuration_group_id'];
        } else {
            $idCheck = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
                . " WHERE configuration_group_id = 902 LIMIT 1");
            if ($idCheck->EOF) {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES (902, 'zenX Report a Price', 'Beat-a-Price / Report a Price settings (Tools > Report a Price)', 902, 0)");
                $groupId = 902;
            } else {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES ('zenX Report a Price', 'Beat-a-Price / Report a Price settings (Tools > Report a Price)', 902, 0)");
                $groupId = (int)$db->Insert_ID();
            }
        }
        $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET visible = 0 WHERE configuration_group_id = " . $groupId);
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed on Tools > Report a Price.',
                'configuration_group_id' => $groupId,
                'sort_order' => $sort++,
            ]);
        }
        zen_deregister_admin_pages(['toolsJnsReportPrice']);
        zen_register_admin_page('toolsJnsReportPrice', 'BOX_TOOLS_JNS_REPORT_PRICE',
            'FILENAME_JNS_REPORT_PRICE', '', 'tools', 'Y', 19);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key) VALUES (1, 'toolsJnsReportPrice')");
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT DISTINCT profile_id, 'toolsJnsReportPrice' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . "
            WHERE page_key IN ('toolsJnsTemplateSettings', 'toolsJnsChatra')");
        parent::executeInstall();
    }

    protected function executeUninstall()
    {
        // Keep jns_report_price_submissions data on uninstall.
        zen_deregister_admin_pages(['toolsJnsReportPrice']);
        $this->deleteConfigurationKeys(array_keys(self::settingDefs()));
        parent::executeUninstall();
    }
}
