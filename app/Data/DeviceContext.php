<?php

namespace App\Data;

use Illuminate\Http\Request;

/**
 * Captures device/client information for a captive portal session.
 *
 * This DTO is constructed from the incoming HTTP request at the portal
 * boundary and threaded through the authentication services without
 * mutation. All fields are nullable — captive portal environments
 * frequently lack reliable device information.
 */
final readonly class DeviceContext
{
    public function __construct(
        public ?string $mac = null,
        public ?string $deviceName = null,
        public ?string $ipAddress = null,
        public ?string $browser = null,
        public ?string $operatingSystem = null,
    ) {}

    /**
     * Build a DeviceContext from a raw associative array.
     * Accepts keys: device_mac, mac, device_name, ip_address, browser, operating_system.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            mac: $data['device_mac'] ?? $data['mac'] ?? null,
            deviceName: $data['device_name'] ?? null,
            ipAddress: $data['ip_address'] ?? null,
            browser: $data['browser'] ?? null,
            operatingSystem: $data['operating_system'] ?? null,
        );
    }

    /**
     * Build a DeviceContext from a Laravel HTTP Request.
     * Reads headers and request payload to populate fields.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            mac: $request->input('device_mac') ?? $request->header('X-Device-Mac'),
            deviceName: $request->input('device_name') ?? $request->header('X-Device-Name'),
            ipAddress: $request->ip(),
            browser: $request->input('browser') ?? self::extractBrowserFromUserAgent($request->userAgent()),
            operatingSystem: $request->input('operating_system') ?? self::extractOsFromUserAgent($request->userAgent()),
        );
    }

    /**
     * Export to a flat array compatible with WifiSession fillable columns.
     */
    public function toSessionArray(): array
    {
        return [
            'device_mac' => $this->mac,
            'device_name' => $this->deviceName,
            'ip_address' => $this->ipAddress,
            'browser' => $this->browser,
            'operating_system' => $this->operatingSystem,
        ];
    }

    /**
     * Export to a flat array for passing to legacy array-based service methods.
     */
    public function toArray(): array
    {
        return [
            'device_mac' => $this->mac,
            'device_name' => $this->deviceName,
            'ip_address' => $this->ipAddress,
            'browser' => $this->browser,
            'operating_system' => $this->operatingSystem,
        ];
    }

    /**
     * Whether this context has enough signals to generate a meaningful fingerprint.
     */
    public function hasFingerprintSignals(): bool
    {
        return filled($this->mac) || (filled($this->browser) && filled($this->operatingSystem));
    }

    private static function extractBrowserFromUserAgent(?string $userAgent): ?string
    {
        if (! $userAgent) {
            return null;
        }

        $browsers = ['Firefox', 'Chrome', 'Safari', 'Edge', 'Opera', 'MSIE', 'Trident'];

        foreach ($browsers as $browser) {
            if (stripos($userAgent, $browser) !== false) {
                return $browser === 'MSIE' || $browser === 'Trident' ? 'Internet Explorer' : $browser;
            }
        }

        return null;
    }

    private static function extractOsFromUserAgent(?string $userAgent): ?string
    {
        if (! $userAgent) {
            return null;
        }

        $systems = [
            'Windows NT 10' => 'Windows 10',
            'Windows NT 11' => 'Windows 11',
            'Windows NT' => 'Windows',
            'Mac OS X' => 'macOS',
            'Android' => 'Android',
            'iPhone' => 'iOS',
            'iPad' => 'iPadOS',
            'Linux' => 'Linux',
        ];

        foreach ($systems as $pattern => $label) {
            if (stripos($userAgent, $pattern) !== false) {
                return $label;
            }
        }

        return null;
    }
}
