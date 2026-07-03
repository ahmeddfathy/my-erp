<?php

namespace App\Modules\OrdersOperations\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class OrderAuditLog extends Model
{
    protected $table = 'order_audit_logs';

    protected $fillable = [
        'order_id',
        'action',
        'changed_by',
        'old_values',
        'new_values',
        'description',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the order
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the user who made the change
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Log an action
     */
    public static function logAction(
        int $orderId,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): self {
        return self::create([
            'order_id' => $orderId,
            'action' => $action,
            'changed_by' => auth()->id(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description,
        ]);
    }

    /**
     * Get action label in Arabic
     */
    public function getActionLabelAttribute(): string
    {
        $labels = [
            'created' => 'تم إنشاء الطلب',
            'updated' => 'تم تحديث الطلب',
            'status_changed' => 'تم تغيير الحالة',
            'item_added' => 'تم إضافة منتج',
            'item_removed' => 'تم حذف منتج',
            'assigned' => 'تم تعيين الطلب',
            'note_added' => 'تم إضافة ملاحظة',
            'discount_applied' => 'تم تطبيق خصم',
        ];

        return $labels[$this->action] ?? $this->action;
    }

    /**
     * Get user name
     */
    public function getUserNameAttribute(): string
    {
        return $this->user?->name ?? 'نظام';
    }
}
