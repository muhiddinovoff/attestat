# Easy Quizzy - Lightweight Quiz Platform

Easy Quizzy is a lightweight web-based quiz platform that allows teachers, trainers, and students to create, share, and take quizzes quickly. The MVP focuses on simplifying quiz creation and participation with minimal setup.

## 🚀 Features

### Core Features (MVP)
- **User Roles**: Creator (Teacher/Admin) and Participant (Student)
- **Quiz Creation**: Add, edit, and delete questions with multiple-choice or true/false support
- **Quiz Participation**: Simple interface to join quizzes via unique codes
- **Scoring & Feedback**: Automatic grading with immediate results display
- **Basic Data Storage**: MySQL database for quizzes and results

### User Experience
- **Modern UI**: Clean, responsive design that works on all devices
- **Real-time Preview**: See quiz changes as you create them
- **Timer Support**: Built-in countdown timer for timed quizzes
- **Anonymous Participation**: Guests can take quizzes without accounts
- **Instant Results**: Immediate scoring and feedback after submission

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Styling**: Custom CSS with CSS Variables
- **Icons**: Font Awesome 6.0
- **Responsive Design**: Mobile-first approach

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser with JavaScript enabled

## 🚀 Installation

### 1. Clone or Download
```bash
git clone <repository-url>
cd easy-quizzy
```

### 2. Database Setup
1. Create a MySQL database named `easy_quizzy`
2. Import the database schema:
```bash
mysql -u root -p easy_quizzy < database.sql
```

### 3. Configuration
1. Edit `includes/config.php` with your database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'easy_quizzy');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

2. Update the application URL if needed:
```php
define('APP_URL', 'http://your-domain.com/easy-quizzy');
```

### 4. Web Server Setup
1. Place the project in your web server's document root
2. Ensure PHP has write permissions for session handling
3. Configure your web server to handle PHP files

### 5. Test Installation
1. Navigate to your project URL
2. Register a new account (Creator role)
3. Create a test quiz
4. Test the quiz creation and participation flow

## 📖 Usage Guide

### For Teachers/Creators

#### Creating a Quiz
1. **Login** to your account (Creator role)
2. **Navigate** to "Create Quiz" from the dashboard
3. **Fill in** quiz details:
   - Title and description
   - Duration in minutes
4. **Add Questions**:
   - Click "Add Question" for each question
   - Choose question type (Multiple Choice or True/False)
   - Enter question text and options
   - Mark the correct answer
5. **Preview** your quiz in real-time
6. **Save** the quiz to get a unique quiz code

#### Sharing Quizzes
- **Quiz Code**: Share the generated code with students
- **Direct Link**: Students can use the quiz code to join
- **Dashboard**: Monitor quiz attempts and results

#### Managing Results
- View individual participant scores
- See overall quiz statistics
- Export results (future enhancement)

### For Students/Participants

#### Joining a Quiz
1. **Get the quiz code** from your teacher
2. **Navigate** to "Join Quiz" or use the home page form
3. **Enter the code** and click "Find Quiz"
4. **Review quiz details** and click "Start Quiz"
5. **Answer questions** within the time limit
6. **Submit answers** to see immediate results

#### Taking Quizzes
- **Timer**: Watch the countdown timer
- **Navigation**: Use Previous/Next buttons
- **Progress**: See which questions you've answered
- **Review**: Change answers before final submission

## 🗄️ Database Schema

### Tables
- **users**: User accounts and roles
- **quizzes**: Quiz information and settings
- **questions**: Individual quiz questions
- **answer_options**: Multiple choice and true/false options
- **quiz_attempts**: Participant quiz attempts
- **participant_answers**: Individual question responses

### Key Relationships
- Users can create multiple quizzes (Creator role)
- Quizzes contain multiple questions
- Questions have multiple answer options
- Participants can attempt quizzes multiple times
- All answers are tracked for analytics

## 🎨 Customization

### Styling
- Modify `css/style.css` to change colors, fonts, and layout
- CSS variables are defined in `:root` for easy theming
- Responsive breakpoints are set for mobile, tablet, and desktop

### Functionality
- Add new question types in `js/main.js`
- Extend the database schema for additional features
- Modify PHP files for custom business logic

## 🔒 Security Features

- **Password Hashing**: Bcrypt password encryption
- **SQL Injection Protection**: Prepared statements throughout
- **XSS Prevention**: Input sanitization and output escaping
- **Session Management**: Secure session handling
- **Role-based Access**: Creator/participant permissions

## 🚧 Future Enhancements

### Planned Features
- Advanced question types (fill-in-the-blank, essay)
- Detailed analytics and reporting
- Gamification features (leaderboards, badges)
- Integration with external learning systems (LMS)
- Mobile app development

### Technical Improvements
- API endpoints for mobile apps
- Real-time collaboration features
- Advanced search and filtering
- Bulk quiz import/export
- Multi-language support

## 🐛 Troubleshooting

### Common Issues

#### Database Connection
- Verify database credentials in `config.php`
- Ensure MySQL service is running
- Check database permissions

#### Quiz Creation Issues
- Verify PHP has write permissions
- Check browser console for JavaScript errors
- Ensure all required fields are filled

#### Quiz Participation Issues
- Verify quiz code is correct and active
- Check if quiz has questions
- Ensure JavaScript is enabled

### Debug Mode
Enable error reporting in `config.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📱 Browser Support

- **Chrome**: 80+
- **Firefox**: 75+
- **Safari**: 13+
- **Edge**: 80+
- **Mobile browsers**: iOS Safari 13+, Chrome Mobile 80+

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🆘 Support

For support and questions:
- Check the troubleshooting section
- Review the code comments
- Create an issue in the repository
- Contact the development team

## 🎯 Roadmap

### Phase 1 (Current - MVP)
- ✅ Basic quiz creation and participation
- ✅ User authentication and roles
- ✅ Multiple choice and true/false questions
- ✅ Real-time quiz preview
- ✅ Basic scoring and results

### Phase 2 (Next)
- Advanced question types
- Enhanced analytics
- Quiz templates
- Bulk operations

### Phase 3 (Future)
- Mobile applications
- API development
- Advanced integrations
- Enterprise features

---

**Easy Quizzy** - Making quiz creation and participation simple and effective! 🎓✨
