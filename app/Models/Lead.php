<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\Concerns\HasCustomFields;
use App\Concerns\HasInlineAddress;
use App\Concerns\PolymorphicSubject;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BelongsToBrand, HasCustomFields, HasFactory, HasInlineAddress, LogsActivity, PolymorphicSubject, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'assigned_user_id',
        'team_id',
        'status',
        'address_line_1',
        'address_line_2',
        'city',
        'state_or_region',
        'state_or_region_code',
        'postal_code',
        'country_code',
        'subdivision_code',
        'address_verification_status',
        'address_verified_at',
        'address_verified_via_document_id',
        'address_verified_by_user_id',
        'address_normalized_json',
        'address_geolocation_lat',
        'address_geolocation_lng',
        'tax_residence_country_codes_json',
        'is_us_tax_resident',
    ];

    protected function casts(): array
    {
        return [
            'address_verified_at' => 'datetime',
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
                'first_name', 'last_name', 'email', 'phone', 'status',
                ...self::addressColumns(),
                'address_verification_status',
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

    public function attributions(): HasMany
    {
        return $this->hasMany(LeadAttribution::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }
}
