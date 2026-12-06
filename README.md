# Hospital Management System

**Bethlehem University · SWER353 Web Technologies**

A web application that follows a hospital visit from patient registration to clinical documentation. Receptionists register patients and schedule appointments, doctors document the visits assigned to them, and administrators manage staff accounts and hospital data. Visitors can browse the doctor directory without signing in.

[Open the application](https://swer353-hospital.free.nf/login.php) · [Browse our doctors](https://swer353-hospital.free.nf/our_doctors.php)

## Team contributions

| Student | Team member | Main contributions |
| --- | --- | --- |
| 1 | **Dana Obeid** | Shared database connection, login and logout, session handling, account management, dashboard and navigation, responsive layout, Bethlehem weather integration and deployment on InfinityFree. |
| 2 | **Nagham Wahdan** | Department, patient and appointment management. Built the service screens and internal JSON APIs for searching, filtering and updating hospital data. |
| 3 | **Hala Jaber** | Doctors management, appointment-linked medical records and the public doctor directory. Built the public JSON API and added medical illustrations to the clinical screens. |

## How a hospital visit works

1. **Register the patient.** A receptionist searches for an existing patient or creates a profile for a first-time visitor.
2. **Book the appointment.** The receptionist selects the patient, doctor and appointment time. Staff can filter visits by patient, doctor, date or status.
3. **Document the visit.** The assigned doctor selects the appointment and records the symptoms, diagnosis, treatment and notes. The system retrieves the patient and doctor from the appointment and allows one medical record per visit.

## Roles and permissions

| Area | Administrator | Receptionist | Doctor |
| --- | --- | --- | --- |
| Staff accounts | Create accounts, assign roles at creation, link doctor accounts, activate or deactivate accounts and reset passwords | — | — |
| Departments | View, search, create, edit and delete | View and search | — |
| Patients | View, search, create, edit and delete | View, search, create and edit | View and search patients linked to their own appointments |
| Appointments | View, filter, book, edit, change status and delete | View, filter, book, edit and change status | View and filter their own appointments |
| Doctors management | View, search, create, edit and delete | View and search | — |
| Medical records | View, search, create, edit and delete | — | View, search, create and edit records for their own appointments |

## Dashboard and public features

- **Staff dashboard.** After sign-in, each user sees navigation links for their role. Protected pages verify that the account is active and that the user has permission to perform the requested action.
- **Public doctor directory.** The *Our Doctors* page shows each doctor's name, specialization and department. Visitors can filter the cards as they type and refresh the directory without reloading the page.
- **Bethlehem weather.** The dashboard retrieves temperature, humidity, weather conditions and local sunrise and sunset times from Open-Meteo. The weather card includes an animated sun and moon, a refresh button and a message when weather data is unavailable.
- **Shared interface.** Responsive forms and tables support desktop and mobile layouts. The browser remembers the user's light or dark theme preference.

## Technology

| Layer | Technologies |
| --- | --- |
| Frontend | HTML, CSS, Bootstrap 5 and JavaScript |
| Backend | PHP with procedural MySQLi |
| Database | MySQL / MariaDB |
| API integration | JavaScript Fetch and JSON |
| Development and hosting | XAMPP, GitHub and InfinityFree |

## Database design

The application uses six related tables. Each doctor belongs to a department. An appointment links a patient and a doctor, and a medical record documents the appointment. A doctor's login account is linked to their clinical identity through `DoctorID`.

| Table | Purpose |
| --- | --- |
| `department` | Hospital departments, locations and contact details |
| `doctor` | Doctor profiles, specializations and department assignments |
| `patient` | Patient registration information |
| `appointment` | Visit date, patient, assigned doctor, reason and status |
| `medicalrecord` | Symptoms, diagnosis, treatment and notes for a visit |
| `users` | Staff accounts, password hashes, roles, account status and doctor-account links |

The database structure and sample records are included in [hospitaldb_web.sql](hospitaldb_web.sql).

## API endpoints

| Endpoint | Access | Purpose |
| --- | --- | --- |
| `departments_api.php` | Administrator and Receptionist | Search departments and apply permitted changes |
| `patients_api.php` | Authenticated staff | Find patients and manage registration according to role |
| `appointments_api.php` | Authenticated staff | Filter, schedule and update appointments according to role |
| `api/public/doctors.php` | Public | Return doctor directory entries as JSON |

The staff endpoints use `GET` to retrieve data and `POST` for authorized changes. The public directory endpoint accepts `GET`. The project uses password hashing, prepared statements, server-side permission checks and CSRF tokens for protected updates.

## Run locally with XAMPP

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Open PowerShell inside XAMPP's `htdocs` directory and run:

   ```powershell
   git clone https://github.com/Danaobeid/swer353-hospital-management-web.git
   cd swer353-hospital-management-web
   Copy-Item db.example.php db.php
   ```

3. In phpMyAdmin or Navicat, create a database named `hospitaldb_web`. Select it and import `hospitaldb_web.sql`.
4. Open `db.php` and enter the host, username, password, database name and port for your local MySQL installation. Keep this file private. The repository includes [db.example.php](db.example.php) as a template.
5. Open the [local doctor directory](http://localhost/swer353-hospital-management-web/our_doctors.php). If the doctor cards appear, the public page is successfully retrieving database records.
6. Open [local sign-in](http://localhost/swer353-hospital-management-web/login.php) to use the dashboard. Contact the project team for demo credentials.

## Deployment

GitHub stores the source code, and InfinityFree hosts the running PHP application and its database. Upload changed application files to the domain's `htdocs` directory, preserving the repository's folder structure. The hosted `db.php` uses the MySQL credentials assigned by InfinityFree.

Two files share the name `doctors.php` and serve different parts of the application:

- `htdocs/doctors.php` displays the staff doctors management screen.
- `htdocs/api/public/doctors.php` supplies JSON data to the public directory.
