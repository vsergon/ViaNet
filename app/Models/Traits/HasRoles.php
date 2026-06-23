<?php

namespace App\Models\Traits;

use Illuminate\Support\Collection;

/**
 * Role management trait for the User model.
 *
 * Provides a Spatie-compatible API surface (hasRole, assignRole, removeRole,
 * getRoleNames, hasAnyRole, hasAllRoles) backed by the existing `role` column
 * on the users table. This keeps the codebase ready for a drop-in swap to
 * spatie/laravel-permission when network access allows installation.
 *
 * Role values must match the constants on User:
 *   User::ROLE_SUPER_ADMIN         = 'super_admin'
 *   User::ROLE_ORGANIZATION_ADMIN  = 'organization_admin'
 */
trait HasRoles
{
    // ── Query Scopes ──────────────────────────────────────────────────────────

    /**
     * Scope to users that have the given role.
     */
    public function scopeRole($query, string|array $roles): void
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $query->whereIn('role', $roles);
    }

    // ── Role Assignment ───────────────────────────────────────────────────────

    /**
     * Assign a role to this user, persisting it immediately.
     */
    public function assignRole(string $role): static
    {
        $this->role = $role;
        $this->save();

        return $this;
    }

    /**
     * Remove the user's role (sets role to null).
     * Primarily useful in tests.
     */
    public function removeRole(string $role): static
    {
        if ($this->role === $role) {
            $this->role = null;
            $this->save();
        }

        return $this;
    }

    /**
     * Replace the user's current role with the given one.
     */
    public function syncRoles(string|array $roles): static
    {
        $role = is_array($roles) ? (reset($roles) ?: null) : $roles;
        $this->role = $role;
        $this->save();

        return $this;
    }

    // ── Role Checks ───────────────────────────────────────────────────────────

    /**
     * Check whether the user has the given role.
     * Accepts a single role string or an array (returns true if any match).
     */
    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->role, $roles, true);
    }

    /**
     * Check whether the user has any of the given roles.
     */
    public function hasAnyRole(string|array ...$roles): bool
    {
        $flat = collect($roles)->flatten()->all();

        return $this->hasRole($flat);
    }

    /**
     * Check whether the user has all of the given roles.
     * Since a user holds exactly one role, this is only true when a single role
     * is provided and it matches.
     */
    public function hasAllRoles(string|array ...$roles): bool
    {
        $flat = collect($roles)->flatten()->unique()->values()->all();

        if (count($flat) !== 1) {
            return false;
        }

        return $this->role === $flat[0];
    }

    /**
     * Return the user's role(s) as a Collection of strings.
     * Mirrors Spatie's getRoleNames() API.
     */
    public function getRoleNames(): Collection
    {
        if (blank($this->role)) {
            return collect();
        }

        return collect([$this->role]);
    }
}
