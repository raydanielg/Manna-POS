<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReceiptFieldsToUsersAndCustomersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'business_slogan')) {
                $table->string('business_slogan')->nullable()->after('business_name');
            }
            if (!Schema::hasColumn('users', 'business_box')) {
                $table->string('business_box')->nullable()->after('business_address');
            }
            if (!Schema::hasColumn('users', 'business_fax')) {
                $table->string('business_fax')->nullable()->after('phone');
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'tin')) {
                $table->string('tin')->nullable()->after('name');
            }
            if (!Schema::hasColumn('customers', 'box_number')) {
                $table->string('box_number')->nullable()->after('address');
            }
            if (!Schema::hasColumn('customers', 'fax')) {
                $table->string('fax')->nullable()->after('phone');
            }
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'business_slogan')) $table->dropColumn('business_slogan');
            if (Schema::hasColumn('users', 'business_box')) $table->dropColumn('business_box');
            if (Schema::hasColumn('users', 'business_fax')) $table->dropColumn('business_fax');
        });

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'tin')) $table->dropColumn('tin');
            if (Schema::hasColumn('customers', 'box_number')) $table->dropColumn('box_number');
            if (Schema::hasColumn('customers', 'fax')) $table->dropColumn('fax');
        });
    }
}
