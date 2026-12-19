<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The company profile module is retired: its public template was
     * replaced by the About CMS page, and the About timeline block
     * already carries the verified milestones. Remove the table, the
     * orphaned polymorphic rows that would 500 morphTo once the model
     * is gone, and the six company_profile permissions.
     */
    public function up(): void
    {
        $type = 'App\\Models\\CompanyProfile';

        // content_reviews references content_revisions with restrict on
        // delete, so reviews go first — same order as the
        // GovernanceContent orphan cleanup.
        if (Schema::hasTable('content_reviews')) {
            DB::table('content_reviews')->where('reviewable_type', $type)->delete();
        }

        if (Schema::hasTable('content_revisions')) {
            DB::table('content_revisions')->where('revisionable_type', $type)->delete();
        }

        if (Schema::hasTable('publication_events')) {
            DB::table('publication_events')->where('eventable_type', $type)->delete();
        }

        if (Schema::hasTable('media_references')) {
            DB::table('media_references')->where('referenceable_type', $type)->delete();
        }

        if (Schema::hasTable('permissions')) {
            $permissionIds = DB::table('permissions')
                ->where('guard_name', 'web')
                ->where('name', 'like', 'company_profile.%')
                ->pluck('id');

            if ($permissionIds->isNotEmpty()) {
                if (Schema::hasTable('role_has_permissions')) {
                    DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
                }

                if (Schema::hasTable('model_has_permissions')) {
                    DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
                }

                DB::table('permissions')->whereIn('id', $permissionIds)->delete();
            }
        }

        Schema::dropIfExists('company_profiles');
    }

    /**
     * Not reversible by design: the profile row and its revision
     * history are deleted above and cannot be restored. Recreating an
     * empty table would only invite a second, divergent record.
     */
    public function down(): void
    {
        //
    }
};
