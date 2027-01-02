<?php

// database/migrations/2027_01_02_170000_add_recordings_to_success_stories.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Where to hear a musician, beside the YouTube video a card could already have. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('success_stories', function (Blueprint $table) {
            $table->string('recording', 150)->nullable(); // what you will hear, in a few words
            $table->string('spotify_url', 300)->nullable();
            $table->string('apple_url', 300)->nullable();
            $table->string('amazon_url', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('success_stories', function (Blueprint $table) {
            $table->dropColumn(['recording', 'spotify_url', 'apple_url', 'amazon_url']);
        });
    }
};
