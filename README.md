# Nepal Citizen Grievance Portal (NCGP)

A comprehensive web-based system for managing citizen complaints and public service grievances in Nepal municipalities.

## Features

### Citizen Features
- **User Registration & Authentication**: Secure account creation and login
- **Complaint Submission**: Submit detailed complaints with photo attachments
- **Complaint Tracking**: Real-time status updates and progress tracking
- **Category-based Complaints**: Organized by service types (Water, Electricity, Roads, etc.)
- **Profile Management**: Update personal information and contact details

### Admin Features
- **Admin Dashboard**: Overview of all complaints with key statistics
- **Complaint Management**: Update status, add responses, and manage resolution
- **Advanced Analytics**: Comprehensive reports with Chart.js visualizations
- **Performance Metrics**: Resolution rates, average response times, and trends
- **Export Functionality**: Download reports in CSV format

## Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Charts**: Chart.js for data visualization
- **Icons**: Font Awesome 6

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Instructions

1. **Clone/Download the project files**
2. **Database Setup**:
   - Run `scripts/01_create_database.sql` to create the database and tables
   - Run `scripts/02_insert_sample_data.sql` to insert sample data
   - Run `scripts/03_create_views.sql` to create analytical views

3. **Configuration**:
   - Update database credentials in `config/database.php`
   - Ensure `uploads/` directory has write permissions (755)

4. **Default Login Credentials**:
   - **Admin**: Username: `admin`, Password: `password`
   - **Citizen**: Email: `ram@email.com`, Password: `password`

## Project Structure

\`\`\`
ncgp-portal/
├── admin/                  # Admin interface
│   ├── dashboard.php      # Admin dashboard
│   ├── manage_complaints.php
│   ├── complaint_details.php
│   └── reports.php        # Analytics & reports
├── citizen/               # Citizen interface
│   ├── dashboard.php      # Citizen dashboard
│   ├── submit_complaint.php
│   ├── my_complaints.php
│   ├── complaint_details.php
│   └── profile.php
├── config/                # Configuration files
│   ├── database.php       # Database connection
│   └── session.php        # Session management
├── scripts/               # Database scripts
│   ├── 01_create_database.sql
│   ├── 02_insert_sample_data.sql
│   └── 03_create_views.sql
├── uploads/               # File uploads directory
├── index.php             # Landing page
├── login.php             # Citizen login
├── register.php          # Citizen registration
├── admin_login.php       # Admin login
└── logout.php            # Logout handler
\`\`\`

## Database Schema

### Main Tables
- **users**: Citizen information and authentication
- **admins**: Administrator accounts
- **complaints**: Complaint details and status tracking

### Key Features
- Foreign key relationships for data integrity
- Indexed columns for optimal performance
- Analytical views for reporting
- Secure password hashing

## Security Features

- Password hashing using PHP's `password_hash()`
- Session-based authentication
- SQL injection prevention with prepared statements
- File upload validation and restrictions
- Protected uploads directory

## Complaint Categories

1. Water & Sanitation
2. Electricity & Streetlights
3. Roads & Infrastructure
4. Waste Management
5. Public Facilities
6. Other Issues

## Status Workflow

1. **Pending**: Newly submitted complaints
2. **In Progress**: Under review/being addressed
3. **Resolved**: Completed and closed

## Analytics & Reporting

- Monthly complaint trends
- Category-wise performance analysis
- Resolution time distribution
- Performance metrics and KPIs
- Export functionality for data analysis

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## Contributing

This is an academic project for e-governance coursework. For improvements or bug reports, please document them appropriately.

## License

Educational use only - 6th Semester E-Governance Project

---

**Developed for**: 6th Semester E-Governance Project  
**Purpose**: Academic demonstration of citizen service portal
