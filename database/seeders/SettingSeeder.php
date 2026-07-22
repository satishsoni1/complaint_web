<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General
            ['key' => 'app_name', 'value' => 'Compaint', 'type' => 'string', 'group' => 'general', 'label' => 'App Name', 'is_public' => true],
            ['key' => 'app_name_mr', 'value' => 'कम्पेंट', 'type' => 'string', 'group' => 'general', 'label' => 'App Name (Marathi)', 'is_public' => true],
            ['key' => 'municipal_name', 'value' => 'Municipal Corporation', 'type' => 'string', 'group' => 'general', 'label' => 'Municipal Name', 'is_public' => true],
            ['key' => 'municipal_name_mr', 'value' => 'नगरपरिषद', 'type' => 'string', 'group' => 'general', 'label' => 'Municipal Name (Marathi)', 'is_public' => true],
            ['key' => 'municipal_address', 'value' => 'Municipal Office, Main Road', 'type' => 'string', 'group' => 'general', 'label' => 'Address', 'is_public' => true],
            ['key' => 'support_phone', 'value' => '1800-XXX-XXXX', 'type' => 'string', 'group' => 'general', 'label' => 'Support Phone', 'is_public' => true],
            ['key' => 'support_email', 'value' => 'support@compaint.app', 'type' => 'string', 'group' => 'general', 'label' => 'Support Email', 'is_public' => true],
            // Analytics
            ['key' => 'analytics_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'analytics', 'label' => 'Enable Analytics', 'is_public' => false],
            ['key' => 'analytics_retention_days', 'value' => '365', 'type' => 'integer', 'group' => 'analytics', 'label' => 'Data Retention Days', 'is_public' => false],
            // Notifications
            ['key' => 'push_notifications_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'notifications', 'label' => 'Enable Push Notifications', 'is_public' => true],
            ['key' => 'sms_notifications_enabled', 'value' => '0', 'type' => 'boolean', 'group' => 'notifications', 'label' => 'Enable SMS Notifications', 'is_public' => false],
            // Complaints
            ['key' => 'auto_assign_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'complaints', 'label' => 'Auto-Assign Complaints', 'is_public' => false],
            ['key' => 'default_sla_hours', 'value' => '48', 'type' => 'integer', 'group' => 'complaints', 'label' => 'Default SLA (hours)', 'is_public' => true],
            ['key' => 'max_images_per_complaint', 'value' => '5', 'type' => 'integer', 'group' => 'complaints', 'label' => 'Max Images per Complaint', 'is_public' => true],
            ['key' => 'allow_anonymous_complaints', 'value' => '0', 'type' => 'boolean', 'group' => 'complaints', 'label' => 'Allow Anonymous Complaints', 'is_public' => true],
            // Geofence (Akola city limits)
            ['key' => 'geofence_center_lat', 'value' => '20.7002', 'type' => 'float', 'group' => 'geofence', 'label' => 'Geofence Center Latitude', 'is_public' => true],
            ['key' => 'geofence_center_lng', 'value' => '77.0082', 'type' => 'float', 'group' => 'geofence', 'label' => 'Geofence Center Longitude', 'is_public' => true],
            ['key' => 'geofence_radius_km', 'value' => '25', 'type' => 'float', 'group' => 'geofence', 'label' => 'Geofence Radius (km)', 'is_public' => true],
            ['key' => 'geofence_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'geofence', 'label' => 'Enable Geofence Check', 'is_public' => true],
            // AI
            ['key' => 'ai_features_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'ai', 'label' => 'Enable AI Features', 'is_public' => true],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
