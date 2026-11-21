<?php
/** @var \OCP\IL10N $l */
/** @var array $_ */
// NC34 removed the \OC::$server->get*() shortcuts — URLs now come from PageController.
\OCP\Util::addScript('ops_suite',  'ops_suite-sw');
\OCP\Util::addScript('ops_suite',  'ops_suite-main');
\OCP\Util::addStyle('ops_suite',   'ops_suite-style');
?>
<div id="ops-suite-wrapper" data-sw-url="<?php p($_['swUrl']); ?>" data-app-scope="<?php p($_['appScope']); ?>">
    <div id="ops-sidebar">
        <div class="ops-logo">
            <span class="ops-logo-mark">Ops Suite</span>
            <span class="ops-logo-sub">Configuration · PM · Deficiencies</span>
        </div>
        <div style="padding:8px 12px 4px 12px;">
            <span id="ops-role-badge" class="ops-badge badge-gray" style="font-size:11px;">Loading…</span>
        </div>
    </div>
    <div id="ops-main">
        <div id="ops-content"></div>
    </div>
</div>
<link rel="manifest" href="<?php p($_['manifestUrl']); ?>">
<div id="mos-offline-banner" style="display:none;position:fixed;top:0;left:0;right:0;z-index:99999;background:#f59e0b;color:#000;text-align:center;padding:7px 16px;font-size:12px;font-weight:600;letter-spacing:0.3px;">
    Offline &mdash; showing cached data &mdash; <span id="mos-offline-age"></span>
</div>
