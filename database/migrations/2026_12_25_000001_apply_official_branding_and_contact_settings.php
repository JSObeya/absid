<?php

use App\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $officialSettings = [
            ['contact', 'contact_address', '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State', 'string', true],
            ['contact', 'contact_email', 'absedi.ng@gmail.com', 'string', true],
            ['contact', 'contact_phone', '+234(0) 803 636 1418 | +234(0) 813 450 6959', 'string', true],
            ['contact', 'contact_approved', true, 'boolean', true],
        ];

        foreach ($officialSettings as [$group, $key, $value, $type, $isPublic]) {
            $existing = SystemSetting::where('key', $key)->first();
            $current = $existing?->value;
            if (! $existing || $current === null || $current === '' || ($key === 'contact_approved' && $current === '0')) {
                SystemSetting::setValue($key, $value, $group, $type, $isPublic);
            }
        }
    }

    public function down(): void
    {
        // Preserve official contact settings on rollback.
    }
};
