<?php

namespace App\Models;

use App\Casts\NumericValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StockRequest extends Model
{
    public const ACTIONABLE_STATUSES = ['Menunggu Review', 'Pending'];
    public const RECEIVABLE_STATUSES = ['Disetujui', 'Sebagian Diterima'];
    public const CLOSED_STATUSES = ['Ditutup Sebagian', 'Dibatalkan'];

    public const KIND_MASTER = 'master';
    public const KIND_OTHER = 'other';

    protected $fillable = [
        'user_id',
        'item_id',
        'item_name',
        'request_kind',
        'item_size',
        'quantity',
        'quantity_in_primary',
        'received_quantity',
        'unit',
        'priority',
        'reason',
        'attachment_path',
        'status',
        'reviewed_by',
        'review_note',
        'approved_at',
        'completed_at',
        'closed_at',
        'closed_by',
        'close_note',
        'procurement_note_id',
        'promoted_at',
        'promoted_by',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
        'promoted_at' => 'datetime',
        'quantity' => NumericValue::class,
        'received_quantity' => NumericValue::class,
        'quantity_in_primary' => NumericValue::class,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function promotedBy()
    {
        return $this->belongsTo(User::class, 'promoted_by');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function requestHistories()
    {
        return $this->hasMany(RequestHistory::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function procurementNote()
    {
        return $this->belongsTo(ProcurementNote::class);
    }

    public function scopeOther($query)
    {
        return $query->where('request_kind', self::KIND_OTHER);
    }

    public function isOther(): bool
    {
        return $this->request_kind === self::KIND_OTHER;
    }

    public function isMaster(): bool
    {
        return ! $this->isOther();
    }

    public function displayName(): string
    {
        $name = $this->item?->name ?? $this->item_name ?? __('Barang');

        return $this->item_size ? $name.' ('.$this->item_size.')' : $name;
    }

    public function sizeLabel(): string
    {
        $size = $this->item?->size ?? $this->item_size;

        return filled($size) ? (string) $size : '—';
    }

    public function isActionable(): bool
    {
        return in_array($this->status, self::ACTIONABLE_STATUSES, true);
    }

    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true);
    }

    public function canReceive(): bool
    {
        return in_array($this->status, self::RECEIVABLE_STATUSES, true)
            && $this->received_quantity < $this->quantity;
    }

    public function canClose(): bool
    {
        return in_array($this->status, self::RECEIVABLE_STATUSES, true)
            && $this->received_quantity < $this->quantity;
    }

    public function remainingQuantity(): float
    {
        return max(0, (float) $this->quantity - (float) $this->received_quantity);
    }

    public function overReceivedQuantity(): float
    {
        return max(0, (float) $this->received_quantity - (float) $this->quantity);
    }

    /**
     * Tutup sisa request yang tidak akan dipenuhi lagi.
     * Aman dipanggil dari HR maupun Gudang — yang pertama menang,
     * pemanggil berikutnya mendapatkan false.
     *
     * @return array{success: bool, message: string, status: ?string}
     */
    public function closeRemaining(int $closingUserId, string $note): array
    {
        return DB::transaction(function () use ($closingUserId, $note) {
            $locked = self::lockForUpdate()->find($this->id);

            if (! $locked) {
                return [
                    'success' => false,
                    'message' => __('Request tidak ditemukan.'),
                    'status' => null,
                ];
            }

            if ($locked->isClosed()) {
                $closerName = $locked->closedBy?->name ?? '—';
                $closerTime = $locked->closed_at?->translatedFormat('d M Y, H:i') ?? '—';

                return [
                    'success' => false,
                    'message' => __('Request ini sudah ditutup oleh :name pada :time.', ['name' => $closerName, 'time' => $closerTime]),
                    'status' => null,
                ];
            }

            if (! $locked->canClose()) {
                return [
                    'success' => false,
                    'message' => __('Request ini sudah tidak bisa ditutup atau sudah diproses.'),
                    'status' => null,
                ];
            }

            if (trim($note) === '') {
                return [
                    'success' => false,
                    'message' => __('Alasan penutupan wajib diisi.'),
                    'status' => null,
                ];
            }

            $newStatus = $locked->received_quantity > 0 ? 'Ditutup Sebagian' : 'Dibatalkan';
            $remaining = $locked->remainingQuantity();
            $itemName = $locked->item?->name ?? $locked->item_name ?? 'Barang';

            $locked->update([
                'status' => $newStatus,
                'closed_at' => now(),
                'closed_by' => $closingUserId,
                'close_note' => $note,
            ]);

            $locked->requestHistories()->create([
                'user_id' => $closingUserId,
                'status' => $newStatus,
                'note' => 'Sisa ' . $remaining . ' ' . $locked->unit . ' ditutup — ' . $note,
            ]);

            AuditLog::create([
                'user_id' => $closingUserId,
                'action' => 'closed_request',
                'target_type' => StockRequest::class,
                'target_id' => $locked->id,
                'details' => 'Menutup sisa ' . $remaining . ' ' . $locked->unit . ' ' . $itemName . ' (' . $newStatus . '): ' . $note,
            ]);

            $locked->refresh();

            // Notify pihak terkait (pemohon jika HR yang menutup, atau semua HR aktif jika gudang yang menutup requestnya sendiri)
            $notifiable = $closingUserId === $locked->user_id
                ? User::where('role', 'hr')->where('is_active', true)->get()
                : $locked->user;

            if ($notifiable) {
                \Illuminate\Support\Facades\Notification::send($notifiable, new \App\Notifications\RequestClosedNotification($locked));
            }

            return [
                'success' => true,
                'message' => __('Sisa :remaining :unit ditutup. Status: :status', ['remaining' => $remaining, 'unit' => $locked->unit, 'status' => $newStatus]),
                'status' => $newStatus,
            ];
        });
    }
}
