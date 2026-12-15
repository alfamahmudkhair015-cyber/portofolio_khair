<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    /**
     * 'is_read' SENGAJA tidak ada di fillable agar pengunjung tidak bisa
     * memanipulasi status baca pesan lewat request HTTP.
     */
    protected $fillable = ['sender_name', 'sender_email', 'subject', 'body'];

    protected $casts = [
        'is_read' => 'boolean',
    ];
}
