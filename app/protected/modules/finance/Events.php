<?php

namespace humhub\modules\finance;

use humhub\modules\finance\components\TutuApiClient;
use Yii;

class Events
{
    /**
     * Automatic hourly synchronization with Tutu 2.0 API via HumHub's standard cron (`yii cron/run`).
     */
    public static function onHourlyCron($event): void
    {
        try {
            $cfg = TutuApiClient::loadConfig();
            if (empty($cfg['api_url']) || empty($cfg['token'])) {
                return;
            }
            TutuApiClient::syncAdminMetrics();
            TutuApiClient::syncUsersToCrm(1);
            if (($cfg['endpoint'] ?? '') !== '/finance') {
                TutuApiClient::syncNow(1);
            }
        } catch (\Throwable $e) {
            Yii::warning('Finance/Tutu hourly cron sync skipped: ' . $e->getMessage(), 'finance');
        }
    }
}
