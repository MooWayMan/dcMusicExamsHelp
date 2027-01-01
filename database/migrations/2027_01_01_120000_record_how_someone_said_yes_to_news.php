<?php

// database/migrations/2027_01_01_120000_record_how_someone_said_yes_to_news.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            // Set when they told Paul rather than ticking it themselves: EmailPreferences::TOLD_PAUL.
            $table->string('marketing_consent_how', 20)->nullable();
            // They stopped news themselves, so Paul can't switch it back on for them.
            $table->timestamp('news_stopped_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscribers', fn (Blueprint $table) => $table->dropColumn(['marketing_consent_how', 'news_stopped_at']));
    }
};
