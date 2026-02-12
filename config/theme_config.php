<?php
// Theme Configuration - Pusat Pelayanan Pengaduan Sosial
// This file contains all theme settings that can be customized via settings.php

$theme_config = [
    // Colors - Primary palette
    'primary_color' => '#FBC02D',
    'primary_dark' => '#FFA000',
    'primary_light' => '#FFF9C4',
    'secondary_color' => '#1976D2',
    'secondary_dark' => '#1565C0',
    'secondary_light' => '#42A5F5',
    
    // Colors - Accent and background
    'accent_color' => '#FF9800',
    'background_color' => '#F5F5F5',
    'surface_color' => '#FFFFFF',
    'text_primary' => '#212121',
    'text_secondary' => '#757575',
    
    // Hero section
    'hero_title' => 'Pusat Pelayanan Pengaduan Sosial',
    'hero_subtitle' => 'Platform terintegrasi untuk penanganan pengaduan sosial yang cepat, akurat, dan tepat sasaran.',
    'hero_cta_text' => 'Pelajari Lebih Lanjut',
    'hero_secondary_text' => 'Ajukan Pengaduan',
    
    // Logo settings
    'logo_icon' => '📋',
    'logo_text' => 'Pengaduan Sosial',
    'logo_subtext' => 'Pusat Pelayanan Terpadu',
    
    // Image URLs (for uploaded/custom images)
    'hero_image_url' => '',
    'logo_image_url' => '',
    'about_image_url' => '',
    
    // Stats (can be customized)
    'stat_complaints' => '500+',
    'stat_satisfaction' => '98%',
    'stat_service' => '24/7',
    'stat_complaints_label' => 'Pengaduan Ditangani',
    'stat_satisfaction_label' => 'Tingkat Kepuasan',
    'stat_service_label' => 'Layanan Aktif',
    
    // Footer
    'footer_text' => 'Pusat Pelayanan Pengaduan Sosial hadir untuk memberikan layanan pengaduan yang cepat, akurat, dan terpercaya bagi masyarakat.',
    'copyright_text' => '2024 Pusat Pelayanan Pengaduan Sosial. All rights reserved.',
    
    // Contact info
    'contact_email' => '',
    'contact_phone' => '',
    'contact_address' => '',
    
    // Social links
    'social_facebook' => '',
    'social_twitter' => '',
    'social_instagram' => '',
    
    // Custom CSS (for advanced customization)
    'custom_css' => '',
    
    // Last updated
    'last_updated' => '2024-01-01 00:00:00',
    'updated_by' => ''
];

// Load saved configuration from file if exists
$config_file = __DIR__ . '/theme_settings.json';

if (file_exists($config_file)) {
    $saved_config = json_decode(file_get_contents($config_file), true);
    if ($saved_config) {
        // Merge saved config with defaults
        $theme_config = array_merge($theme_config, $saved_config);
    }
}

// Function to save configuration
function save_theme_config($new_config) {
    global $theme_config, $config_file;
    $theme_config = array_merge($theme_config, $new_config);
    $theme_config['last_updated'] = date('Y-m-d H:i:s');
    return file_put_contents($config_file, json_encode($theme_config, JSON_PRETTY_PRINT));
}

// Function to get theme CSS variables
function get_theme_css_vars() {
    global $theme_config;
    return "
        :root {
            --primary-color: {$theme_config['primary_color']};
            --primary-dark: {$theme_config['primary_dark']};
            --primary-light: {$theme_config['primary_light']};
            --secondary-color: {$theme_config['secondary_color']};
            --secondary-dark: {$theme_config['secondary_dark']};
            --secondary-light: {$theme_config['secondary_light']};
            --accent-color: {$theme_config['accent_color']};
            --background-color: {$theme_config['background_color']};
            --surface-color: {$theme_config['surface_color']};
            --text-primary: {$theme_config['text_primary']};
            --text-secondary: {$theme_config['text_secondary']};
        }
    ";
}

// Function to reset to defaults
function reset_theme_config() {
    global $theme_config;
    $config_file = __DIR__ . '/theme_settings.json';
    if (file_exists($config_file)) {
        unlink($config_file);
    }
    // Re-initialize with defaults
    $theme_config = [
        'primary_color' => '#FBC02D',
        'primary_dark' => '#FFA000',
        'primary_light' => '#FFF9C4',
        'secondary_color' => '#1976D2',
        'secondary_dark' => '#1565C0',
        'secondary_light' => '#42A5F5',
        'accent_color' => '#FF9800',
        'background_color' => '#F5F5F5',
        'surface_color' => '#FFFFFF',
        'text_primary' => '#212121',
        'text_secondary' => '#757575',
        'hero_title' => 'Pusat Pelayanan Pengaduan Sosial',
        'hero_subtitle' => 'Platform terintegrasi untuk penanganan pengaduan sosial yang cepat, akurat, dan tepat sasaran.',
        'hero_cta_text' => 'Pelajari Lebih Lanjut',
        'hero_secondary_text' => 'Ajukan Pengaduan',
        'logo_icon' => '📋',
        'logo_text' => 'Pengaduan Sosial',
        'logo_subtext' => 'Pusat Pelayanan Terpadu',
        'hero_image_url' => '',
        'logo_image_url' => '',
        'about_image_url' => '',
        'stat_complaints' => '500+',
        'stat_satisfaction' => '98%',
        'stat_service' => '24/7',
        'stat_complaints_label' => 'Pengaduan Ditangani',
        'stat_satisfaction_label' => 'Tingkat Kepuasan',
        'stat_service_label' => 'Layanan Aktif',
        'footer_text' => 'Pusat Pelayanan Pengaduan Sosial hadir untuk memberikan layanan pengaduan yang cepat, akurat, dan terpercaya bagi masyarakat.',
        'copyright_text' => '2024 Pusat Pelayanan Pengaduan Sosial. All rights reserved.',
        'contact_email' => '',
        'contact_phone' => '',
        'contact_address' => '',
        'social_facebook' => '',
        'social_twitter' => '',
        'social_instagram' => '',
        'custom_css' => '',
        'last_updated' => date('Y-m-d H:i:s'),
        'updated_by' => ''
    ];
    return true;
}
