<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\Concerns\HasCustomFields;
use App\Concerns\HasInlineAddress;
use App\Concerns\HasVerificationJourney;
use App\Concerns\PolymorphicSubject;
use Database\Factories\ClientFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Client extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<ClientFactory> */
    use BelongsToBrand, HasCustomFields, HasFactory, HasInlineAddress, HasVerificationJourney, LogsActivity, Notifiable, PolymorphicSubject, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'lead_id',
        'assigned_user_id',
        'team_id',
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
        'locale',
        'two_factor_enabled',
        'address_line_1',
        'address_line_2',
        'city',
        'state_or_region',
        'state_or_region_code',
        'postal_code',
        'country_code',
        'subdivision_code',
        'address_verification_status',
        'tax_residence_country_codes_json',
        'is_us_tax_resident',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'bool',
            'address_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_trade_closed_at' => 'datetime',
            'last_deposit_completed_at' => 'datetime',
            'last_withdrawal_completed_at' => 'datetime',
            'last_internal_transfer_at' => 'datetime',
            'last_admin_activity_at' => 'datetime',
            'last_support_interaction_at' => 'datetime',
            'has_open_trades_cached' => 'bool',
            'address_normalized_json' => 'array',
            'tax_residence_country_codes_json' => 'array',
            'is_us_tax_resident' => 'bool',
            'address_geolocation_lat' => 'float',
            'address_geolocation_lng' => 'float',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'first_name', 'last_name', 'email', 'phone', 'locale',
                ...self::addressColumns(),
                'address_verification_status',
                'assigned_user_id',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'portal'
            && $this->brand_id === $panel->getTenant()?->getKey();
    }

    public function getTenants(Panel $panel): Collection
    {
        return Brand::query()->whereKey($this->brand_id)->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Brand && $tenant->getKey() === $this->brand_id;
    }
}
