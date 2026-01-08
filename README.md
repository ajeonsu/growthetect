# GROWTHetect - Student Health Monitoring System

## Overview
GROWTHetect is a comprehensive web-based system for monitoring and tracking student health metrics, specifically focused on BMI (Body Mass Index) tracking and feeding program management.

## System Structure

### Directory Organization

```
capstone/
├── backend/
│   ├── api/              # API endpoints
│   │   ├── bmi_records.php
│   │   ├── dashboard.php
│   │   ├── download_report.php
│   │   ├── feeding_program.php
│   │   ├── generate_pdf.php
│   │   ├── iot_sensor.php
│   │   ├── reports.php
│   │   └── students.php
│   └── auth/             # Authentication
│       ├── auth_helper.php
│       ├── login.php
│       └── logout.php
├── config/               # Configuration files
│   ├── constants.php     # Application constants
│   ├── database.php      # Database connection
│   ├── helpers.php       # PHP helper functions
│   └── init_db.php       # Database initialization
├── src/                  # Frontend pages
│   ├── includes/         # Reusable components
│   │   ├── nutritionist_sidebar.php
│   │   └── utils.js      # JavaScript utilities
│   ├── bmi_tracking.php
│   ├── data_logs.php
│   ├── feeding_program.php
│   ├── login.php
│   ├── nutritionist_dashboard.php
│   ├── principal_dashboard.php
│   ├── reports.php
│   └── student_registration.php
├── uploads/              # Uploaded files
│   └── reports/          # Generated reports
└── index.php             # Main entry point
```

## Features

### 1. Student Management
- Register new students with complete information
- Edit existing student records
- Delete student records
- Search and filter students

### 2. BMI Tracking
- Record student weight and height
- Automatic BMI calculation
- BMI status classification (Severely Wasted, Wasted, Normal, Overweight, Obese)
- Historical BMI tracking

### 3. Data Logs
- View all BMI records
- Filter by date, name, gender, grade level, and BMI status
- View detailed student BMI history

### 4. Feeding Program
- Manage feeding programs
- Track program beneficiaries
- Monitor attendance

### 5. Reports
- Generate comprehensive health reports
- PDF export functionality
- Download and share reports

## User Roles

### Nutritionist
- Full access to student registration
- BMI tracking and monitoring
- Data logs management
- Feeding program administration
- Report generation

### Principal
- View-only access to reports
- Dashboard overview
- System monitoring

## Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3 (Tailwind CSS), JavaScript
- **Build Tools**: Node.js, npm

## Installation

1. **Prerequisites**
   - XAMPP or similar PHP development environment
   - Node.js and npm
   - MySQL database

2. **Setup**
   ```bash
   # Clone or extract to XAMPP htdocs
   cd c:\xampp\htdocs\capstone
   
   # Install dependencies
   npm install
   
   # Build CSS
   npm run build
   ```

3. **Database Configuration**
   - Create a database named `capstone_db`
   - Update `config/database.php` with your credentials
   - Run `config/init_db.php` to initialize tables

4. **Access the System**
   - Navigate to `http://localhost/capstone`
   - Default login credentials (if seeded)

## API Endpoints

### Students API (`/backend/api/students.php`)
- `GET` - Retrieve students list (with filters)
- `POST` - Create new student
- `PUT` - Update existing student
- `DELETE` - Delete student

### BMI Records API (`/backend/api/bmi_records.php`)
- `GET` - Retrieve BMI records (with filters)
- `POST` - Create new BMI record

### Reports API (`/backend/api/reports.php`)
- `GET` - Retrieve reports list
- `POST` - Generate new report
- `PUT` - Update report
- `DELETE` - Delete report

### Feeding Program API (`/backend/api/feeding_program.php`)
- `GET` - Retrieve programs and beneficiaries
- `POST` - Create program or add beneficiary

## Helper Functions

### PHP Helpers (`config/helpers.php`)
- `sanitizeInput()` - Clean user input
- `calculateBMI()` - Calculate BMI from weight/height
- `getBMIStatus()` - Determine BMI category
- `formatDate()` - Format dates for display
- `sendJsonResponse()` - Standardized JSON responses
- `validateRequiredFields()` - Validate form data

### JavaScript Utilities (`src/includes/utils.js`)
- `apiRequest()` - Standardized API calls
- `showMessage()` - Display notifications
- `formatDate()` - Date formatting
- `getBMIStatusClass()` - Get CSS classes for BMI status
- `calculateBMI()` - Client-side BMI calculation
- `exportTableToCSV()` - Export data to CSV

## Constants (`config/constants.php`)

### Application Settings
- `APP_NAME` - Application name
- `APP_VERSION` - Current version
- `BASE_URL` - Base URL path
- `API_URL` - API endpoint base

### BMI Categories
- Severely Wasted: < 16
- Wasted: 16 - 18.5
- Normal: 18.5 - 25
- Overweight: 25 - 30
- Obese: > 30

## Security Features

- Session-based authentication
- Role-based access control
- Input sanitization
- SQL injection prevention (prepared statements)
- XSS protection (HTML escaping)
- CSRF token support (recommended to implement)

## Development

### Build CSS
```bash
npm run build
```

### Watch for changes
```bash
npm run watch
```

## Code Quality Improvements

### Recent Refactoring (Nov 2025)
1. **Removed unnecessary HTML files** - Consolidated to PHP pages
2. **Created reusable components** - Sidebar, utilities
3. **Centralized configuration** - Constants and helpers
4. **Standardized API responses** - Consistent JSON structure
5. **Input validation** - Centralized validation functions
6. **Code organization** - Better file structure

### Best Practices
- Use prepared statements for all database queries
- Sanitize all user inputs
- Validate data on both client and server side
- Use meaningful variable and function names
- Comment complex logic
- Follow PSR coding standards for PHP

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check `config/database.php` credentials
   - Ensure MySQL service is running
   - Verify database exists

2. **CSS Not Loading**
   - Run `npm run build` to compile Tailwind CSS
   - Check `output.css` exists in src/

3. **Session Issues**
   - Clear browser cookies
   - Check PHP session configuration
   - Verify session directory has write permissions

## Future Enhancements

- [ ] Multi-language support
- [ ] Email notifications
- [ ] Advanced analytics dashboard
- [ ] Mobile responsive improvements
- [ ] Data export to multiple formats
- [ ] Automated report scheduling
- [ ] IoT sensor integration improvements
- [ ] Parent portal access

## License

Proprietary - All rights reserved

## Support

For issues and questions, contact the system administrator.

---

**Version**: 1.0.0  
**Last Updated**: November 2025  
**Maintained by**: Development Team
