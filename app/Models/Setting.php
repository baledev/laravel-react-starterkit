<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One value of the general settings. Read and written through App\Support\GeneralSettings.
 *
 * @property string $key
 * @property string|null $value
 */
#[Unguarded]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';
}
