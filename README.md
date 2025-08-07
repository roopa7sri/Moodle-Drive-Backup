# Moodle Plugin: Google Drive Backup & Restore

## 📦 Introduction

This Moodle plugin provides an efficient and automated solution for backing up and restoring your Moodle site using **Google Drive** as the storage backend.

It handles:

- Backing up the **Moodle database** and essential files (`/var/www/html` and `moodledata`) in compressed `.tar.gz` format.
- Storing backup files in your linked **Google Drive** account.
- Restoring backup files from available snapshots in Google Drive.
- Allowing administrators to **schedule backups** with custom date and time preferences (default: every **Sunday at 1:00 AM**).
- Letting users select a **specific restore point**, with the latest backup chosen by default.

This plugin is ideal for Moodle site admins looking for a hands-free, cloud-integrated backup and restore system.

## ⚙️ Installation Guide

To install and run the **Google Drive Backup & Restore** Moodle plugin, follow these steps:

### ✅ Prerequisites

- Moodle version **4.0.1 or above** to ensure plugin compatibility.
- **Ubuntu 20.04** or later is recommended for stable performance.
- **Apache2** and **MySQL** must be installed and properly configured.
- You must have **administrator access** to your Moodle site.
- A fully functional **Moodle setup** should already be in place.
- A **Google account** with access to **Google Cloud Console**.

## 🚀 Steps to Install

### 1. 📥 Download the Plugin

Clone the plugin from GitHub:

```bash
git clone https://github.com/roopa7sri/Moodle-Drive-Backup.git
```
### 2. 📁 Place in Moodle Directory

Move the downloaded plugin into your Moodle local/ directory:

```bash
mv gdrivebackup /path/to/your/moodle/local/
```
Make sure the plugin folder is named exactly gdrivebackup.

### 3. ⚙️ Start Required Service

Ensure the required services are running:

```bash
sudo systemctl start apache2
sudo systemctl start mysql
```
### 4. 🌐 Access Moodle in Your Browser

Open your Moodle site in a browser : Log in as an Administrator.

```bash
http://localhost/moodle
```
### 5. 🛠️ Install the Plugin

Go to

```bash
Site administration > Notifications
```
Moodle will automatically detect the new plugin. Click "Upgrade database now" to complete the installation process.

## 📁 Required for the Plugin to Work

To ensure the plugin functions correctly, you need to set up both the **Google Console** and a dedicated folder in **Google Drive**.

### 🔐 Google Console Setup

To enable Google Drive integration for the plugin, follow these steps in the **Google Cloud Console**:

1. **Create a New Project**:
   - Go to [Google Cloud Console](https://console.cloud.google.com/).
   - Click on **"Select a project"** → **"New Project"**.
   - Name the project (e.g., `Moodle Backup`).
   - Set the user type to **External**.
   - Save and continue.

2. **Enable the Google Drive API**:
   - In the left sidebar, go to **"APIs & Services" → "Library"**.
   - Search for **"Google Drive API"**.
   - Click on it and click **Enable**.

3. **Create OAuth 2.0 Credentials**:
   - Go to **APIs & Services → Credentials**.
   - Click on **"+ CREATE CREDENTIALS" → OAuth client ID**.
   - Choose **"Web application"** as the application type.
   - Enter a name (e.g., `Moodle GDrive Backup`).

4. **Set the Authorized Redirect URI**:
   - Under **Authorized redirect URIs**, add the following:
     ```
     http://your-local-host/moodle/local/gdrivebackup/index.php
     ```
     *(Replace `your-local-host` with your actual host, e.g., `localhost` or your domain/IP)*

5. **Download the Credentials File**:
   - Once created, click **Download JSON** to get your OAuth credentials.
   - Save the file and place it securely. You will use it to configure the plugin.

### ☁️ Google Drive Folder Setup

1. Open your **Google Drive** account.
2. Create a new folder(e.g., `Moodle Drive Backup`).
3. After creating the folder, **open it** and look at the **URL in the address bar**. It will look something like:
 ```
 https://drive.google.com/drive/folders/1aBcD3FGhijKLMNOPqrsTuvWXyZ
 ```
4. Copy the part after `/folders/` — this is your **Google Drive Folder ID**:
```
1aBcD3FGhijKLMNOPqrsTuvWXyZ
```

5. Save this Folder ID — you’ll need it when configuring the plugin in Moodle.

> 🔐 Make sure the folder is accessible by the Google account linked to the OAuth credentials.

## 🧩 Usage Guide

Once the plugin is installed and the required setup is completed (Google Console + Drive Folder), follow the steps below to configure and use the plugin:


### ⚙️ Accessing the Plugin

Go to:
```
Site administration > Plugins > Local plugins
```

You will see two entries:

1. **Google Drive Backup** – for settings and configuration.
2. **Google Drive Backup Interface** – for performing manual backup and restore.


### 1. 🔧 Google Drive Backup (Settings)

This section is for setting up your backup configuration. You'll find the following fields:

- Upload the `client_secret.json` file you downloaded from the **Google Console**.
- Uploading this file will trigger a Google authentication process.
- Paste the folder ID of the `moodle_drive_backup` folder you created in Google Drive.
- Set the frequency for automated backups using **cron format**.
- The default value is: 0 1 * * 0 (This means: **At 1:00 AM every Sunday**)
 **Cron format breakdown:**
```
┌──────────── minute (0 - 59)
│  ┌────────── hour (0 - 23)
│  │  ┌──────── day of month (1 - 31)
│  │  │  ┌────── month (1 - 12)
│  │  │  │  ┌──── day of week (0 - 6) (Sunday = 0)
│  │  │  │  │
*  *  *  *  *  
```
- Click the button labeled **"Click here to reconnect Google Drive manually if needed"**.
- This allows you to reauthenticate with Google if required.
- Once all fields are filled, click the **Save changes** button to store the configuration.

### 2. 🧪 Google Drive Backup Interface

This section lets you manually trigger backups or restore your Moodle site.

- Click on the **"Run Backup Now"** button to immediately create a backup.
- The backup file will be stored in your connected Google Drive folder.
- From the dropdown, **select the backup file** you wish to restore.
- Click on **"Restore Selected Backup"** to begin the restoration process.


### 🖼️ Screenshots

#### Settings Page

![Settings Page](settings.png)

#### Interface Page

![Interface Page](interface.png)

## Important Notes

1. The automatic backup you have scheduled will only work **when the server (your RPC) is active** — that is, it should be **ON** and running.
2. The **Google Drive ID** and the **authenticated email ID** should be the **same**. Only then can the plugin access the Google Drive.
3. If you intend to use different email accounts, follow these steps:
   Go to your project in the Google Cloud Console:
   - Enable **APIs and Services**.
   - Navigate to the **OAuth consent screen**.
   - In the **"User Type"** section:
     - Add the test user's email under **Test Users**, or
     - Publish the app to make it available to any user.
4. Once set up, **anyone using one of the added test user emails** can access the plugin.
5. If you **change the Google Drive account**, you must **re-authenticate** using the **new email ID** only.
6. If you see a **warning message** on the interface stating that the **token is not accessible**, it means the authentication has expired or failed.  
   - To fix it, go to the **Google Drive Backup page** and click the **"Reconnect" button** to re-establish the connection.
7. Whenever you see a permission dialog during authorization, it means that the email you're using is requesting access. To avoid errors, make sure to add that email under "Test Users" in your project's OAuth consent screen in the Google Cloud Console.

## 🖼️ Diagrams

### Use Case Diagram

![Use Case Diagram](use%20case%20diagram.png)

### Sequence Diagram

![Sequence Diagram](sequence%20diagram.png)

## 🛠️ Tech Stack

This plugin was developed using the following technologies and tools:

- **PHP** – For server-side logic and integration with Moodle and external APIs.
- **Moodle Plugin Framework** – To structure and integrate the plugin seamlessly within the Moodle system.
- **Google Drive API** – Enables uploading course backup files directly to the user's Google Drive.
- **OAuth 2.0** – Handles secure authentication and authorization with Google services.
- **Composer** – Manages external PHP dependencies, including the Google API client.
- **VS Code** – Used as the primary code editor for development.
- **Ubuntu** – Development and testing environment.

## 🧠 Technical Decisions & Justifications
1. Chose Google Drive as the backup storage due to its reliability, scalability, and user familiarity.
2. Used OAuth 2.0 for secure authentication, ensuring that access tokens are handled safely and expire automatically.
3. Stored the credentials in the Moodle data directory to protect them from public access and unauthorized use.
4. Implemented a CLI script for backups to allow scheduled automated backups via cron, reducing manual effort.
5. Developed the plugin under the local directory to keep it independent and easily maintainable.
6. Leveraged Moodle’s built-in moodleform and admin_settingpage for seamless UI integration with the admin dashboard.
7. Applied try-catch blocks for Google API requests to handle exceptions like token expiration or permission issues gracefully.
8. Used Moodle’s $CFG->tempdir for temporary storage to comply with Moodle’s best practices and maintain system compatibility.













