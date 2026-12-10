<?php

declare(strict_types=1);

namespace App\Admin\Accounts;

/**
 * Ce spune antetul User-Agent despre un dispozitiv: browserul, sistemul
 * și dacă este telefon, tabletă sau calculator — cât ajunge pentru lista
 * de sesiuni a unui cont. Un antet necunoscut (sau lipsă) rămâne necunoscut.
 */
final readonly class UserAgent
{
    /** Ordinea contează: Edge și Opera se declară și „Chrome”, Chrome și „Safari”. */
    private const array BROWSERS = [
        'Edge' => '/\b(?:Edg|EdgA|EdgiOS|Edge)\//',
        'Opera' => '/\b(?:OPR|Opera)\//',
        'Samsung Internet' => '/\bSamsungBrowser\//',
        'Firefox' => '/\b(?:Firefox|FxiOS)\//',
        'Chrome' => '/\b(?:Chrome|CriOS|Chromium)\//',
        'Safari' => '/\bSafari\//',
    ];

    /** iPhone și iPad înaintea macOS („like Mac OS X”), Android înaintea Linux. */
    private const array PLATFORMS = [
        'iPhone' => '/\b(?:iPhone|iPod)\b/',
        'iPad' => '/\biPad\b/',
        'Android' => '/\bAndroid\b/',
        'Windows' => '/\bWindows\b/',
        'macOS' => '/\bMac OS X\b|\bMacintosh\b/',
        'ChromeOS' => '/\bCrOS\b/',
        'Linux' => '/\bLinux\b|\bX11\b/',
    ];

    public function __construct(
        public ?string $browser,
        public ?string $platform,
        public string $device,
    ) {}

    public static function parse(?string $agent): self
    {
        $agent = mb_substr(trim((string) $agent), 0, 500);

        $browser = self::first(self::BROWSERS, $agent);
        $platform = self::first(self::PLATFORMS, $agent);

        $device = match (true) {
            $platform === 'iPad', $platform === 'Android' && ! str_contains($agent, 'Mobile') => 'tablet',
            $platform === 'iPhone', $platform === 'Android', str_contains($agent, 'Mobile') => 'phone',
            default => 'desktop',
        };

        return new self($browser, $platform, $device);
    }

    /** Pictograma dispozitivului (resources/svg/icons). */
    public function icon(): string
    {
        return $this->device === 'desktop' ? 'monitor' : 'phone';
    }

    /** „Chrome pe Windows”, în limba interfeței. */
    public function label(): string
    {
        return __('demo.profile.device', [
            'browser' => $this->browser ?? __('accounts.sessions.unknown_browser'),
            'os' => $this->platform ?? __('accounts.sessions.unknown_system'),
        ]);
    }

    /** @param array<string, string> $patterns */
    private static function first(array $patterns, string $agent): ?string
    {
        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $agent) === 1) {
                return $name;
            }
        }

        return null;
    }
}
