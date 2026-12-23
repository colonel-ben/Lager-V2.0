<?php

declare(strict_types=1);

namespace OCA\Lager\Controller;

use OCA\Lager\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Util;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\IURLGenerator;

class PageController extends Controller {
	public function __construct(
		IRequest $request,
		private IURLGenerator $urlGenerator,
		private IUserSession $userSession,
		private IGroupManager $groupManager,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function main(): TemplateResponse {
		// App-l10n-Datei (l10n/{lang}.js) wird vom Core automatisch
		// vor das erste Util::addScript('lager', ...) im Template geladen.
		return new TemplateResponse(
			Application::APP_ID,
			'main',
			['isAdmin' => $this->isAdmin()],
			'user',
			200,
			['Feature-Policy' => "camera 'self';microphone 'self'"]
		);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function redirect(): RedirectResponse {
		return new RedirectResponse($this->urlGenerator->linkToRoute('lager.page.main'));
	}

	private function isAdmin(): bool {
		$user = $this->userSession->getUser();
		return $user !== null && $this->groupManager->isAdmin($user->getUID());
	}

        #[NoAdminRequired]
        #[NoCSRFRequired]
        public function pwa(): TemplateResponse {
                $prefix = str_contains($this->request->getRequestUri(), '/index.php/') ? '/index.php' : '';
                $manifestUrl = $prefix . '/apps/lager/pwa-manifest.json';
                $icon192 = $this->urlGenerator->imagePath(Application::APP_ID, 'pwa-192.png');
                \OCP\Util::addHeader('link', ['rel' => 'manifest', 'href' => $manifestUrl]);
                \OCP\Util::addHeader('link', ['rel' => 'apple-touch-icon', 'href' => $icon192]);
                \OCP\Util::addHeader('meta', ['name' => 'theme-color', 'content' => '#0082c9']);
                $response = new TemplateResponse(Application::APP_ID, 'pwa', ['isAdmin' => $this->isAdmin()], 'base', 200);
                $csp = new \OCP\AppFramework\Http\ContentSecurityPolicy();
                $csp->addAllowedWorkerSrcDomain("'self'");
                $response->setContentSecurityPolicy($csp);
                return $response;
        }

        #[\OCP\AppFramework\Http\Attribute\PublicPage]
        #[NoAdminRequired]
        #[NoCSRFRequired]
        public function pwaManifest(): \OCP\AppFramework\Http\JSONResponse {
                $prefix = str_contains($this->request->getRequestUri(), '/index.php/') ? '/index.php' : '';
                $appUrl = $prefix . '/apps/lager/app';
                $res = new \OCP\AppFramework\Http\JSONResponse([
                        'id' => $appUrl,
                        'name' => 'Nextcloud Lager',
                        'short_name' => 'Lager',
                        'start_url' => $appUrl,
                        'scope' => $prefix . '/apps/lager/',
                        'display' => 'standalone',
                        'background_color' => '#ffffff',
                        'theme_color' => '#0082c9',
                        'icons' => [
                                ['src' => $this->urlGenerator->imagePath(Application::APP_ID, 'pwa-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
                                ['src' => $this->urlGenerator->imagePath(Application::APP_ID, 'pwa-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
                        ],
                ]);
                $res->addHeader('Content-Type', 'application/manifest+json; charset=utf-8');
                return $res;
        }

        #[\OCP\AppFramework\Http\Attribute\PublicPage]
        #[NoAdminRequired]
        #[NoCSRFRequired]
        public function pwaSw(): \OCP\AppFramework\Http\DataDisplayResponse {
                $swPath = dirname(__DIR__, 2) . '/js/sw.js';
                $content = file_exists($swPath) ? (string)file_get_contents($swPath) : '';
                $prefix = str_contains($this->request->getRequestUri(), '/index.php/') ? '/index.php' : '';
                return new \OCP\AppFramework\Http\DataDisplayResponse($content, 200, [
                        'Content-Type' => 'application/javascript; charset=utf-8',
                        'Service-Worker-Allowed' => $prefix . '/apps/lager/',
                        'Cache-Control' => 'no-cache, no-store, must-revalidate',
                ]);
        }
}
