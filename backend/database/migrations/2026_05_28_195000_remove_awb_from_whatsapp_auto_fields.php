<?php

use App\Modules\Messaging\Models\WhatsAppTemplate;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        WhatsAppTemplate::query()
            ->where('message_type', 'auto')
            ->get()
            ->each(function (WhatsAppTemplate $template) {
                $fields = array_values(array_filter(
                    $template->auto_fields ?? [],
                    fn ($field) => $field !== 'awb_number'
                ));

                $template->forceFill(['auto_fields' => $fields])->save();
            });
    }

    public function down(): void
    {
        // Intentionally no-op: removed field selections should not be restored automatically.
    }
};
