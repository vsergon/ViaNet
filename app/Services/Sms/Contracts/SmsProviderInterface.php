<?php

namespace App\Services\Sms\Contracts;

interface SmsProviderInterface
{
    /**
     * Send a single SMS message
     */
    public function send(string $to, string $message, ?string $from = null): array;

    /**
     * Send bulk SMS messages
     */
    public function sendBulk(array $recipients, string $message, ?string $from = null): array;

    /**
     * Get delivery status for a message
     */
    public function getDeliveryStatus(string $messageId): array;

    /**
     * Get account balance
     */
    public function getBalance(): array;

    /**
     * Validate phone number format
     */
    public function validatePhoneNumber(string $phoneNumber): bool;

    /**
     * Format phone number to provider's required format
     */
    public function formatPhoneNumber(string $phoneNumber): string;

    /**
     * Test provider connection
     */
    public function testConnection(): bool;
}
