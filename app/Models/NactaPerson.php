<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NactaPerson extends Model
{
    protected $table = 'nacta_persons';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'entry_date' => 'date',
        'exit_date' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->whereNull('exit_date');
    }

    
    public static function digits($cnic): string
    {
        return preg_replace('/\D+/', '', (string) $cnic);
    }

    /**
     * CNICs currently on the NACTA list, keyed by digits-only CNIC.
     * About 5k rows (exit_date IS NULL): one query per request, then O(1) lookups per record.
     *
     * @return array<string, array{name: string, father_name: ?string, entry_date: mixed}>
     */
    public static function activeMap(): array
{
    $map = [];
    foreach (static::query()->whereNull('exit_date')->toBase()->pluck('cnic') as $cnic) {
        $d = static::digits($cnic);
        if ($d !== '') {
            $map[$d] = true;
        }
    }

    return $map;
}

    public static function isActive($cnic, array $map): bool
    {
        $d = static::digits($cnic);

        return $d !== '' && isset($map[$d]);
    }
}
