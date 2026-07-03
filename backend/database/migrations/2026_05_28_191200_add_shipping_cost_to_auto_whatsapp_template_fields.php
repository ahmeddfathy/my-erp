<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('whatsapp_templates')
            ->where('message_type', 'auto')
            ->orderBy('id')
            ->get(['id', 'auto_fields'])
            ->each(function ($template) {
                $fields = json_decode((string) $template->auto_fields, true);
                if (!is_array($fields)) {
                    $fields = [];
                }

                if (!in_array('shipping_cost', $fields, true)) {
                    $insertAfter = array_search('discount_amount', $fields, true);
                    if ($insertAfter === false) {
                        $fields[] = 'shipping_cost';
                    } else {
                        array_splice($fields, $insertAfter + 1, 0, ['shipping_cost']);
                    }
                }

                DB::table('whatsapp_templates')
                    ->where('id', $template->id)
                    ->update([
                        'auto_fields' => json_encode(array_values($fields), JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
            });
    }

    public function down(): void
    {
        DB::table('whatsapp_templates')
            ->where('message_type', 'auto')
            ->orderBy('id')
            ->get(['id', 'auto_fields'])
            ->each(function ($template) {
                $fields = json_decode((string) $template->auto_fields, true);
                if (!is_array($fields)) {
                    return;
                }

                $fields = array_values(array_filter(
                    $fields,
                    fn ($field) => $field !== 'shipping_cost'
                ));

                DB::table('whatsapp_templates')
                    ->where('id', $template->id)
                    ->update([
                        'auto_fields' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
            });
    }
};
