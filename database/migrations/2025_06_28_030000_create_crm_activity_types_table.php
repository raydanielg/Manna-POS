<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\CrmActivityType;

class CreateCrmActivityTypesTable extends Migration
{
    public function up()
    {
        Schema::create('crm_activity_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->string('name');
            $table->string('key')->nullable();
            $table->string('color')->default('#64748b');
            $table->string('icon')->default('📋');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
        });

        $defaults = [
            ['name' => 'Call',    'key' => 'call',    'color' => '#3b82f6', 'icon' => '📞'],
            ['name' => 'Email',   'key' => 'email',   'color' => '#6366f1', 'icon' => '✉️'],
            ['name' => 'Meeting', 'key' => 'meeting', 'color' => '#8b5cf6', 'icon' => '🤝'],
            ['name' => 'Note',    'key' => 'note',    'color' => '#64748b', 'icon' => '📝'],
            ['name' => 'Task',    'key' => 'task',    'color' => '#f59e0b', 'icon' => '✅'],
            ['name' => 'SMS',     'key' => 'sms',     'color' => '#10b981', 'icon' => '💬'],
            ['name' => 'Visit',   'key' => 'visit',   'color' => '#06b6d4', 'icon' => '🚶'],
        ];

        $userId = \App\Models\User::first()?->id;
        if ($userId) {
            foreach ($defaults as $d) {
                CrmActivityType::create(array_merge($d, ['created_by' => $userId]));
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('crm_activity_types');
    }
}
