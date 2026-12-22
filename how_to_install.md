# 📚 BurauenBiblio Installation Guide (with Sample Data) – Windows 10 / WAMP

This guide explains how to install BurauenBiblio on a local Windows 10 environment using WAMP, MySQL/MariaDB, and the provided sample database.

## ✅ 1. Prerequisites

Install the following:

- **WAMP Server** with PHP 8.3 support.
- MySQL or MariaDB compatible with your BurauenBiblio release.
- A modern web browser.

Make sure the Apache and database services are running correctly before proceeding.

## 📦 2. Extract the Application Files

Download the latest BurauenBiblio release and extract the ZIP archive into:

```text
C:\wamp64\www\
```

Your application directory should look similar to:

```text
C:\wamp64\www\burauenbiblio\
```

The actual directory name may vary depending on the extracted archive.

## 🗃️ 3. Prepare the Sample SQL Database

Locate the sample database file inside the application's `sql` directory:

```text
burauenbib_sample_clean.sql
```

Copy it into:

```text
C:\wamp64\tmp\
```

Make sure the SQL file is accessible before proceeding.

## 🛠️ 4. Create and Import the Database

Open Command Prompt (`cmd`).

Navigate to your MySQL installation's `bin` directory.

**Note:** The MySQL version and directory name may differ depending on your WAMP installation. Adjust the path accordingly.

Example:

```bat
cd C:\wamp64\bin\mysql\mysql5.7.36\bin\
```

Log in using your MySQL root account:

```bat
mysql -u root -p
```

Enter your MySQL root password when prompted.

Create the database:

```sql
CREATE DATABASE IF NOT EXISTS burauenbib;
USE burauenbib;
SOURCE C:/wamp64/tmp/burauenbib_sample_clean.sql;
```

Wait for the import to complete before proceeding.

## 👤 5. Create a Database User

While still inside the MySQL prompt, create a dedicated database user:

```sql
CREATE USER 'burauenuser'@'localhost'
IDENTIFIED BY 'ReplaceWithYourStrongPassword';

GRANT ALL PRIVILEGES ON `burauenbib`.*
TO 'burauenuser'@'localhost';
```

Replace `ReplaceWithYourStrongPassword` with a strong, unique password.

**Password recommendation:**

Use a sufficiently long password containing a combination of:

- Uppercase and lowercase letters.
- Numbers.
- Special characters.

For example, use a randomly generated password rather than a predictable word or simple sequence. Avoid reusing passwords from other accounts.

The database username and password configured here must match the environment variables in the next section.

**Note:** The privileges above are intended for a local development installation. For production deployments, use a database account with only the permissions required by the application.

## ⚙️ 6. Configure Environment Variables

BurauenBiblio uses environment variables for database credentials and photo storage configuration.

This helps separate sensitive configuration values from the application source code.

The following variables are required:

```ini
BIB_DBENGINE=mysql
BIB_HOST=localhost
BIB_USERNAME=burauenuser
BIB_PWD=your_strong_database_password
BIB_DATABASE=burauenbib
BIB_MODE=haveConst
OBIB_UPLOAD_DIR=../photos/
```

Replace the sample values with the credentials and settings appropriate for your installation.

### Setting Environment Variables in Windows 10

1. Open the Windows Start menu.
2. Search for **Environment Variables**.
3. Select **Edit the system environment variables**.
4. In the System Properties window, click **Environment Variables**.
5. Under **System variables**, click **New**.
6. Add each variable individually using the names and values listed above.
7. Click **OK** to save the changes.

You may also use User variables if WAMP and Apache are consistently launched under your Windows account. System variables are generally more suitable when services run independently of your logged-in session.

### Important: Restart WAMP

After configuring the environment variables:

1. Exit or stop WAMP.
2. Restart WAMP and its Apache services.
3. Make sure Apache starts after the environment variables have been saved.

Apache inherits environment variables when its process starts. Restarting it ensures that the updated configuration is available to PHP.

**Do not place database passwords in publicly accessible files or commit them to your Git repository.**

### Photo Storage Configuration

The following variable controls the location used for uploaded bibliographic photos:

```ini
OBIB_UPLOAD_DIR=../photos/
```

Make sure the configured directory exists and that the Apache/PHP process has the necessary permissions to read and write files there.

If you choose a different storage location, update the environment variable accordingly.

## 🚀 7. Start WAMP and Access BurauenBiblio

Launch WAMP and verify that its Apache and MySQL/MariaDB services are running.

Open your browser and navigate to:

```text
http://localhost/burauenbiblio/
```

Adjust the URL if you extracted the application into a differently named directory.

## 🔐 8. Log In to BurauenBiblio

For a fresh installation using the provided sample database, the default credentials are:

```text
Username: admin
Password: admin
```

**Important:** Change the default login credentials immediately after your first successful login.

Do not retain default credentials in an installation exposed to other users or networks.

---

## 🔄 9. Updating an Existing OpenBiblio / BurauenBiblio Installation

If you are upgrading an existing OpenBiblio or BurauenBiblio installation, follow these precautions:

1. Create a complete backup of your existing application files.
2. Export and back up your database.
3. Keep a copy of your existing configuration files, including `dbParams.php` if present.
4. Extract the new BurauenBiblio release into your application directory.
5. Review the new release's configuration requirements and ensure that all required environment variables are configured.
6. Preserve your existing database and uploaded photos.
7. Apply any required database migrations according to the release documentation.

**Important:** Do not blindly overwrite your existing database or upload directories when upgrading.

Test the updated application using a separate development or staging environment before deploying it to production.

---

## ⚠️ Additional Security Recommendations

- Use strong, unique database and administrator passwords.
- Avoid using the MySQL root account for application connections.
- Keep PHP, Apache, MySQL/MariaDB, and WAMP components updated.
- Do not expose development installations directly to the public internet.
- Keep regular backups of your database, application files, and uploaded photos.
- Review the release changelog before upgrading.
- Test application changes and database migrations before applying them to production.

For additional technical information, refer to [TECHNICAL_NOTE.md](TECHNICAL_NOTE.md).

---

**BurauenBiblio**  
*Modernizing an open-source library system for practical institutional use.*