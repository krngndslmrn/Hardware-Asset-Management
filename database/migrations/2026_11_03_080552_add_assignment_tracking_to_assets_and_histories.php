<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->date('assignment_date')->nullable();
        });

        Schema::table('asset_assignment_histories', function (Blueprint $table) {
            $table->string('previous_condition')->nullable();
            $table->string('condition')->nullable();
            $table->date('assignment_date')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        DB::table('assets')->where('condition', 'poor')->update(['condition' => 'damaged']);
        // The legacy "reserved" value has no supported equivalent and normalizes to "available".
        DB::table('assets')->where('status', 'reserved')->update([
            'status' => 'available',
            'assigned_to' => null,
            'department' => null,
        ]);
        DB::table('asset_assignment_histories')->where('status', 'reserved')->update(['status' => 'available']);
        DB::table('asset_assignment_histories')->where('previous_status', 'reserved')->update(['previous_status' => 'available']);
        DB::table('asset_assignment_histories')->where('condition', 'poor')->update(['condition' => 'damaged']);
        DB::table('asset_assignment_histories')->where('previous_condition', 'poor')->update(['previous_condition' => 'damaged']);

        foreach (DB::table('assets')->where('status', 'assigned')->get() as $asset) {
            $assignmentDate = substr($asset->updated_at ?? $asset->created_at ?? now()->toDateString(), 0, 10);

            DB::table('assets')->where('id', $asset->id)->update([
                'assignment_date' => $assignmentDate,
            ]);

            $hasMatchingAssignment = DB::table('asset_assignment_histories')
                ->where('asset_id', $asset->id)
                ->where('event', 'assigned')
                ->where('status', 'assigned')
                ->where('assigned_to', $asset->assigned_to)
                ->where('department', $asset->department)
                ->exists();

            if (! $hasMatchingAssignment) {
                DB::table('asset_assignment_histories')->insert([
                    'asset_id' => $asset->id,
                    'event' => 'assigned',
                    'status' => 'assigned',
                    'assigned_to' => $asset->assigned_to,
                    'department' => $asset->department,
                    'condition' => $asset->condition,
                    'assignment_date' => $assignmentDate,
                    'created_at' => $asset->updated_at ?? $asset->created_at ?? now(),
                    'updated_at' => $asset->updated_at ?? $asset->created_at ?? now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('assets')->where('condition', 'damaged')->update(['condition' => 'poor']);
        DB::table('assets')->where('status', 'retired')->update(['status' => 'available']);
        DB::table('asset_assignment_histories')->where('condition', 'damaged')->update(['condition' => 'poor']);
        DB::table('asset_assignment_histories')->where('previous_condition', 'damaged')->update(['previous_condition' => 'poor']);
        DB::table('asset_assignment_histories')->where('status', 'retired')->update(['status' => 'available']);
        DB::table('asset_assignment_histories')->where('previous_status', 'retired')->update(['previous_status' => 'available']);

        Schema::table('asset_assignment_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('performed_by');
            $table->dropColumn([
                'previous_condition',
                'condition',
                'assignment_date',
                'returned_at',
            ]);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('assignment_date');
        });
    }
};
