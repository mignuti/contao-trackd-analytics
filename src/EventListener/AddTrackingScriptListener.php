<?php

declare(strict_types=1);

namespace Mignuti\ContaoTrackd\EventListener;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\PageModel;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Adds <script defer src="https://trackd.one/t.js" data-website="…"> to the <head> of every front end page whose
 * website root has a valid Website ID (fallback: before </body>). Works with any theme and layout, no template
 * changes. Skips redirects (they carry a small HTML body too), non-HTML responses, logged-in back end users
 * (front end preview — on by default) and optionally logged-in members.
 */
#[AsEventListener(priority: -128)] // after Contao's own response listeners (CSP header, …)
final class AddTrackingScriptListener
{
    public const ORIGIN = 'https://trackd.one';
    public const SCRIPT_SRC = self::ORIGIN.'/t.js';
    public const WEBSITE_ID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    public function __construct(
        private readonly ScopeMatcher $scopeMatcher,
        private readonly ContaoFramework $framework,
        private readonly Security $security,
        private readonly TokenChecker $tokenChecker,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if (!$this->scopeMatcher->isFrontendMainRequest($event)) {
            return;
        }
        $response = $event->getResponse();
        if ($response->isRedirection()) {
            return;
        }
        $type = (string) $response->headers->get('Content-Type', '');
        if ('' !== $type && !str_contains($type, 'text/html')) {
            return;
        }
        $page = $event->getRequest()->attributes->get('pageModel');
        if (!$page instanceof PageModel) {
            return;
        }

        $this->framework->initialize();
        $root = $this->framework->getAdapter(PageModel::class)->findById((int) $page->rootId);
        if (!$root instanceof PageModel) {
            return;
        }
        $websiteId = strtolower(trim((string) $root->trackdWebsiteId));
        if (1 !== preg_match(self::WEBSITE_ID, $websiteId)) {
            return;
        }
        if ($root->trackdExcludeBackendUsers && $this->tokenChecker->hasBackendUser()) {
            return;
        }
        if ($root->trackdExcludeMembers && $this->security->isGranted('ROLE_MEMBER')) {
            return;
        }

        $content = $response->getContent();
        // already added by hand (e.g. in the layout's custom head tags)? Only a real <script src> counts — a page that
        // merely mentions the URL as text (e.g. a privacy policy or a how-to) must still be tracked.
        if (!\is_string($content) || 1 === preg_match('#<script\b[^>]*\bsrc=["\']'.preg_quote(self::SCRIPT_SRC, '#').'#i', $content)) {
            return;
        }
        $tag = $this->tag($websiteId, (bool) $root->trackdVitals, (bool) $root->trackdHeatmap);
        $pos = stripos($content, '</head>');
        if (false === $pos) {
            $pos = strripos($content, '</body>');
        }
        if (false === $pos) {
            return;
        }
        $response->setContent(substr($content, 0, $pos).$tag."\n".substr($content, $pos));

        // Content Security Policy of the website root (Contao 5.3+, "enableCsp"): allow the script and its requests
        foreach (['Content-Security-Policy', 'Content-Security-Policy-Report-Only'] as $header) {
            $policy = $response->headers->get($header);
            if (\is_string($policy) && '' !== trim($policy)) {
                $response->headers->set($header, self::allowInCsp($policy, self::ORIGIN));
            }
        }
    }

    /**
     * Adds $origin to script-src and connect-src. A missing directive starts from default-src (that is what the
     * browser would fall back to); without default-src the directive is not restricted and stays as it is.
     */
    public static function allowInCsp(string $policy, string $origin): string
    {
        $directives = [];
        foreach (explode(';', $policy) as $part) {
            $part = trim($part);
            if ('' === $part) {
                continue;
            }
            $tokens = preg_split('/\s+/', $part) ?: [];
            $directives[strtolower((string) array_shift($tokens))] = $tokens;
        }
        foreach (['script-src', 'connect-src'] as $name) {
            if (!isset($directives[$name])) {
                if (!isset($directives['default-src'])) {
                    continue;
                }
                $directives[$name] = $directives['default-src'];
            }
            $sources = $directives[$name];
            if (\in_array("'none'", $sources, true)) {
                $sources = array_values(array_diff($sources, ["'none'"]));
            }
            if (!\in_array($origin, $sources, true) && !\in_array('*', $sources, true) && !\in_array('https:', $sources, true)) {
                $sources[] = $origin;
            }
            $directives[$name] = $sources;
        }
        $out = [];
        foreach ($directives as $name => $sources) {
            $out[] = trim($name.' '.implode(' ', $sources));
        }

        return implode('; ', $out);
    }

    public function tag(string $websiteId, bool $vitals, bool $heatmap): string
    {
        $attributes = 'defer src="'.self::SCRIPT_SRC.'" data-website="'.htmlspecialchars($websiteId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
        if ($vitals) {
            $attributes .= ' data-vitals="true"';
        }
        if ($heatmap) {
            $attributes .= ' data-heatmap="true"';
        }

        return '<script '.$attributes.'></script>';
    }
}
