<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Connectors that deliver by webhook rather than OAuth: where to post,
        // which events to post, and how the last attempt went.
        Schema::table('connectors', function (Blueprint $table) {
            // Encrypted by the model's cast: a webhook URL is a credential.
            $table->text('settings')->nullable()->after('refresh_token');
            $table->json('events')->nullable()->after('settings');
            $table->timestamp('last_delivered_at')->nullable()->after('connected_at');
            $table->string('last_error')->nullable()->after('last_delivered_at');
        });
    }

    public function down(): void
    {
        Schema::table('connectors', function (Blueprint $table) {
            $table->dropColumn(['settings', 'events', 'last_delivered_at', 'last_error']);
        });
    }
};
