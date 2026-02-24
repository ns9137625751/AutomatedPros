<?php

namespace App\Traits;

trait CommonQueryScopes
{
    public function scopeFilterByDate($query, $date)
    {
        if ($date) {
            return $query->whereDate('date', $date);
        }
        
        return $query;
    }

    public function scopeSearchByTitle($query, $search)
    {
        if ($search) {
            return $query->where('title', 'like', "%{$search}%");
        }
        
        return $query;
    }
}
