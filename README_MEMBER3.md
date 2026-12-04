# Member 3 – Doctors, Medical Records and Public API

**Student:** Hala Jaber  
**Student ID:** 202404820  
**Course:** SWER353 – Web Technologies  
**Project:** Hospital Management System

## 1. Implemented Features

### Doctors Management

- Display doctors from the MySQL database.
- Search doctors by ID or name.
- Add, update and delete doctors as an administrator.
- Allow receptionists to view and search doctors.
- Handle duplicate emails and foreign key restrictions.

### Medical Records

- Display and search medical records by patient or appointment.
- Allow administrators to manage medical records.
- Allow doctors to create and update their own medical records.
- Automatically retrieve the patient ID and doctor ID from the selected appointment.
- Prevent duplicate medical records for the same appointment.
- Prevent unauthorized access.

### Our Doctors

- Public page accessible without authentication.
- Retrieve doctors using JavaScript Fetch API.
- Display doctor names, specializations and departments.
- Provide live search and asynchronous refresh.
- Handle loading, empty and error states.

## 2. Files

| File | Description |
|---|---|
| doctors.php | Doctors management |
| medical_records.php | Medical records management |
| api/public/doctors.php | Public JSON API |
| our_doctors.php | Public doctors page |

## 3. API Documentation

**Endpoint:** `/api/public/doctors.php`

**HTTP Method:** GET

**Authentication:** Not required

**Content-Type:** application/json

**Example JSON Response:**

```json
[
  {
    "DoctorID": "1",
    "FirstName": "Ahmad",
    "LastName": "Khalil",
    "Specialization": "Cardiology",
    "DepartmentName": "Cardiology"
  }
]
```

### HTTP Status Codes

- 200: Successful request.
- 405: Method not allowed.
- 500: Server or database error.

The endpoint is read-only and does not expose private patient information, medical records, user accounts or passwords.

## 4. Security

- PHP session-based authentication.
- Server-side role authorization.
- MySQLi procedural prepared statements for user input.
- Client-side and server-side validation.
- CSRF protection for data modification.
- HTML output escaping.
- Confirmation before deletion.

## 5. Local Testing

The following features were tested locally:

- Doctor CRUD operations.
- Medical record CRUD operations.
- Search functionality.
- Role-based permissions.
- Public JSON API.
- Fetch API integration.

## 6. Local URLs

- http://localhost/hospital-web/doctors.php
- http://localhost/hospital-web/medical_records.php
- http://localhost/hospital-web/our_doctors.php
- http://localhost/hospital-web/api/public/doctors.php

## 7. Deployment

The module uses the shared database configuration. Live deployment and final hosted testing will be completed after integration with the other team members.