<?php

// database/migrations/2026_12_31_200000_create_group_emails.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            // On the exam updates list since. Marketing has marketing_consent_at.
            $table->timestamp('service_updates_at')->nullable();
            // Asked to stop exam updates. Kept apart, so opening an account later can't undo it.
            $table->timestamp('service_opted_out_at')->nullable();
            // The address doesn't work: never emailed until Paul allows it again.
            $table->timestamp('bounced_at')->nullable();
        });

        Schema::create('email_lists', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('email_list_subscriber', function (Blueprint $table) {
            $table->foreignId('email_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->primary(['email_list_id', 'subscriber_id']);
        });

        Schema::create('group_emails', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 200)->default('');
            $table->string('preview_text', 200)->default('');
            $table->string('stream', 20); // Audience::STREAMS
            $table->jsonb('audience');
            $table->jsonb('design');
            $table->jsonb('blocks');
            $table->string('template_name', 100)->nullable(); // set = a template, never sent
            $table->string('status', 20)->default('draft'); // GroupEmail::STATUSES
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('group_email_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_email_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('status', 20)->default('waiting'); // GroupEmailRecipient::STATUSES
            $table->string('reason')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['group_email_id', 'email']);
            $table->index(['group_email_id', 'status']);
        });

        Schema::create('email_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('mime', 50);
            $table->text('data'); // base64: the app's own disk is wiped on every deploy
            $table->timestamps();
        });

        $this->fillExamUpdatesList();
    }

    /**
     * The exam updates list is the people HubSpot's "Service/admin updates"
     * list held: account holders and commission scheme members, never admins.
     */
    private function fillExamUpdatesList(): void
    {
        $people = DB::table('users')
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'admin'))
            ->get(['name', 'email', 'role'])
            ->concat(DB::table('commission_members')->get(['name', 'email'])->each(fn ($m) => $m->role = 'teacher'));

        foreach ($people as $person) {
            $existing = DB::table('subscribers')->whereRaw('lower(email) = ?', [mb_strtolower($person->email)])->first();

            if ($existing) {
                DB::table('subscribers')->where('id', $existing->id)->update(['service_updates_at' => now()]);

                continue;
            }

            DB::table('subscribers')->insert([
                'name' => $person->name,
                'email' => mb_strtolower($person->email),
                'role' => in_array($person->role, ['teacher', 'parent'], true) ? $person->role : null,
                'source' => 'account_registration',
                'subscribed_at' => now(),
                'service_updates_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_images');
        Schema::dropIfExists('group_email_recipients');
        Schema::dropIfExists('group_emails');
        Schema::dropIfExists('email_list_subscriber');
        Schema::dropIfExists('email_lists');
        Schema::table('subscribers', fn (Blueprint $table) => $table->dropColumn(['service_updates_at', 'service_opted_out_at', 'bounced_at']));
    }
};
