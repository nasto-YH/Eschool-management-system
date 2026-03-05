-- Add missing columns to platform_settings table
ALTER TABLE `platform_settings` 
ADD COLUMN `school_name` VARCHAR(255) DEFAULT 'Scratch E-School' AFTER `id`,
ADD COLUMN `school_tagline` VARCHAR(255) DEFAULT 'Empowering education through technology' AFTER `school_name`,
ADD COLUMN `contact_address` TEXT DEFAULT '123 Education Street, Learning City, LC 12345' AFTER `about_us_content`,
ADD COLUMN `contact_phone` VARCHAR(50) DEFAULT '+1 (555) 123-4567' AFTER `contact_address`,
ADD COLUMN `contact_email` VARCHAR(255) DEFAULT 'info@scratcheschool.com' AFTER `contact_phone`,
ADD COLUMN `contact_email_support` VARCHAR(255) DEFAULT 'support@scratcheschool.com' AFTER `contact_email`;

-- Update existing record with default values if needed
UPDATE `platform_settings` SET 
    `school_name` = COALESCE(`school_name`, 'Scratch E-School'),
    `school_tagline` = COALESCE(`school_tagline`, 'Empowering education through technology'),
    `contact_address` = COALESCE(`contact_address`, '123 Education Street, Learning City, LC 12345'),
    `contact_phone` = COALESCE(`contact_phone`, '+1 (555) 123-4567'),
    `contact_email` = COALESCE(`contact_email`, 'info@scratcheschool.com'),
    `contact_email_support` = COALESCE(`contact_email_support`, 'support@scratcheschool.com')
WHERE `id` = 1; 