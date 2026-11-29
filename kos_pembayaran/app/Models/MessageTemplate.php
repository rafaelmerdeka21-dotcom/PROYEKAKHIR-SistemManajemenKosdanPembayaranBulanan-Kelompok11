<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'type',
        'body',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public static function getDefaultTemplates(): array
    {
        return [
            'new_invoice' => "Halo {nama_penghuni},\n\nBerikut rincian tagihan kos untuk kamar {kamar} periode {periode}:\n\n{rincian}\nTotal Tagihan: {total}\nJatuh Tempo: {jatuh_tempo}\n\nPembayaran dapat ditransfer ke:\n{rekening_tujuan}\n\nTerima kasih.",
            'due_reminder' => "Halo {nama_penghuni},\n\nPengingat pembayaran kos kamar {kamar} periode {periode} jatuh tempo pada {jatuh_tempo}.\n\nRincian:\n{rincian}\nTotal: {total}\nRekening tujuan:\n{rekening_tujuan}\n\nMohon konfirmasi jika sudah melakukan transfer. Terima kasih.",
            'overdue_reminder' => "Halo {nama_penghuni},\n\nTagihan kos kamar {kamar} periode {periode} sebesar {total} telah melewati jatuh tempo ({jatuh_tempo}).\n\nRincian:\n{rincian}\nMohon segera melakukan pembayaran ke:\n{rekening_tujuan}\n\nJika ada kendala, silakan hubungi kami. Terima kasih.",
            'payment_confirmation' => "Halo {nama_penghuni},\n\nPembayaran kos kamar {kamar} periode {periode} sebesar {nominal_dibayar} pada {tanggal_pembayaran} telah kami terima dan dikonfirmasi.\n\nSisa tagihan: {sisa_tagihan}\nStatus tagihan: {status_tagihan}\nTerima kasih!",
        ];
    }
}
