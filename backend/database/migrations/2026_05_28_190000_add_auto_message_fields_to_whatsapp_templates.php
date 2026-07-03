<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_templates', function (Blueprint $table) {
            if (!Schema::hasColumn('whatsapp_templates', 'message_type')) {
                $table->string('message_type', 20)->default('manual')->after('body');
            }

            if (!Schema::hasColumn('whatsapp_templates', 'auto_fields')) {
                $table->json('auto_fields')->nullable()->after('variables');
            }
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_templates', function (Blueprint $table) {
            if (Schema::hasColumn('whatsapp_templates', 'auto_fields')) {
                $table->dropColumn('auto_fields');
            }

            if (Schema::hasColumn('whatsapp_templates', 'message_type')) {
                $table->dropColumn('message_type');
            }
        });
    }
};
