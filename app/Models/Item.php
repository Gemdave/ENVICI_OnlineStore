<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $fillable = ['name', 'description', 'base_price_cents', 'hidden_from_customers', 'hidden_from_employees'];

    // The base price must never leak into serialised output.
    protected $hidden = ['base_price_cents'];

    // Attribute type conversions.
    protected function casts(): array
    {
        return ['hidden_from_customers' => 'boolean', 'hidden_from_employees' => 'boolean'];
    }

    // Items customers may browse and order.
    public function scopeVisibleToCustomers(Builder $query): Builder
    {
        return $query->where('hidden_from_customers', false);
    }

    // Items shown on the employee price list.
    public function scopeVisibleToEmployees(Builder $query): Builder
    {
        return $query->where('hidden_from_employees', false);
    }

    // Items an admin has linked as replacements for this one.
    public function substitutes(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_substitutes', 'item_id', 'substitute_item_id');
    }

    // Every price change, newest first.
    public function priceHistory(): HasMany
    {
        return $this->hasMany(ItemPriceHistory::class)->latest('id');
    }

    // True when the item is hidden from customers, employees or both.
    public function isHidden(): bool
    {
        return $this->hidden_from_customers || $this->hidden_from_employees;
    }
}
