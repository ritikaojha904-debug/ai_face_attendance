# AI FaceAttend – Smart Face Recognition Attendance System

AI FaceAttend is a web-based attendance management project designed to provide a smart, convenient, and contactless attendance experience using face recognition technology.

The application provides separate entry points for administrators and employees, along with an interface for attendance-related support and system information.

## ✨ Features

- **Admin Login:** Dedicated login entry point for administrators.
- **Employee Login:** Separate login entry point for employees.
- **Face Recognition Attendance:** Project is designed around face-based identity verification and contactless attendance.
- **Attendance Management:** Attendance-related functionality is organized in a dedicated module.
- **Admin and Employee Modules:** Separate folders are maintained for the two user roles.
- **Help and Support:** Includes guidance for login, camera permissions, and attendance-related issues.
- **About Section:** Provides an overview of the AI FaceAttend system.
- **Responsive Landing Page:** The home page includes responsive styling for smaller screens.
- **Modern Interface:** Dark blue visual theme, animated face-scanning effect, and interactive information popups.

## 🛠️ Technology

The repository's landing page and entry point show the following technologies:

- PHP
- HTML5
- CSS3
- JavaScript

The project also includes an `assets` directory for static resources. The exact face-recognition library, database engine, and backend dependencies should be confirmed from the implementation before being listed as requirements.

## 📁 Project Structure

```text
ai_face_attendance/
│
├── admin/          # Administrator module
├── assets/         # Static assets, including the landing-page video
├── attendance/     # Attendance-related module
├── config/         # Application configuration
├── employee/       # Employee module
├── index.php       # Application landing page
└── README.md       # Project documentation
```

## ⚙️ Installation and Setup

### Prerequisites

- A local PHP development environment such as XAMPP
- Apache web server
- A web browser
- Git (optional, for cloning the repository)

### 1. Clone the repository

```bash
git clone https://github.com/ritikaojha904-debug/ai_face_attendance.git
```

### 2. Move the project into the web server directory

For XAMPP, copy or move the project folder into:

```text
C:\xampp\htdocs\
```

The resulting location should be:

```text
C:\xampp\htdocs\ai_face_attendance\
```

### 3. Start Apache

1. Open the XAMPP Control Panel.
2. Start the Apache service.
3. Start MySQL as well if the application's database configuration requires it.

### 4. Open the application

Visit the following address in your browser:

```text
http://localhost/ai_face_attendance/
```

The landing page provides separate links for Admin Login and Employee Login.

## 🧭 Application Modules

| Module | Purpose |
|---|---|
| `admin/` | Administrator-facing functionality |
| `employee/` | Employee-facing functionality |
| `attendance/` | Attendance-related functionality |
| `config/` | Application configuration |
| `assets/` | Static resources used by the interface |

## 📷 Camera and Face Recognition

The application is intended to support face-based attendance. When using camera-dependent functionality:

1. Open the application in a browser that supports webcam access.
2. Allow camera permission when prompted.
3. Ensure the camera is available and working.
4. Follow the application's on-screen instructions.

Camera access generally requires `localhost` or HTTPS in modern browsers.

> Note: The specific recognition engine, enrollment workflow, matching threshold, and attendance-recording logic should be documented from the corresponding implementation files.

## 🔧 Configuration and Database

The repository contains a `config/` directory. Check the configuration files in that directory for the application's actual database connection settings and other environment-specific values.

If the project uses a database:

1. Identify the database engine and database name from the configuration.
2. Import the matching SQL schema or database backup, if provided by the project.
3. Configure the database credentials locally.
4. Confirm that the application can connect to the database.

Do not publish database passwords, API keys, or other secrets in the repository.

## 🔐 Security and Privacy Notes

- Keep administrator credentials private.
- Use strong passwords for administrator accounts.
- Protect employee information and face data.
- Restrict access to configuration files and sensitive records.
- Use HTTPS when deploying the application.
- Obtain appropriate consent before collecting or processing face data.
- Review access controls and data-retention practices before using the system with real employee information.

## 🚀 Future Improvements

Potential improvements include:

- Attendance reports with date-wise filters.
- Export attendance records to CSV or Excel.
- Improved dashboard analytics.
- Stronger authentication and role-based access control.
- Better error handling and validation.
- Clear privacy and face-data retention controls.

## 👩‍💻 Author

**Ritika Ojha**

GitHub: [ritikaojha904-debug](https://github.com/ritikaojha904-debug)

## 📄 License

No license file was visible in the repository at the time this README was prepared. Add a license file if you intend to distribute or reuse this project.
