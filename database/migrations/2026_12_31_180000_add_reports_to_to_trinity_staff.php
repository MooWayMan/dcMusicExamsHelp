<?php

// database/migrations/2026_12_31_180000_add_reports_to_to_trinity_staff.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who reports to whom, for the tree on the Trinity Team page. The first lines
 * come from Trinity's own charts (operations, March 2023; business
 * development, October 2024), the Sector Support team on its website, and the
 * business notes. Shared inboxes get a status of their own, as they are nobody.
 */
return new class extends Migration
{
    private const REPORTS_TO = [
        'Ron Griffith' => 'Archie Ilias',
        'Marc Givens' => 'Archie Ilias',
        'Georgina Morton' => 'Archie Ilias',
        'Toby Davies' => 'Archie Ilias',
        'Natalia Marengo' => 'Ron Griffith',
        'Jen Flatman' => 'Toby Davies',
        'Alistair Kennedy' => 'Toby Davies',
        'Natalie Christopher' => 'Kate Attard',
        'Kat Stapley Smith' => 'Kate Attard',
    ];

    private const INBOXES = ['Finance', 'Customer Support', 'Music Online Booking helpline'];

    public function up(): void
    {
        Schema::table('trinity_staff', function (Blueprint $table) {
            $table->foreignId('reports_to_id')->nullable()->constrained('trinity_staff')->nullOnDelete();
        });

        $ids = DB::table('trinity_staff')->pluck('id', 'name');

        foreach (self::REPORTS_TO as $name => $manager) {
            if (isset($ids[$name], $ids[$manager])) {
                DB::table('trinity_staff')->where('id', $ids[$name])->update(['reports_to_id' => $ids[$manager]]);
            }
        }

        DB::table('trinity_staff')->whereIn('name', self::INBOXES)->update(['status' => 'inbox']);
    }

    public function down(): void
    {
        DB::table('trinity_staff')->where('status', 'inbox')->update(['status' => 'current']);

        Schema::table('trinity_staff', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reports_to_id');
        });
    }
};
