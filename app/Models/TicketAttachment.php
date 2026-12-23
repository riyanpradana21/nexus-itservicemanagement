<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAttachment extends Model
{
    public const STAGES = [
        'INITIAL' => 'Lampiran Awal',
        'BEFORE' => 'Foto Sebelum (Before)',
        'DURING' => 'Foto Proses (During)',
        'AFTER' => 'Foto Sesudah (After)',
        'OTHER' => 'Lainnya',
    ];

    protected $fillable = [
        'ticket_id', 'uploaded_by', 'uploader_name', 'stage',
        'visibility', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes',
    ];

    public function ticket(): BelongsTo { return $this->belongsTo(Ticket::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function isPublic(): bool
    {
        return $this->visibility === 'PUBLIC';
    }
}
