<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fumigation changes in one file (every step is guarded, safe where parts already exist):
 * 1. Exposure Alert result + approval columns on fumigation_work_orders
 * 2. Approval module "Fumigation Exposure Alert"
 * 3. Inspection date / time, completed by / at, re-fumigation parent / root
 * 4. fumigation_requests table (RM QC rows + custom requests), filled from the existing RM QC rows
 * 5. fumigation_work_orders: reference_type / reference_id replaced by fumigation_request_id (FK)
 */
return new class extends Migration
{
    private const WORK_ORDER_MODEL = 'App\\Models\\Fumigation\\FumigationWorkOrder';
    private const RM_QC_ITEM_MODEL = 'App\\Models\\Production\\JobOrder\\JobOrderRawMaterialQcItem';

    public function up(): void
    {
        $this->addWorkOrderColumns();
        $this->addExposureApprovalModule();
        $this->createFumigationRequests();
        $this->linkWorkOrdersToRequests();
    }

    /* ---------------- 1 + 3: work order columns ---------------- */

    private function addWorkOrderColumns(): void
    {
        $has = fn (string $column) => Schema::hasColumn('fumigation_work_orders', $column);

        // Exposure Alert result: success / un-success (insect / suggestion / remarks for un-success)
        Schema::table('fumigation_work_orders', function (Blueprint $table) use ($has) {
            if (!$has('exposure_result')) {
                $table->string('exposure_result', 20)->nullable()->after('completion_dosage');
            }
            if (!$has('insect_found')) {
                $table->boolean('insect_found')->nullable()->after('exposure_result');
            }
            if (!$has('exposure_suggestion')) {
                $table->string('exposure_suggestion', 50)->nullable()->after('insect_found');
            }
            if (!$has('exposure_remarks')) {
                $table->text('exposure_remarks')->nullable()->after('exposure_suggestion');
            }
            // Approval of an un-success result: pending / approved / reverted / rejected
            if (!$has('exposure_approval_status')) {
                $table->string('exposure_approval_status', 20)->nullable()->after('exposure_remarks')->index();
            }
            if (!$has('exposure_result_by')) {
                $table->unsignedBigInteger('exposure_result_by')->nullable()->after('exposure_approval_status');
            }
            if (!$has('exposure_result_at')) {
                $table->timestamp('exposure_result_at')->nullable()->after('exposure_result_by');
            }
            if (!$has('exposure_approved_by')) {
                $table->unsignedBigInteger('exposure_approved_by')->nullable()->after('exposure_result_at');
            }
            if (!$has('exposure_approved_at')) {
                $table->timestamp('exposure_approved_at')->nullable()->after('exposure_approved_by');
            }
        });

        Schema::table('fumigation_work_orders', function (Blueprint $table) use ($has) {
            // Approval module flag: 0 = reverted, changes needed before re-approval
            if (!$has('am_change_made')) {
                $table->boolean('am_change_made')->default(1)->after('exposure_approval_status');
            }
            // When the final inspection was actually done
            if (!$has('inspection_date')) {
                $table->date('inspection_date')->nullable()->after('exposure_result');
            }
            if (!$has('inspection_time')) {
                $table->time('inspection_time')->nullable()->after('inspection_date');
            }
            // Who marked the work order Completed, and when
            if (!$has('completed_by')) {
                $table->unsignedBigInteger('completed_by')->nullable()->after('completion_dosage');
            }
            if (!$has('completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('completed_by');
            }
            // Re-fumigation chain: parent = work order whose un-success result was approved, root = first of the chain
            if (!$has('parent_work_order_id')) {
                $table->unsignedBigInteger('parent_work_order_id')->nullable()->after('company_id')->index();
            }
            if (!$has('root_work_order_id')) {
                $table->unsignedBigInteger('root_work_order_id')->nullable()->after('parent_work_order_id')->index();
            }
        });
    }

    /* ---------------- 2: approval module ---------------- */

    private function addExposureApprovalModule(): void
    {
        // Used by <x-approval-status>; approvers come from the permission, not module roles
        if (DB::table('approval_modules')->where('model_class', self::WORK_ORDER_MODEL)->exists()) {
            return;
        }

        DB::table('approval_modules')->insert([
            'name' => 'Fumigation Exposure Alert',
            'slug' => 'fumigation-exposure-alert',
            'approval_column' => 'exposure_approval_status',
            'model_class' => self::WORK_ORDER_MODEL,
            'requires_sequential_approval' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /* ---------------- 4: fumigation requests ---------------- */

    private function createFumigationRequests(): void
    {
        // What has to be fumigated: a model + id (e.g. an RM QC row, details come from it) or a custom request
        if (!Schema::hasTable('fumigation_requests')) {
            Schema::create('fumigation_requests', function (Blueprint $table) {
                // InnoDB: needed for the work order foreign key (server default may be MyISAM)
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                // Custom request number / date
                $table->string('request_no', 50)->nullable()->unique();
                $table->date('request_date')->nullable();

                // Source record (null for a custom request); 150 keeps the unique index within key limits
                $table->string('reference_type', 150)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();

                // Custom request only
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->decimal('quantity', 15, 2)->nullable();
                $table->unsignedBigInteger('company_location_id')->nullable()->index();
                $table->unsignedBigInteger('arrival_location_id')->nullable();
                // Gala
                $table->unsignedBigInteger('arrival_sub_location_id')->nullable();
                $table->text('remarks')->nullable();

                // Decision "No": fumigation will not be done
                $table->string('fumigation_decision', 20)->nullable()->index();
                $table->unsignedBigInteger('fumigation_decided_by')->nullable();
                $table->timestamp('fumigation_decided_at')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                // One request per source record
                $table->unique(['reference_type', 'reference_id']);
            });
        }

        // Every existing RM QC row becomes a request (model + id only), with its "No" decision
        DB::statement("
            INSERT INTO fumigation_requests
                (company_id, reference_type, reference_id, fumigation_decision, fumigation_decided_by, fumigation_decided_at, created_at, updated_at)
            SELECT qc.company_id, ?, item.id, item.fumigation_decision, item.fumigation_decided_by, item.fumigation_decided_at,
                   COALESCE(item.created_at, NOW()), NOW()
            FROM job_order_raw_material_qc_items item
            LEFT JOIN job_order_raw_material_qcs qc ON qc.id = item.job_order_rm_qc_id
            WHERE NOT EXISTS (
                SELECT 1 FROM fumigation_requests fr WHERE fr.reference_type = ? AND fr.reference_id = item.id
            )
            ORDER BY item.job_order_rm_qc_id, item.id
        ", [self::RM_QC_ITEM_MODEL, self::RM_QC_ITEM_MODEL]);
    }

    /* ---------------- 5: work order -> request ---------------- */

    private function linkWorkOrdersToRequests(): void
    {
        if (!Schema::hasColumn('fumigation_work_orders', 'fumigation_request_id')) {
            Schema::table('fumigation_work_orders', function (Blueprint $table) {
                $table->unsignedBigInteger('fumigation_request_id')->nullable()->after('id');
            });
        }

        if (Schema::hasColumn('fumigation_work_orders', 'reference_id')) {
            // Work orders whose source row no longer exists still get a request
            DB::statement("
                INSERT INTO fumigation_requests (company_id, reference_type, reference_id, created_at, updated_at)
                SELECT MIN(wo.company_id), wo.reference_type, wo.reference_id, NOW(), NOW()
                FROM fumigation_work_orders wo
                WHERE NOT EXISTS (
                    SELECT 1 FROM fumigation_requests fr
                    WHERE fr.reference_type = wo.reference_type AND fr.reference_id = wo.reference_id
                )
                GROUP BY wo.reference_type, wo.reference_id
            ");

            // Every work order (re-fumigations too) points to the request of its old reference
            DB::statement("
                UPDATE fumigation_work_orders wo
                JOIN fumigation_requests fr
                    ON fr.reference_type = wo.reference_type AND fr.reference_id = wo.reference_id
                SET wo.fumigation_request_id = fr.id
                WHERE wo.fumigation_request_id IS NULL
            ");

            $index = DB::select("SHOW INDEX FROM fumigation_work_orders WHERE Key_name = 'fumigation_work_orders_reference_type_reference_id_index'");
            Schema::table('fumigation_work_orders', function (Blueprint $table) use ($index) {
                if (!empty($index)) {
                    $table->dropIndex(['reference_type', 'reference_id']);
                }
                $table->dropColumn(['reference_type', 'reference_id']);
            });
        }

        $foreign = DB::select("
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fumigation_work_orders'
              AND CONSTRAINT_NAME = 'fumigation_work_orders_fumigation_request_id_foreign'
        ");
        if (empty($foreign)) {
            Schema::table('fumigation_work_orders', function (Blueprint $table) {
                $table->foreign('fumigation_request_id')->references('id')->on('fumigation_requests');
            });
        }
    }

    public function down(): void
    {
        // Back to reference_type / reference_id
        if (!Schema::hasColumn('fumigation_work_orders', 'reference_id')) {
            Schema::table('fumigation_work_orders', function (Blueprint $table) {
                $table->string('reference_type')->nullable()->after('id');
                $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');
            });
        }

        if (Schema::hasColumn('fumigation_work_orders', 'fumigation_request_id')) {
            DB::statement("
                UPDATE fumigation_work_orders wo
                JOIN fumigation_requests fr ON fr.id = wo.fumigation_request_id
                SET wo.reference_type = fr.reference_type, wo.reference_id = fr.reference_id
            ");

            Schema::table('fumigation_work_orders', function (Blueprint $table) {
                $table->dropForeign(['fumigation_request_id']);
                $table->dropColumn('fumigation_request_id');
                $table->index(['reference_type', 'reference_id']);
            });
        }

        Schema::dropIfExists('fumigation_requests');

        DB::table('approval_modules')->where('model_class', self::WORK_ORDER_MODEL)->delete();

        Schema::table('fumigation_work_orders', function (Blueprint $table) {
            $table->dropIndex(['exposure_approval_status']);
            $table->dropIndex(['parent_work_order_id']);
            $table->dropIndex(['root_work_order_id']);
            $table->dropColumn([
                'exposure_result',
                'insect_found',
                'exposure_suggestion',
                'exposure_remarks',
                'exposure_approval_status',
                'am_change_made',
                'exposure_result_by',
                'exposure_result_at',
                'exposure_approved_by',
                'exposure_approved_at',
                'inspection_date',
                'inspection_time',
                'completed_by',
                'completed_at',
                'parent_work_order_id',
                'root_work_order_id',
            ]);
        });
    }
};
