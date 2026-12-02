<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('settings')->where('group', 'seo')->where('key', 'capi_token')->first();

        if (! $row) {
            return;
        }

        $plain = json_decode((string) $row->value, true);

        if (! is_string($plain) || $plain === '' || str_starts_with($plain, 'encrypted:')) {
            return;
        }

        DB::table('settings')->where('id', $row->id)->update([
            'value' => json_encode('encrypted:'.Crypt::encryptString($plain)),
        ]);
        Cache::forget('settings.seo');
    }

    public function down(): void
    {
        //
    }
};
