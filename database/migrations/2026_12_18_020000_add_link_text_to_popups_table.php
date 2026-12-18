<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('popups', function (Blueprint $table) {
            if (!Schema::hasColumn('popups', 'link_text')) {
                $table->string('link_text', 100)->default('')->after('link_type');
            }
        });
    }

    public function down()
    {
        Schema::table('popups', function (Blueprint $table) {
            if (Schema::hasColumn('popups', 'link_text')) {
                $table->dropColumn('link_text');
            }
        });
    }
};
