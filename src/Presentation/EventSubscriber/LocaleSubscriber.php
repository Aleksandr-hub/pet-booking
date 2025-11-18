<?php

declare(strict_types=1);

namespace App\Presentation\EventSubscriber;

use Locale;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class LocaleSubscriber implements EventSubscriberInterface
{
    private const SUPPORTED_LOCALES = ['en', 'uk'];

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 20],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        $locale = $this->normalizeLocale((string) $request->headers->get('X-Locale'));
        if ($locale === null) {
            $locale = $this->resolveFromAcceptLanguage($request->headers->get('Accept-Language'));
        }

        if ($locale !== null) {
            $request->setLocale($locale);
        }
    }

    private function normalizeLocale(string $locale): ?string
    {
        $normalized = strtolower(substr($locale, 0, 2));

        return in_array($normalized, self::SUPPORTED_LOCALES, true) ? $normalized : null;
    }

    private function resolveFromAcceptLanguage(?string $header): ?string
    {
        if (!is_string($header) || $header === '') {
            return null;
        }

        if (class_exists(Locale::class) && method_exists(Locale::class, 'acceptFromHttp')) {
            try {
                $candidate = Locale::acceptFromHttp($header);
                if (is_string($candidate)) {
                    $normalized = $this->normalizeLocale($candidate);
                    if ($normalized !== null) {
                        return $normalized;
                    }
                }
            } catch (\Throwable) {
                // Fallback to manual parsing when intl extension is missing.
            }
        }

        $languages = explode(',', $header);
        foreach ($languages as $language) {
            $languagePart = trim($language);
            if ($languagePart === '') {
                continue;
            }

            $primary = trim(explode(';', $languagePart)[0]);
            if ($primary === '') {
                continue;
            }

            $normalized = $this->normalizeLocale($primary);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }
}

