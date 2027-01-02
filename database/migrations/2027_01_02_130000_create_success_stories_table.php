<?php

// database/migrations/2027_01_02_130000_create_success_stories_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('success_stories', function (Blueprint $table) {
            $table->id();
            $table->string('section', 30); // SuccessStory::SECTIONS
            $table->string('name', 100);
            $table->string('letters', 30)->nullable(); // SuccessStory::LETTERS, musicians only
            $table->string('subtitle', 100); // the instrument, or the exam for a Trinity story
            $table->text('detail');
            $table->string('link', 500);
            $table->string('link_text', 60)->nullable();
            $table->string('proof_url', 500)->nullable(); // where the letters were seen; never public
            $table->string('youtube_id', 20)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_hidden')->default(false);
            $table->date('checked_on');
            $table->timestamps();
            $table->unique(['section', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('success_stories');
    }
};
