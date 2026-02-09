# JEE Main CBT Simulator

A realistic Computer-Based Test (CBT) platform for JEE Main exam practice, built with PHP and MySQL. This simulator replicates the actual JEE Main exam environment with real-time timer, question palette, and detailed result analytics.

## 🚀 Features

- **Real-time Timer**: Auto-submit functionality when time expires
- **Interactive Question Palette**: 5 color-coded states for easy navigation
  - Not Visited (Gray)
  - Not Answered (Red)
  - Answered (Green)
  - Marked for Review (Purple)
  - Answered & Marked for Review (Purple with check)
- **Subject-wise Organization**: Physics, Chemistry, and Mathematics sections
- **Detailed Results**: Subject-wise score breakdown and performance analytics
- **Admin Panel**: Test and question management with CSV import support
- **Student Dashboard**: Track progress, view results, and take tests
- **Responsive Design**: Built with Tailwind CSS

## 📋 Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Web browser (Chrome, Firefox, Safari, Edge)

## 🛠️ Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/improperboy/exam.git
   cd exam
   ```

2. **Database Setup**
   - Create a new MySQL database
   - Import the database schema:
     ```bash
     mysql -u your_username -p your_database_name < database/jee_cbt_simulator.sql
     ```

3. **Configure Database Connection**
   - Copy the example configuration file:
     ```bash
     cp config/config.php.example config/config.php
     ```
     Or on Windows:
     ```bash
     copy config\config.php.example config\config.php
     ```
   - Edit `config/config.php` and update your database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'your_database_name');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     define('BASE_URL', 'http://localhost/exam/');
     ```
   - **Important**: Never commit `config/config.php` to git (it's already in .gitignore)

4. **Set Permissions**
   - Make sure the `uploads/` directory is writable:
     ```bash
     chmod 755 uploads/
     ```

5. **Access the Application**
   - Place the project in your web server's document root
   - Access via: `http://localhost/exam/`

## 👤 Default Login Credentials

### Admin
- **Username**: admin
- **Password**: (Check database after import)

### Student
- Register a new account through the student portal

## 📁 Project Structure

```
exam/
├── admin/              # Admin portal
│   ├── index.php      # Admin dashboard
│   ├── login.php      # Admin login
│   ├── manage-tests.php    # Test management
│   ├── import-questions.php # CSV question import
│   └── results.php    # View all results
├── student/           # Student portal
│   ├── index.php      # Student dashboard
│   ├── login.php      # Student login
│   ├── register.php   # Student registration
│   ├── exam.php       # Exam interface
│   └── results.php    # Student results
├── config/            # Configuration files
│   ├── config.php     # Database configuration
│   └── auth.php       # Authentication functions
├── database/          # Database schema
│   └── jee_cbt_simulator.sql
├── assets/            # CSS, JS, and images
├── uploads/           # Uploaded files (excluded from git)
└── index.php          # Landing page
```

## 💡 Usage

### For Students
1. Register/Login through the student portal
2. Select an available test from the dashboard
3. Begin the exam - use the question palette to navigate
4. Mark questions for review if needed
5. Submit the test manually or wait for auto-submit
6. View detailed results with subject-wise breakdown

### For Admins
1. Login through the admin portal
2. **Create Tests**: Set test name, duration, and activate/deactivate
3. **Import Questions**: Use CSV file to bulk import questions
4. **Manage Questions**: Edit or delete existing questions
5. **View Results**: Monitor student performance and analytics

## 📊 CSV Import Format

For importing questions via CSV:

```csv
test_id,subject,question,option_a,option_b,option_c,option_d,correct_answer
1,Physics,"What is the SI unit of force?",Newton,Joule,Watt,Pascal,A
1,Chemistry,"Symbol for Gold?",Au,Ag,Fe,Cu,A
1,Mathematics,"Value of π?",3.14,2.71,1.41,1.73,A
```

## 🔧 Technologies Used

- **Backend**: PHP (Procedural)
- **Database**: MySQL
- **Frontend**: HTML5, Tailwind CSS
- **JavaScript**: Vanilla JS for timer and interactivity
- **Web Server**: Apache with .htaccess

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## 📝 License

This project is open source and available under the [MIT License](LICENSE).

## 👨‍💻 Author

**Anshoo (improperboy)**
- GitHub: [@improperboy](https://github.com/improperboy)

## 🐛 Known Issues

- None at the moment. Please report any bugs via GitHub issues.

## 📮 Support

For support, please open an issue on the GitHub repository or contact the author.

---

**Made with ❤️ for JEE aspirants**
