<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barangay extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'address',
        'max_puroks',
        'purok_names',
        'status',
    ];

    protected $casts = [
        'max_puroks' => 'integer',
        'purok_names' => 'array',
    ];

    /**
     * Returns configured puroks (defaults to Purok 1, Purok 2, Purok 3).
     *
     * @return array<int, string>
     */
    public function getConfiguredPuroks(): array
    {
        $max = max(1, min(20, (int) ($this->max_puroks ?? 3)));
        $customNames = is_array($this->purok_names) ?$this->purok_names : [];

        $puroks = [];
        for ($i = 1; $i <= $max; $i++) {
            $label = trim((string) ($customNames[$i] ?? $customNames[(string) $i] ?? "Purok {$i}"));
            $puroks[$i] =$label !== '' ? $label : "Purok {$i}";
        }

        return $puroks;
    }

    /**
     * Formats full address when a Purok is selected.
     */
    public function formatPurokAddress(string $purokLabel): string
    {
        $parts = array_filter([
            trim($purokLabel),
            trim((string) $this->name),
            trim((string) $this->address),
        ]);

        return implode(', ', $parts);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function households(): HasMany
    {
        return $this->hasMany(Household::class);
    }
}