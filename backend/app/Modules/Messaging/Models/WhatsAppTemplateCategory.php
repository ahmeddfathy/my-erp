<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppTemplateCategory extends Model
{
    use HasFactory;

    protected static function newFactory(): \Database\Factories\WhatsAppTemplateCategoryFactory
    {
        return \Database\Factories\WhatsAppTemplateCategoryFactory::new();
    }

    protected $table = 'whatsapp_template_categories';
    protected $fillable = ['name', 'sort_order', 'is_active', 'created_by'];

    protected $casts = ['is_active' => 'boolean'];

    public function templates()
    {
        return $this->hasMany(WhatsAppTemplate::class, 'category_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
