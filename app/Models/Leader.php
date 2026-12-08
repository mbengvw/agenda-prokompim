<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Leader extends Model
{
    public const MAIN_MAX_LEVEL = 4;

    protected $fillable = [
        'name',
        'position',
        'short_name',
        'hierarchy_level',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function isMainLeader(): bool
    {
        return (int) ($this->hierarchy_level ?? 99) <= self::MAIN_MAX_LEVEL;
    }

    /**
     * Label jabatan untuk kartu pilihan pimpinan.
     */
    public function displayTitle(): string
    {
        $position = Str::lower(trim((string) $this->position));

        return match (true) {
            str_contains($position, 'pkk') => 'Ketua TP PKK',
            str_contains($position, 'wakil') || str_contains($position, 'wabup') => 'Wakil Bupati',
            str_contains($position, 'sekda') || str_contains($position, 'sekretaris daerah') => 'Sekda',
            str_contains($position, 'bupati') => 'Bupati',
            default => Str::title($position),
        };
    }

    /**
     * Label jabatan yang dipakai pada judul/signature WhatsApp dan PDF.
     */
    public function agendaTitle(): string
    {
        $position = Str::lower(trim((string) $this->position));

        return match (true) {
            str_contains($position, 'pkk') => 'Ketua TP PKK',
            str_contains($position, 'wakil') || str_contains($position, 'wabup') => 'Wabup',
            str_contains($position, 'sekda') || str_contains($position, 'sekretaris daerah') => 'Sekda',
            str_contains($position, 'bupati') => 'Bupati',
            default => Str::title($position),
        };
    }

    /**
     * Foto pimpinan untuk kartu pilihan. Null berarti memakai ikon fallback.
     */
    public function photoPath(): ?string
    {
        $position = Str::lower(trim((string) $this->position));

        $known = match (true) {
            str_contains($position, 'pkk') => null,
            str_contains($position, 'wakil') || str_contains($position, 'wabup') => 'images/wabup.jpeg',
            str_contains($position, 'sekda') || str_contains($position, 'sekretaris daerah') => 'images/sekda.jpeg',
            str_contains($position, 'bupati') => 'images/bupati.jpeg',
            default => null,
        };

        if ($known !== null) {
            return $known;
        }

        $candidate = 'images/'.Str::slug($position).'.jpeg';

        return is_file(public_path($candidate)) ? $candidate : null;
    }
}
