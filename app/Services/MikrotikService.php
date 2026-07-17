<?php

namespace App\Services;

use App\Models\Member;
use App\Models\WifiSession;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class MikrotikService
{
    protected ?string $host;
    protected ?string $username;
    protected ?string $password;
    protected ?int $port;
    protected ?int $timeout;
    protected ?int $retryAttempts;
    protected ?int $retryDelay;
    protected $socket;

    public function __construct()
    {
        $this->host = config('services.mikrotik.host');
        $this->username = config('services.mikrotik.username');
        $this->password = config('services.mikrotik.password');
        $this->port = config('services.mikrotik.port', 8728);
        $this->timeout = config('services.mikrotik.timeout', 10);
        $this->retryAttempts = config('services.mikrotik.retry_attempts', 3);
        $this->retryDelay = config('services.mikrotik.retry_delay', 1000);
    }

    /**
     * Connect to MikroTik router
     */
    protected function connect(): bool
    {
        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);

        if (! $this->socket) {
            Log::error('MikroTik connection failed', [
                'host' => $this->host,
                'port' => $this->port,
                'error' => $errstr,
                'errno' => $errno,
            ]);
            return false;
        }

        // Login
        $this->writeWord('/login');
        $response = $this->readResponse();

        if ($this->hasTrap($response)) {
            Log::error('MikroTik login failed', ['response' => $response]);
            $this->disconnect();
            return false;
        }

        // Handle MD5 challenge
        if (isset($response['ret']) && is_scalar($response['ret'])) {
            $challenge = pack('@', $response['ret']);
            $response = $this->login($challenge);
        }

        return true;
    }

    /**
     * Perform login with challenge
     */
    protected function login(string $challenge): array
    {
        $this->writeWord('/login');
        $this->writeWord('=name=' . $this->username);
        $this->writeWord('=response=00' . md5(chr(0) . $this->password . $challenge));
        $this->writeWord('');

        return $this->readResponse();
    }

    /**
     * Disconnect from MikroTik router
     */
    protected function disconnect(): void
    {
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Write a word to the socket
     */
    protected function writeWord(string $word): void
    {
        if (! $this->socket) {
            return;
        }

        $length = strlen($word);
        fwrite($this->socket, $this->encodeLength($length) . $word);
    }

    /**
     * Encode MikroTik API word length using the variable-length header format.
     */
    protected function encodeLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        if ($length < 0x4000) {
            return chr(($length >> 8) | 0x80) . chr($length & 0xFF);
        }

        if ($length < 0x200000) {
            return chr(($length >> 16) | 0xC0) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }

        if ($length < 0x10000000) {
            return chr(($length >> 24) | 0xE0) . chr(($length >> 16) & 0xFF) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }

        return chr(0xF0) . chr(($length >> 24) & 0xFF) . chr(($length >> 16) & 0xFF) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
    }

    /**
     * Decode the MikroTik API variable-length word header.
     */
    protected function readLength(): ?int
    {
        if (! $this->socket) {
            return null;
        }

        $firstByte = fread($this->socket, 1);

        if ($firstByte === '' || $firstByte === false) {
            return null;
        }

        $first = ord($firstByte);

        if (($first & 0x80) === 0x00) {
            return $first;
        }

        if (($first & 0xC0) === 0x80) {
            $bytes = $this->readBytes(1);
            return $bytes === null ? null : (($first & ~0xC0) << 8) + ord($bytes[0]);
        }

        if (($first & 0xE0) === 0xC0) {
            $bytes = $this->readBytes(2);
            return $bytes === null ? null : (($first & ~0xE0) << 16) + (ord($bytes[0]) << 8) + ord($bytes[1]);
        }

        if (($first & 0xF0) === 0xE0) {
            $bytes = $this->readBytes(3);
            return $bytes === null ? null : (($first & ~0xF0) << 24) + (ord($bytes[0]) << 16) + (ord($bytes[1]) << 8) + ord($bytes[2]);
        }

        $bytes = $this->readBytes(4);
        return $bytes === null ? null : (ord($bytes[0]) << 24) + (ord($bytes[1]) << 16) + (ord($bytes[2]) << 8) + ord($bytes[3]);
    }

    /**
     * Read an exact number of bytes from the socket.
     */
    protected function readBytes(int $length): ?string
    {
        $buffer = '';

        while (strlen($buffer) < $length && $this->socket) {
            $chunk = fread($this->socket, $length - strlen($buffer));

            if ($chunk === '' || $chunk === false) {
                return null;
            }

            $buffer .= $chunk;
        }

        return strlen($buffer) === $length ? $buffer : null;
    }

    protected function hasTrap(array $response): bool
    {
        if (isset($response['!trap'])) {
            return true;
        }

        foreach ($response as $item) {
            if (is_array($item) && isset($item['!trap'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Read response from socket
     */
    protected function readResponse(): array
    {
        if (! $this->socket) {
            return [];
        }

        $response = [];
        $currentItem = [];

        while (true) {
            $length = $this->readLength();

            if ($length === null) {
                break;
            }

            if ($length == 0) {
                if (! empty($currentItem)) {
                    $response[] = $currentItem;
                    $currentItem = [];
                }
                continue;
            }

            if ($length > 0xFFFF) {
                break;
            }

            $word = $this->readBytes($length);

            if ($word === null) {
                break;
            }

            if ($word === '!done') {
                if (! empty($currentItem)) {
                    $response[] = $currentItem;
                }
                break;
            }

            if (str_starts_with($word, '=')) {
                $parts = explode('=', $word, 3);
                if (count($parts) == 3) {
                    $currentItem[$parts[1]] = $parts[2];
                }
            } elseif (str_starts_with($word, '!')) {
                $currentItem[$word] = true;
            }
        }

        return $response;
    }

    /**
     * Execute command with retry mechanism
     */
    protected function executeCommand(array $command): array
    {
        $lastError = null;

        for ($i = 0; $i < $this->retryAttempts; $i++) {
            try {
                if (! $this->connect()) {
                    throw new Exception('Failed to connect to MikroTik');
                }

                foreach ($command as $word) {
                    $this->writeWord($word);
                }
                $this->writeWord('');

                $response = $this->readResponse();
                $this->disconnect();

                return $response;
            } catch (Exception $e) {
                $lastError = $e;
                $this->disconnect();

                if ($i < $this->retryAttempts - 1) {
                    usleep($this->retryDelay * 1000);
                }
            }
        }

        Log::error('MikroTik command failed after retries', [
            'command' => $command,
            'error' => $lastError?->getMessage(),
        ]);

        return ['!trap' => ['message' => $lastError?->getMessage() ?? 'Unknown error']];
    }

    /**
     * Test connection to MikroTik router
     */
    public function testConnection(): bool
    {
        try {
            $response = $this->executeCommand(['/system/resource/print']);
            return ! $this->hasTrap($response);
        } catch (Exception $e) {
            Log::error('MikroTik test connection failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Get router identity
     */
    public function getRouterIdentity(): ?string
    {
        $response = $this->executeCommand(['/system/identity/print']);

        if (isset($response[0]['name'])) {
            return $response[0]['name'];
        }

        return null;
    }

    /**
     * Get router information
     */
    public function getRouterInfo(): array
    {
        $response = $this->executeCommand(['/system/resource/print']);

        if (isset($response[0])) {
            return [
                'identity' => $this->getRouterIdentity(),
                'version' => $response[0]['version'] ?? 'unknown',
                'uptime' => $response[0]['uptime'] ?? 'unknown',
                'cpu_load' => $response[0]['cpu-load'] ?? 'unknown',
                'free_memory' => $response[0]['free-memory'] ?? 'unknown',
                'total_memory' => $response[0]['total-memory'] ?? 'unknown',
            ];
        }

        return [];
    }

    /**
     * Get active hotspot users
     */
    public function getActiveUsers(): array
    {
        $response = $this->executeCommand(['/ip/hotspot/active/print']);

        return array_filter($response, function ($item) {
            return ! isset($item['!trap']) && ! isset($item['!done']);
        });
    }

    /**
     * Get active sessions
     */
    public function getActiveSessions(): array
    {
        return $this->getActiveUsers();
    }

    /**
     * Create hotspot user
     */
    public function createHotspotUser(string $username, string $password, int $durationMinutes, ?string $profile = null): bool
    {
        $command = ['/ip/hotspot/user/add'];
        $command[] = '=name=' . $username;
        $command[] = '=password=' . $password;
        $command[] = '=profile=' . ($profile ?? 'default');
        $command[] = '=limit-uptime=' . $durationMinutes . 'm';

        $response = $this->executeCommand($command);

        return ! $this->hasTrap($response);
    }

    /**
     * Update hotspot user
     */
    public function updateHotspotUser(string $username, array $attributes): bool
    {
        $command = ['/ip/hotspot/user/set'];
        $command[] = '=numbers=' . $username;

        foreach ($attributes as $key => $value) {
            $command[] = '=' . $key . '=' . $value;
        }

        $response = $this->executeCommand($command);

        return ! $this->hasTrap($response);
    }

    /**
     * Delete hotspot user
     */
    public function deleteHotspotUser(string $username): bool
    {
        $command = ['/ip/hotspot/user/remove'];
        $command[] = '=numbers=' . $username;

        $response = $this->executeCommand($command);

        return ! $this->hasTrap($response);
    }

    /**
     * Authorize a user on the MikroTik hotspot
     */
    public function authorizeUser(Member $member, string $macAddress, string $ipAddress): bool
    {
        Log::info('MikroTik authorizeUser called', [
            'member_id' => $member->id,
            'mac_address' => $macAddress,
            'ip_address' => $ipAddress,
        ]);

        $username = 'member_' . $member->member_number;
        $password = $member->password; // Note: This should be the hotspot password, not the hashed password

        // Create or update hotspot user
        $command = ['/ip/hotspot/user/add'];
        $command[] = '=name=' . $username;
        $command[] = '=password=' . $password;
        $command[] = '=profile=' . ($member->access_profile?->name ?? 'default');

        $response = $this->executeCommand($command);

        if ($this->hasTrap($response)) {
            // User might already exist, try to update
            $updateCommand = ['/ip/hotspot/user/set'];
            $updateCommand[] = '=numbers=' . $username;
            $updateCommand[] = '=password=' . $password;
            $updateCommand[] = '=profile=' . ($member->access_profile?->name ?? 'default');
            $updateCommand[] = '=disabled=no';

            $response = $this->executeCommand($updateCommand);

            if ($this->hasTrap($response)) {
                Log::error('MikroTik authorizeUser failed', ['response' => $response]);
                return false;
            }
        }

        // Add to active users
        $activeCommand = ['/ip/hotspot/active/login'];
        $activeCommand[] = '=user=' . $username;
        $activeCommand[] = '=mac-address=' . $macAddress;
        $activeCommand[] = '=ip=' . $ipAddress;

        $activeResponse = $this->executeCommand($activeCommand);

        return ! $this->hasTrap($activeResponse);
    }

    /**
     * Disconnect a user from the MikroTik hotspot
     */
    public function disconnectUser(WifiSession $session): bool
    {
        Log::info('MikroTik disconnectUser called', [
            'session_id' => $session->id,
            'mac_address' => $session->device_mac,
        ]);

        // Find active user by MAC address
        $activeUsers = $this->getActiveUsers();

        foreach ($activeUsers as $user) {
            if (isset($user['mac-address']) && strtolower($user['mac-address']) === strtolower($session->device_mac)) {
                $command = ['/ip/hotspot/active/remove'];
                $command[] = '=numbers=' . $user['.id'];

                $response = $this->executeCommand($command);

                return ! $this->hasTrap($response);
            }
        }

        // If not found in active users, try by username
        if ($session->member) {
            $username = 'member_' . $session->member->member_number;
            $command = ['/ip/hotspot/active/remove'];
            $command[] = '=numbers=' . $username;

            $response = $this->executeCommand($command);

            return ! $this->hasTrap($response);
        }

        return false;
    }

    /**
     * Assign profile to user
     */
    public function assignProfile(string $username, string $profile): bool
    {
        $command = ['/ip/hotspot/user/set'];
        $command[] = '=numbers=' . $username;
        $command[] = '=profile=' . $profile;

        $response = $this->executeCommand($command);

        return ! $this->hasTrap($response);
    }

    /**
     * Remove profile from user
     */
    public function removeProfile(string $username): bool
    {
        return $this->assignProfile($username, 'default');
    }

    /**
     * Enable user
     */
    public function enableUser(string $username): bool
    {
        $command = ['/ip/hotspot/user/set'];
        $command[] = '=numbers=' . $username;
        $command[] = '=disabled=no';

        $response = $this->executeCommand($command);

        return ! $this->hasTrap($response);
    }

    /**
     * Disable user
     */
    public function disableUser(string $username): bool
    {
        $command = ['/ip/hotspot/user/set'];
        $command[] = '=numbers=' . $username;
        $command[] = '=disabled=yes';

        $response = $this->executeCommand($command);

        return ! $this->hasTrap($response);
    }

    /**
     * Get traffic usage for a user
     */
    public function getTrafficUsage(string $username): array
    {
        $activeUsers = $this->getActiveUsers();

        foreach ($activeUsers as $user) {
            if (isset($user['user']) && $user['user'] === $username) {
                return [
                    'bytes_in' => $user['bytes-in'] ?? 0,
                    'bytes_out' => $user['bytes-out'] ?? 0,
                    'packets_in' => $user['packets-in'] ?? 0,
                    'packets_out' => $user['packets-out'] ?? 0,
                    'uptime' => $user['uptime'] ?? '0s',
                ];
            }
        }

        return [];
    }

    /**
     * Sync sessions with database
     */
    public function syncSessions(int $organizationId): array
    {
        $activeUsers = $this->getActiveUsers();
        $synced = [];

        foreach ($activeUsers as $user) {
            $synced[] = [
                'username' => $user['user'] ?? null,
                'mac_address' => $user['mac-address'] ?? null,
                'ip_address' => $user['address'] ?? null,
                'uptime' => $user['uptime'] ?? null,
                'bytes_in' => $user['bytes-in'] ?? 0,
                'bytes_out' => $user['bytes-out'] ?? 0,
            ];
        }

        Log::info('MikroTik sessions synced', [
            'organization_id' => $organizationId,
            'count' => count($synced),
        ]);

        return $synced;
    }

    /**
     * Terminate session by username
     */
    public function terminateSession(string $username): bool
    {
        $command = ['/ip/hotspot/active/remove'];
        $command[] = '=numbers=' . $username;

        $response = $this->executeCommand($command);

        return ! $this->hasTrap($response);
    }

    /**
     * Create a voucher code for guest access
     */
    public function createVoucher(string $code, int $durationMinutes, ?string $profile = null): bool
    {
        Log::info('MikroTik createVoucher called', [
            'code' => $code,
            'duration_minutes' => $durationMinutes,
            'profile' => $profile,
        ]);

        return $this->createHotspotUser($code, $code, $durationMinutes, $profile);
    }

    /**
     * Get session information for a specific MAC address
     */
    public function getSessionByMac(string $macAddress): ?array
    {
        $activeUsers = $this->getActiveUsers();

        foreach ($activeUsers as $user) {
            if (isset($user['mac-address']) && strtolower($user['mac-address']) === strtolower($macAddress)) {
                return $user;
            }
        }

        return null;
    }
}
