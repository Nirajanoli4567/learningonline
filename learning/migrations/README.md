# Database Migration for Homepage Management

## Purpose
This migration adds the necessary settings to enable homepage content management from the admin dashboard.

## What It Adds
- Contact phone number
- Contact address
- Hero section title
- Hero section subtitle
- Footer about text
- Social media URLs (Facebook, Twitter, LinkedIn, Instagram)

## How to Run

### Option 1: Using phpMyAdmin
1. Open phpMyAdmin
2. Select your database (`kaushaly_online_teach`)
3. Click on the "SQL" tab
4. Copy and paste the contents of `add_homepage_settings.sql`
5. Click "Go" to execute

### Option 2: Using MySQL Command Line
```bash
mysql -u root -p kaushaly_online_teach < migrations/add_homepage_settings.sql
```

### Option 3: Using XAMPP Shell
1. Open XAMPP Control Panel
2. Click "Shell" button
3. Run:
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/learning
mysql -u root kaushaly_online_teach < migrations/add_homepage_settings.sql
```

## Verification
After running the migration, you should see:
- Success message: "Homepage management settings added successfully!"
- List of all homepage-related settings

## What's Next
1. Login to admin dashboard
2. Navigate to "Homepage" in the sidebar
3. Update the settings with your actual information
4. Preview the homepage to see changes

## Notes
- This migration uses `INSERT IGNORE` to prevent duplicate entries
- Safe to run multiple times
- Does not delete or modify existing data
- Only adds new settings if they don't exist
