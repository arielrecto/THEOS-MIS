<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\PublicFile;

class PaymentAccount extends Model
{
    use HasFactory;


    protected $fillable = [
        'account_name',
        'account_number',
        'provider',
        'qr_image_path'
    ];

    /**
     * Public URL of the uploaded QR image (stored on the "public" disk), or null when none.
     * Every page that shows the QR code uses this, so the path → URL rule lives in one place.
     */
    public function getQrImageUrlAttribute(): ?string
    {
        return PublicFile::url($this->qr_image_path);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
