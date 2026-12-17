<?php

namespace App\Models;

use App\Enums\PurchaseReturnStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class PurchaseReturn extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'return_number',
        'debit_note_number',
        'purchase_order_id',
        'purchase_invoice_id',
        'supplier_id',
        'location_id',
        'return_date',
        'status',
        'reason',
        'notes',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'currency',
        'created_by',
        'submitted_by',
        'submitted_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => PurchaseReturnStatus::class,
            'return_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id', 'id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [PurchaseReturnStatus::Draft, PurchaseReturnStatus::Rejected], true);
    }

    /**
     * Separation of Duties:
     * - Super Admins can always approve.
     * - Non-Super-Admin creators cannot approve their own PO Return.
     * - Approver must hold purchase_returns.approve or purchase_orders.approve.
     */
    public function canBeApprovedBy(User $user): bool
    {
        if ((method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) || $user->hasPermission('*')) {
            return true;
        }

        if ($this->created_by !== null && (int) $this->created_by === (int) $user->id) {
            return false;
        }

        return $user->hasPermission('purchase_returns.approve')
            || $user->hasPermission('purchase_orders.approve');
    }

    /**
     * Generate sequential atomic RTV return number: RTV-YYYY-XXXX
     */
    public static function generateReturnNumber(): string
    {
        $year = date('Y');
        $prefix = "RTV-{$year}-";

        return DB::transaction(function () use ($prefix) {
            $latest = self::withTrashed()
                ->where('return_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $seq = 1;
            if ($latest && preg_match('/RTV-\d{4}-(\d+)/', $latest->return_number, $matches)) {
                $seq = ((int) $matches[1]) + 1;
            }

            return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate sequential atomic Debit Note number on Approval: DN-YYYY-XXXX
     */
    public static function generateDebitNoteNumber(): string
    {
        $year = date('Y');
        $prefix = "DN-{$year}-";

        return DB::transaction(function () use ($prefix) {
            $latest = self::withTrashed()
                ->whereNotNull('debit_note_number')
                ->where('debit_note_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $seq = 1;
            if ($latest && preg_match('/DN-\d{4}-(\d+)/', (string) $latest->debit_note_number, $matches)) {
                $seq = ((int) $matches[1]) + 1;
            }

            return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        });
    }
}
