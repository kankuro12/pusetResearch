<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Popup extends Model
{
    use HasFactory;

    public const LINK_NONE = '';
    public const LINK_INTERNAL = 'internal';
    public const LINK_CUSTOM = 'custom';

    protected $table = 'popups';

    protected $fillable = [
        'desktop_image',
        'mobile_image',
        'link',
        'link_type',
        'link_text',
        'active'
    ];

    /**
     * Internal front pages available as popup targets: label => relative path.
     */
    public static function internalLinks(): array
    {
        return [
            'Home' => '/',
            'About' => '/about',
            'Policy' => '/policy',
            'Contact' => '/contact',
            'Guidelines' => '/guidelines',
            'Archive' => '/archive',
            'Team' => '/team',
            'Login' => '/login',
            'Register' => '/register',
        ];
    }

    /**
     * Resolve the stored popup link into a usable href ('' when no link).
     */
    public function resolvedLink(): string
    {
        $link = trim((string) ($this->link ?? ''));

        if ($link === '' || $link === '#') {
            return '';
        }

        if ($this->link_type === self::LINK_INTERNAL) {
            return url($link);
        }

        if ($this->link_type === self::LINK_CUSTOM) {
            return $link;
        }

        // Legacy values without a link type: relative paths become absolute.
        if (str_starts_with($link, '/')) {
            return url($link);
        }

        return $link;
    }

    /**
     * Human-friendly button label for the popup's call to action.
     */
    public function buttonLabel(): string
    {
        $link = trim((string) ($this->link ?? ''));

        if ($link === '' || $link === '#') {
            return '';
        }

        $customLabel = trim((string) ($this->link_text ?? ''));
        if ($customLabel !== '') {
            return $customLabel;
        }

        if ($this->effectiveLinkType() === self::LINK_INTERNAL) {
            $labels = [
                '/' => 'Visit homepage',
                '/about' => 'About the journal',
                '/policy' => 'Read publication policy',
                '/contact' => 'Contact the journal',
                '/guidelines' => 'Read author guidelines',
                '/archive' => 'Browse the archive',
                '/team' => 'Meet the editorial team',
                '/login' => 'Sign in',
                '/register' => 'Create an account',
            ];

            return $labels[$link] ?? 'Visit page';
        }

        $host = parse_url($link, PHP_URL_HOST);
        if (!empty($host)) {
            $host = preg_replace('/^www\./i', '', $host);
            return 'Visit ' . $host;
        }

        return 'Learn more';
    }

    /**
     * Effective link type, inferring a value for legacy rows without one.
     */
    public function effectiveLinkType(): string
    {
        $type = (string) ($this->link_type ?? '');
        if (in_array($type, [self::LINK_INTERNAL, self::LINK_CUSTOM], true)) {
            return $type;
        }

        $link = trim((string) ($this->link ?? ''));
        if ($link === '' || $link === '#') {
            return self::LINK_NONE;
        }

        return str_starts_with($link, '/') ? self::LINK_INTERNAL : self::LINK_CUSTOM;
    }
}
