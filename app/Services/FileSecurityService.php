<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileSecurityService
{
    protected array $allowedMimeTypes = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
        'image/svg+xml',
        'application/pdf',
    ];

    protected array $allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'svg',
        'pdf',
    ];

    protected array $dangerousExtensions = [
        'php',
        'php3',
        'php4',
        'php5',
        'phtml',
        'exe',
        'js',
        'sh',
        'bat',
        'cmd',
        'com',
        'scr',
        'vbs',
        'jar',
    ];

    protected array $fileSignatures = [
        'jpeg' => ['FF D8 FF'],
        'png' => ['89 50 4E 47'],
        'pdf' => ['25 50 44 46'],
        'webp' => ['52 49 46 46'],
    ];

    protected int $maxFileSize;

    public function __construct()
    {
        $this->maxFileSize = config('filesystems.max_file_size', 10 * 1024 * 1024); // 10MB default
    }

    /**
     * Validate uploaded file
     */
    public function validateFile(UploadedFile $file): array
    {
        $errors = [];

        // Check file size
        if ($file->getSize() > $this->maxFileSize) {
            $errors[] = 'file_too_large';
        }

        // Check extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $this->allowedExtensions)) {
            $errors[] = 'invalid_extension';
        }

        // Check for dangerous extensions
        if (in_array($extension, $this->dangerousExtensions)) {
            $errors[] = 'dangerous_extension';
        }

        // Check MIME type
        $mimeType = $file->getMimeType();
        if (! in_array($mimeType, $this->allowedMimeTypes)) {
            $errors[] = 'invalid_mime_type';
        }

        // Validate file signature
        $signatureError = $this->validateFileSignature($file, $extension);
        if ($signatureError) {
            $errors[] = $signatureError;
        }

        // Check for double extensions
        if ($this->hasDoubleExtension($file->getClientOriginalName())) {
            $errors[] = 'double_extension';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Validate file signature (magic bytes)
     */
    protected function validateFileSignature(UploadedFile $file, string $extension): ?string
    {
        if (! isset($this->fileSignatures[$extension])) {
            return null; // Skip if no signature defined for this type
        }

        $handle = fopen($file->getRealPath(), 'rb');
        $bytes = fread($handle, 4);
        fclose($handle);

        $hexBytes = strtoupper(bin2hex($bytes));
        $expectedSignatures = $this->fileSignatures[$extension];

        $signatureValid = false;
        foreach ($expectedSignatures as $signature) {
            if (str_starts_with($hexBytes, str_replace(' ', '', $signature))) {
                $signatureValid = true;
                break;
            }
        }

        if (! $signatureValid) {
            return 'invalid_file_signature';
        }

        return null;
    }

    /**
     * Check for double extensions
     */
    protected function hasDoubleExtension(string $filename): bool
    {
        $parts = explode('.', $filename);
        $extensions = array_slice($parts, 1);
        
        return count($extensions) > 1;
    }

    /**
     * Sanitize filename
     */
    public function sanitizeFilename(string $filename): string
    {
        // Remove path information
        $filename = basename($filename);
        
        // Remove dangerous characters
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        
        // Remove double extensions
        $parts = explode('.', $filename);
        if (count($parts) > 2) {
            $extension = array_pop($parts);
            $filename = implode('_', $parts) . '.' . $extension;
        }

        return $filename;
    }

    /**
     * Scan file for malicious content (basic implementation)
     */
    public function scanForMaliciousContent(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        $threats = [];

        // Check for PHP tags
        if (preg_match('/<\?php/i', $content)) {
            $threats[] = 'php_tags_detected';
        }

        // Check for script tags
        if (preg_match('/<script/i', $content)) {
            $threats[] = 'script_tags_detected';
        }

        // Check for common attack patterns
        $attackPatterns = [
            'eval(',
            'base64_decode(',
            'system(',
            'exec(',
            'shell_exec(',
            'passthru(',
            'proc_open(',
            'popen(',
        ];

        foreach ($attackPatterns as $pattern) {
            if (str_contains($content, $pattern)) {
                $threats[] = 'suspicious_function_' . str_replace('(', '', $pattern);
            }
        }

        return [
            'clean' => empty($threats),
            'threats' => $threats,
        ];
    }

    /**
     * Store file securely
     */
    public function storeFileSecurely(UploadedFile $file, string $directory = 'secure'): string
    {
        $validation = $this->validateFile($file);

        if (! $validation['valid']) {
            throw new \InvalidArgumentException('File validation failed: ' . implode(', ', $validation['errors']));
        }

        $scan = $this->scanForMaliciousContent($file);

        if (! $scan['clean']) {
            Log::warning('Malicious content detected in file', [
                'file' => $file->getClientOriginalName(),
                'threats' => $scan['threats'],
            ]);
            throw new \InvalidArgumentException('File contains malicious content');
        }

        $filename = $this->sanitizeFilename($file->getClientOriginalName());
        $uniqueFilename = Str::uuid() . '_' . $filename;
        $path = $file->storeAs($directory, $uniqueFilename, 'public');

        return $path;
    }

    /**
     * Get allowed MIME types
     */
    public function getAllowedMimeTypes(): array
    {
        return $this->allowedMimeTypes;
    }

    /**
     * Get allowed extensions
     */
    public function getAllowedExtensions(): array
    {
        return $this->allowedExtensions;
    }

    /**
     * Get maximum file size
     */
    public function getMaxFileSize(): int
    {
        return $this->maxFileSize;
    }

    /**
     * Set maximum file size
     */
    public function setMaxFileSize(int $size): void
    {
        $this->maxFileSize = $size;
    }
}
