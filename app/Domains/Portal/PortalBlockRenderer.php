<?php

namespace App\Domains\Portal;

use App\Models\Notice;
use App\Models\Organization;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Normalizes portal page content into renderable widget blocks.
 *
 * Supports both the Filament flat content schema and the newer blocks array
 * used by seeders and the portal builder roadmap.
 */
class PortalBlockRenderer
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function resolveBlocks(?array $content, Organization $organization): array
    {
        if (empty($content)) {
            return $this->defaultBlocks($organization);
        }

        if (isset($content['blocks']) && is_array($content['blocks'])) {
            return $this->normalizeBlockArray($content['blocks'], $organization);
        }

        return $this->fromFlatContent($content, $organization);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function defaultBlocks(Organization $organization): array
    {
        return [
            $this->makeBlock('hero', 'full', 'premium', [
                'headline' => 'Welcome to '.$organization->name,
                'subtitle' => 'Connect to WiFi and explore our digital experience.',
                'primary_button_text' => 'Get Connected',
            ]),
            $this->makeBlock('notices', 'full', 'modern'),
            $this->makeBlock('access_panel', 'medium', 'glass'),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private function normalizeBlockArray(array $blocks, Organization $organization): array
    {
        $normalized = [];

        foreach ($blocks as $index => $block) {
            if (! is_array($block) || empty($block['type'])) {
                continue;
            }

            $normalized[] = $this->makeBlock(
                type: (string) $block['type'],
                size: (string) ($block['size'] ?? 'full'),
                style: (string) ($block['style'] ?? 'modern'),
                props: $this->legacyPropsFromBlock($block),
                id: (string) ($block['id'] ?? Str::uuid()->toString()),
            );
        }

        if (! $this->hasBlockType($normalized, 'access_panel')) {
            $normalized[] = $this->makeBlock('access_panel', 'medium', 'glass');
        }

        return $normalized;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fromFlatContent(array $content, Organization $organization): array
    {
        $blocks = [];

        if (filled($content['headline'] ?? null) || filled($content['subtitle'] ?? null) || filled($content['background_image'] ?? null)) {
            $blocks[] = $this->makeBlock('hero', 'full', 'premium', [
                'headline' => $content['headline'] ?? 'Welcome to '.$organization->name,
                'subtitle' => $content['subtitle'] ?? null,
                'background_image' => $content['background_image'] ?? null,
                'primary_button_text' => $content['primary_button_text'] ?? 'Get Connected',
                'support_text' => $content['support_text'] ?? null,
            ]);
        }

        if (filled($content['body'] ?? null)) {
            $blocks[] = $this->makeBlock('content', 'full', 'minimal', [
                'body' => $content['body'],
            ]);
        }

        $blocks[] = $this->makeBlock('notices', 'full', 'modern');
        $blocks[] = $this->makeBlock('access_panel', 'medium', 'glass');

        return $blocks;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function legacyPropsFromBlock(array $block): array
    {
        if (isset($block['props']) && is_array($block['props'])) {
            return $block['props'];
        }

        if (isset($block['content']) && is_string($block['content'])) {
            return ['headline' => $block['content']];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private function makeBlock(string $type, string $size, string $style, array $props = [], ?string $id = null): array
    {
        return [
            'id' => $id ?? Str::uuid()->toString(),
            'type' => $type,
            'size' => $size,
            'style' => $style,
            'props' => $props,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    private function hasBlockType(array $blocks, string $type): bool
    {
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === $type) {
                return true;
            }
        }

        return false;
    }

    public function cardClasses(string $style): string
    {
        return match ($style) {
            'glass' => 'portal-card portal-card-glass',
            'premium' => 'portal-card portal-card-premium',
            'minimal' => 'portal-card portal-card-minimal',
            'corporate' => 'portal-card portal-card-corporate',
            default => 'portal-card portal-card-modern',
        };
    }

    public function sizeClasses(string $size): string
    {
        return match ($size) {
            'small' => 'col-span-12 md:col-span-4',
            'medium' => 'col-span-12 md:col-span-6',
            'large' => 'col-span-12 md:col-span-8',
            default => 'col-span-12',
        };
    }

    /**
     * @param  Collection<int, Notice>  $notices
     */
    public function priorityBadgeClass(string $priority): string
    {
        return match ($priority) {
            'urgent' => 'bg-red-100 text-red-800',
            'high' => 'bg-orange-100 text-orange-800',
            'low' => 'bg-gray-100 text-gray-700',
            default => 'bg-blue-100 text-blue-800',
        };
    }
}
