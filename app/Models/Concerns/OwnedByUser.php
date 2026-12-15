<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aturan kepemilikan data: Admin melihat semua, Sales hanya miliknya.
 * Dipakai oleh model yang memiliki kolom assigned_sales_id.
 */
trait OwnedByUser
{
    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where($query->getModel()->getTable().'.assigned_sales_id', $user->id);
    }

    /**
     * Alias historis dari ownedBy().
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $this->scopeOwnedBy($query, $user);
    }

    public function isOwnedBy(User $user): bool
    {
        return $user->isAdmin() || $this->assigned_sales_id === $user->id;
    }
}
