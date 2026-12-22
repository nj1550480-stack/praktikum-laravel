<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany; // <-- Tambahkan ini di atas
use Illuminate\Database\Eloquent\Relations\HasOne;    // <-- Tambahkan ini di atas
 
class Sekolah extends Model
{
    protected $fillable = [
        'npsn', 'nama', 'jenjang', 'status', 'alamat',
        'kecamatan', 'telepon', 'latitude', 'longitude',
    ];
 
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
 
    // --- Tambahkan relasi ini di dalam class ---
    public function profil(): HasOne
    {
        return $this->hasOne(ProfilSekolah::class);
    }
 
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}