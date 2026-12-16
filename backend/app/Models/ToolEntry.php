<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ToolEntry extends Model
{
    protected $fillable = ['tool_slug', 'title', 'data', 'search_keys', 'source_url', 'verified_at', 'is_active', 'sort_order', 'updated_by'];

    protected function casts(): array
    {
        return ['data' => 'array', 'search_keys' => 'array', 'verified_at' => 'date', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'data' => $this->data ?? [],
            'source_url' => $this->source_url,
            'verified_at' => $this->verified_at?->toDateString(),
        ];
    }
}
