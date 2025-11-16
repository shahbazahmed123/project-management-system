<?php

namespace App\Traits;

trait CommonQueryScopes
{
    /**
     * Scope a query to filter by status
     */
    public function scopeFilterByStatus($query, $status)
    {
        if ($status) {
            return $query->where('status', $status);
        }
        
        return $query;
    }

    /**
     * Scope a query to search by title
     */
    public function scopeSearchByTitle($query, $title)
    {
        if ($title) {
            return $query->where('title', 'LIKE', '%' . $title . '%');
        }
        
        return $query;
    }

    /**
     * Scope a query to filter by date range
     */
    public function scopeFilterByDateRange($query, $startDate = null, $endDate = null)
    {
        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }
        
        return $query;
    }

    /**
     * Scope a query to order by latest
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Scope a query to order by oldest
     */
    public function scopeOldest($query)
    {
        return $query->orderBy('created_at', 'asc');
    }
}
