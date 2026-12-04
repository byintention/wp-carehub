# WP CareHub

A comprehensive WordPress site management dashboard that provides a clear overview of your site's activity, updates, and security status.

![WP CareHub Dashboard](assets/images/screenshot.png)

## Features

- **Dashboard Overview**: Get a quick snapshot of your site's maintenance
- **Update Tracking**: Monitor plugin, theme, and core updates
- **Admin Notes**: Track important administrative actions
- **Security Summary**: See the top hackers blocked from your site
- **Backup Management**: View backup downloads, plus any other Simple History entry whose message contains "backup" 

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

## Installation

1. Upload the `wp-carehub` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Click on 'CareHub' in the admin menu to access the dashboard

Updates are offered in wp-admin from the [GitHub releases](https://github.com/byintention/wp-carehub/releases). WordPress installs `wp-carehub.zip` from the latest release.

## Recommended Plugins

For full functionality, we recommend installing these plugins:

1. **Simple History** - Tracks changes made in WordPress
   - Download: [WordPress.org](https://wordpress.org/plugins/simple-history/)
   - Required for: CareHub tracking of updates & adding admin notes

2. **BadgerBackup**
   - Download: [GitHub](https://github.com/byintention/badger-backup)
   - Required for: logging backup downloads to Simple History. CareHub does not talk to BadgerBackup directly. The Backups panel and the monthly email list every Simple History row whose message contains "backup", including those download logs and any other entry with that word.
   
3. **Wordfence** - All in one site security plugin
	 - Download: [WordPress.org](https://wordpress.org/plugins/wordfence/)
	 - Required for: CareHub monitoring of IPs blocked by the included firewall

## Usage

### Dashboard Overview

The main dashboard provides an overview of your site's activity, including:

- Recent plugin updates
- Admin notes
- WordPress core updates
- Theme updates
- Backups: every Simple History entry whose message contains "backup" (BadgerBackup writes one when a backup is downloaded)
- Wordfence firewall overview

### Tabs

- **Last Calendar Month**: View activity from the previous calendar month
- **Last 30 Days**: View activity from the past 30 days

### Email Summary

The email summary feature allows you to receive a monthly email with a summary of the updates, admin notes, and security activity on your site. This sends on the 1st of each month, showing the last calendar month of activity. 

Recipient emails can be set in wp-config.php using the `WP_CAREHUB_EMAIL_RECIPIENTS` constant, and it sends to the site admin contact if no recipients are specified in wp-config.php.

## Frequently Asked Questions

### Why don't I see any update history?

Make sure the Simple History plugin is installed and activated. WP CareHub uses Simple History's data to track updates and changes to your site.

### How do I view more detailed logs?

For more detailed logs, go to the Simple History page in your WordPress admin (Dashboard → Simple History).

### Can I customise the dashboard?

Currently, the dashboard has a fixed layout. Future versions may include customisation options like drag and drop ordering of the panels.

## Screenshots

1. Main Dashboard - Overview of site activity
2. Updates Tab - View recent updates
3. Security Overview - Monitor security events

## Changelog

### 0.4.1
* Admin-bar CareHub item opens the main dashboard

### 0.4.0
* Updates install the cleaned zip from GitHub releases

### 0.3.0
* Added email summary functionality
* Inline comments fixed as per WPCS  

### 0.2.0
* Added auto update functionality 

### 0.1.0
* Initial release, moved functionality from theme files into plugin

## Upgrade Notice

### 0.2.0 
* Added auto update functionality 

### 0.1.6 
Formatting fixes to WPCS 

### 0.1.0
First stable release of WP CareHub.
