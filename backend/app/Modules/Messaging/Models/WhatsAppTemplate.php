<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppTemplate extends Model
{
    use HasFactory;

    protected static function newFactory(): \Database\Factories\WhatsAppTemplateFactory
    {
        return \Database\Factories\WhatsAppTemplateFactory::new();
    }

    protected $table = 'whatsapp_templates';
    protected $fillable = [
        'category_id', 'name', 'body', 'message_type', 'variables', 'auto_fields',
        'sort_order', 'is_active', 'created_by',
    ];

    protected $casts = [
        'variables' => 'array',
        'auto_fields' => 'array',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(WhatsAppTemplateCategory::class, 'category_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Render template with order data.
     */
    public function render(array $data): string
    {
        $message = $this->body;
        foreach ($data as $key => $value) {
            $message = str_replace('{{' . $key . '}}', $value ?? '', $message);
        }
        return $message;
    }
}
