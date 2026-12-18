<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class McpToken extends Model
{
    use HasFactory;

    protected $table = 'mcp_tokens';

    protected $fillable = [
        'name',
        'token',
        'token_hint',
        'active',
        'expires_at',
        'last_used_at',
        'created_by',
    ];

    protected $hidden = [
        'token',
    ];

    protected $casts = [
        'active' => 'boolean',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    /**
     * Active, non-expired tokens.
     */
    public function scopeUsable($query)
    {
        return $query->where('active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Generate a new token. Returns [McpToken, plainTextToken].
     * Only the encrypted token is persisted; plain text is returned once.
     */
    public static function generate(string $name, ?\DateTimeInterface $expiresAt = null, ?int $createdBy = null): array
    {
        $plain = 'mcp_' . Str::random(48);

        $token = new self();
        $token->name = $name;
        $token->token = Crypt::encryptString($plain);
        $token->token_hint = substr($plain, -4);
        $token->active = true;
        $token->expires_at = $expiresAt;
        $token->created_by = $createdBy;
        $token->save();

        return [$token, $plain];
    }

    public function verifyPlainToken(string $plain): bool
    {
        try {
            $stored = Crypt::decryptString($this->token);
        } catch (\Throwable $e) {
            return false;
        }

        return hash_equals($stored, $plain);
    }

    public static function findValidToken(?string $plain): ?self
    {
        if ($plain === null || trim($plain) === '') {
            return null;
        }

        $plain = trim($plain);

        foreach (static::usable()->get() as $token) {
            if ($token->verifyPlainToken($plain)) {
                return $token;
            }
        }

        return null;
    }
}
