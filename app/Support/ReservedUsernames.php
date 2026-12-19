<?php

namespace App\Support;

/**
 * Handles that would collide with a route or impersonate the platform.
 */
final class ReservedUsernames
{
    /**
     * @var array<int, string>
     */
    private const RESERVED = [
        'about', 'account', 'admin', 'administrator', 'api', 'app', 'auth',
        'billing', 'blog', 'card', 'cards', 'contact', 'dashboard', 'help',
        'home', 'invoice', 'login', 'logout', 'mail', 'me', 'new',
        'onboarding', 'password', 'pricing', 'privacy', 'profile', 'profiles',
        'register', 'root', 'security', 'settings', 'signin', 'signup',
        'storage', 'support', 'system', 'tawasul', 'team', 'terms', 'user',
        'users', 'www',
    ];

    /**
     * Whether the handle is off limits.
     */
    public static function taken(string $username): bool
    {
        return in_array(mb_strtolower(trim($username)), self::RESERVED, true);
    }
}
