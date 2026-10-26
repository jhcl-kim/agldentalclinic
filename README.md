<<<<<<< HEAD
# AGL Dental Point Clinic

This is a basic PHP and MySQL web app for AGL Dental Point Clinic. Patients can browse dental services and book appointments, while clinic staff can manage bookings and day-to-day clinic information.

## WHAT THIS WEB-APP DOES

- Shows clinic services, patient reviews, clinic information, and frequently asked questions on the public home page.
- Lets patients register, verify their email, sign in, and manage their profile.
- Guides patients through booking a service, choosing an available date and time, and selecting a payment method.
- Supports cash payment at the clinic and online payment through Xendit.
- Gives patients access to their appointments, payment history, notifications, reviews, and appointment certificates when available.
- Gives dentists tools to view appointments, update their status, and add appointment notes.
- Gives administrators tools to manage appointments, patients, services, payments, blocked time slots, FAQs, notifications, and clinic settings.
- Sends email notifications and reminders when mail settings are configured.

## it is built with

- PHP 8.0 or later
- MySQL or MariaDB
- HTML, CSS, and JavaScript
- Composer libraries for email and Google sign-in
- Xendit for online payment



## HOW TO RUN LOCALLY WITH XAMPP

### Requirements

- XAMPP with Apache and MySQL enabled
- PHP 8.0 or later
- Composer
- PHP extensions for PDO MySQL and cURL

### Setup

1. Put the project folder in your XAMPP `htdocs` folder. For example:

   `C:\xampp\htdocs\agldentalclinic`

2. Open the XAMPP Control Panel and start Apache and MySQL.

3. Open phpMyAdmin at `http://localhost/phpmyadmin` and create a database named `agl_dental`.

4. Select the `agl_dental` database and import `agl_dental.sql`. The SQL file creates the tables and includes existing records.

   To create the tables without importing the existing records, import `agl_dental_schema_only.sql` instead.

5. Open the `.env` file in the project root and set the local values to match your folder, database, and MySQL setup:

   ```env
   APP_ENV=local
   BASE_URL=http://localhost/agldentalclinic
   LOCAL_DB_HOST=localhost
   LOCAL_DB_PORT=3306
   LOCAL_DB_NAME=agl_dental
   LOCAL_DB_USER=root
   LOCAL_DB_PASS=
   ```

   If your XAMPP MySQL account has a password, set it as `LOCAL_DB_PASS`. The database name in `.env` must match the database you created and imported into.

6. In a terminal opened in the project folder, run:

   ```bash
   composer install
   ```

   The project includes a `vendor` folder, but this command installs the Composer dependencies if they are missing or need to be restored.

7. Open `http://localhost/agldentalclinic` in your browser.



## HOW TO USE

### Patient

1. Open the home page and create an account, or sign in with an existing account.
2. Verify the email address using the link sent to your inbox, then sign in. Google sign-in is also available when it is configured.
3. Complete your profile when prompted.
4. Choose **Book Appointment**, select a dental service, choose an available date and time, then continue to payment.
5. Choose online payment or cash at the clinic. Online payment needs working Xendit credentials. Cash bookings stay unpaid until an admin records the payment.
6. Use the patient dashboard to check appointments and notifications, view payment history, update your profile, and access available appointment certificates.

### Dentist

1. Sign in with a dentist account and complete the profile if prompted.
2. Use the dentist dashboard to view today's appointments. The upcoming and previous appointment pages show other bookings.
3. Open an appointment to review its details, update its status, or add notes.

### Admin

1. Sign in with an admin account and complete the profile if prompted.
2. Use the admin dashboard to review appointment activity, payments, and clinic updates.
3. Use the admin pages to manage appointments, patients, services, payments, blocked slots, FAQs, notifications, and clinic settings.

New registrations create patient accounts. Dentist and admin access requires an account with the appropriate role in the database.



## HOW THE APPOINMENT WORKS

1. A patient signs in and completes their profile.
2. The patient chooses an active service.
3. The patient selects a date and one of the available time slots.
4. The patient chooses online payment or cash at the clinic.
5. The appointment appears in the patient and staff booking pages. Online bookings use a Xendit payment page; cash bookings remain unpaid until clinic staff record the payment.
6. Dentists can view their appointment lists, update appointment status, and add notes. Administrators can manage bookings and clinic operations.

Available slots depend on the service duration, existing appointments, clinic hours, lunch breaks, and blocked slots. The app also checks that a booking is not in the past and that a same-day appointment is at least 30 minutes away.



## OPTIONAL SERVICES

The app can run locally without setting up every external service, but the related features need valid credentials to work.

- Email: Configure the `MAIL_*` values in `.env` for registration verification, password recovery, notifications, and reminders.
- Google sign-in: Configure `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`. Set the authorized callback URL to `http://localhost/agldentalclinic/auth/google-callback.php` in your Google OAuth client.
- Online payments: Configure the Xendit keys in `.env`. For payment status updates from Xendit, configure the webhook to point to `http://localhost/agldentalclinic/webhooks/xendit.php` when using a local tunnel or a deployed URL. Xendit cannot reach a localhost-only address.

Keep `.env` private. Do not publish it or put passwords, API keys, or OAuth secrets in this README.

## Main folders and files

- `admin/` - Admin pages for clinic and booking management.
- `api/` - Requests used by the app for availability, notifications, and updates.
- `assets/` - Stylesheets, scripts, images, and shared page components.
- `auth/` - Registration, sign-in, email verification, password recovery, and Google sign-in.
- `config/` - App, database, mail, Google, and Xendit configuration.
- `core/` - Shared authentication, security, notification, mail, and scheduling helpers.
- `dentist/` - Dentist dashboard and appointment pages.
- `patient/` - Patient dashboard, booking, profile, and payment pages.
- `webhooks/` - Webhook endpoint for Xendit payment events.
- `agl_dental.sql` - Database structure and imported records.
- `agl_dental_schema_only.sql` - Database structure without seeded records.
- `index.php` - Public clinic home page.
=======
# agldentalclinic
>>>>>>> d207865921b0ecf7d6c85b60da0e6cb7928cc06f
