<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('popups', function (Blueprint $table) {
            if (!Schema::hasColumn('popups', 'link_type')) {
                $table->string('link_type', 20)->default('')->after('link');
            }
        });

        // Normalise legacy popup links: no link by default, classify existing values.
        foreach (DB::table('popups')->get() as $popup) {
            $link = trim((string) ($popup->link ?? ''));
            $type = '';

            if ($link === '' || $link === '#') {
                $link = '';
            } elseif (str_starts_with($link, '/')) {
                $type = 'internal';
            } else {
                $type = 'custom';
            }

            DB::table('popups')->where('id', $popup->id)->update([
                'link' => $link,
                'link_type' => $type,
            ]);
        }
    }

    public function down()
    {
        Schema::table('popups', function (Blueprint $table) {
            if (Schema::hasColumn('popups', 'link_type')) {
                $table->dropColumn('link_type');
            }
        });
    }
};
