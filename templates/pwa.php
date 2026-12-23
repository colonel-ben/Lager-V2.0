<?php

declare(strict_types=1);

use OCP\Util;

/** @var \OCP\IL10N\IL10N $l */
$l = Util::getL10N('lager');

Util::addScript('lager', 'qrcode-generator.min');
Util::addScript('lager', 'zxing');
Util::addScript('lager', 'jsqr');
Util::addScript('lager', 'html5qrcode.min');
Util::addScript('lager', 'lager');
Util::addStyle('lager', 'lager');
?>
<div id="app-content" class="app-lager app-lager-pwa" data-is-admin="<?php p($_['isAdmin'] ? '1' : '0'); ?>">
	<header class="lager-header">
		<h1>
			<img class="app-icon" src="<?php p(image_path('lager', 'pwa-192.png')); ?>" alt=""/>
			<?php p($l->t('Warehouse')); ?>
		</h1>
		<div class="search-box">
			<button id="lager-scan-btn" class="btn" type="button" title="<?php p($l->t('Scan barcode/QR')); ?>">&#128247; <?php p($l->t('Scan')); ?></button>
			<input type="search" id="lager-search" placeholder="<?php p($l->t('Search article or EAN …')); ?>" autocomplete="off"/>
			<div id="lager-search-results" class="search-results hidden"></div>
			<button id="lager-history-btn" class="btn primary" type="button"><?php p($l->t('History')); ?></button>
			<a href="<?php p((str_contains($_SERVER['REQUEST_URI'] ?? '', '/index.php/') ? '/index.php' : '') . '/apps/lager/page/main'); ?>" class="btn" title="Zurück zur Nextcloud-Ansicht">🌐 Nextcloud</a>
		</div>
	</header>

	<div class="lager-layout">
		<section class="tree-pane">
			<div class="pane-toolbar">
				<button id="lager-add-location-btn" class="btn primary" type="button"><?php p($l->t('+ Location')); ?></button>
			</div>
			<ul id="lager-tree" class="tree"></ul>
			<div id="lager-tree-empty" class="pane-empty hidden">
				<?php p($l->t('No locations created yet.')); ?>
			</div>
		</section>

		<section class="detail-pane">
			<div id="lager-detail" class="detail-empty">
				<?php p($l->t('No slot selected.')); ?>
			</div>
		</section>
	</div>

	<div id="lager-scan-modal" class="modal-overlay hidden">
		<div class="modal">
			<h2><?php p($l->t('Scan barcode / QR')); ?></h2>
			<div id="lager-scan-status" class="scan-status"><?php p($l->t('Starting camera …')); ?></div>
			<div id="html5-qrcode-region"></div>
			<div id="html5-file-decode" style="display:none;"></div>
			<div class="scan-row">
				<span class="scan-file-label"><?php p($l->t('Or load a photo:')); ?>
					<button id="lager-scan-file-btn" class="btn" type="button"><?php p($l->t('Choose file …')); ?></button>
				</span>
				<input type="file" id="lager-scan-file" accept="image/*" class="scan-file-input"/>
			</div>
			<div class="scan-manual">
				<label><?php p($l->t('Manual:')); ?></label>
				<input type="text" id="lager-scan-manual" placeholder="<?php p($l->t('EAN / code …')); ?>"/>
				<button id="lager-scan-manual-btn" class="btn primary" type="button"><?php p($l->t('Search')); ?></button>
			</div>
			<div class="scan-tip"><?php p($l->t('Tip: hold the code about 20–40 cm in front of the camera.')); ?></div>
			<div id="lager-scan-result" class="scan-result hidden"></div>
			<div class="modal-buttons">
				<button id="lager-scan-close" class="btn" type="button"><?php p($l->t('Close')); ?></button>
			</div>
		</div>
	</div>

	<div id="lager-qr-modal" class="modal-overlay hidden">
		<div class="modal">
			<h2><?php p($l->t('Show code')); ?></h2>
			<div id="lager-qr-content" class="qr-display"></div>
			<div class="modal-buttons">
				<button id="lager-qr-close" class="btn" type="button"><?php p($l->t('Close')); ?></button>
			</div>
		</div>
	</div>

	<a id="lager-donate-btn" class="lager-donate" href="https://paypal.me/ToniWenig" target="_blank" rel="noopener noreferrer" title="<?php p($l->t('Support the app with a donation')); ?>">&#128179; <?php p($l->t('Donate')); ?></a>
</div>

<style>
html, body, .wrapper, .v-center, #app-content.app-lager-pwa {
        background: #181818 !important;
        background-color: #181818 !important;
        background-image: none !important;
        color: #ebebeb !important;
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        min-height: 100vh !important;
        border-radius: 0 !important;
        box-shadow: none !important;
}
footer { display: none !important; }
#app-content.app-lager-pwa {
        --color-main-background: #181818;
        --color-background-hover: #242424;
        --color-background-dark: #2c2c2c;
        --color-main-text: #ebebeb;
        --color-text-maxcontrast: #a0a0a0;
        --color-border: #333333;
        --color-primary: #0082c9;
        --color-primary-element: #0082c9;
        --color-primary-text: #ffffff;
}
#app-content.app-lager-pwa input,
#app-content.app-lager-pwa select,
#app-content.app-lager-pwa textarea {
        background-color: #242424 !important;
        color: #ebebeb !important;
        border-color: #444444 !important;
}
</style>

<style>
@media screen and (max-width: 768px) {
        html, body, #app-content.app-lager-pwa {
                overflow-x: hidden !important;
                max-width: 100vw !important;
                height: auto !important;
        }
        #app-content.app-lager-pwa .lager-header {
                flex-direction: column !important;
                align-items: stretch !important;
                padding: 10px !important;
                gap: 8px !important;
        }
        #app-content.app-lager-pwa .search-box {
                display: flex !important;
                flex-wrap: wrap !important;
                width: 100% !important;
                gap: 6px !important;
        }
        #app-content.app-lager-pwa .search-box input[type="search"] {
                flex: 1 1 120px !important;
                min-width: 0 !important;
                width: auto !important;
        }
        #app-content.app-lager-pwa .lager-layout {
                display: flex !important;
                flex-direction: column !important;
                height: auto !important;
                width: 100% !important;
        }
        #app-content.app-lager-pwa .tree-pane,
        #app-content.app-lager-pwa .detail-pane {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                flex: none !important;
                border-right: none !important;
                border-bottom: 1px solid #333333 !important;
                padding: 10px !important;
        }
}
</style>
