# Project Management System API

A comprehensive Laravel-based Project Management System with REST API, featuring authentication, role-based access control, task management, notifications, and comprehensive testing.

## Features

- **Authentication & Authorization**: JWT-based authentication with role-based access control (Admin, Manager, User)
- **Project Management**: Full CRUD operations for projects (Admin only)
- **Task Management**: Task creation, assignment, and status tracking
- **Comments System**: Task commenting functionality
- **Notifications**: Email notifications for task assignments (queued)
- **Caching**: Optimized project listings with cache invalidation
- **Middleware**: Custom logging and role-checking middleware
- **Services & Traits**: Reusable business logic and query scopes
- **Comprehensive Testing**: 85%+ test coverage with feature and unit tests

## Tech Stack

- **Framework**: Laravel 10.x
- **Authentication**: Laravel Sanctum
- **Database**: MySQL
- **Queue**: Database driver
- **Cache**: File driver
- **Testing**: PHPUnit with Feature & Unit tests

## Installation & Setup

### Prerequisites
- PHP 8.1+
- Composer
- MySQL
- Laragon (or similar local development environment)

### Installation Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd project-management-system
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database**
   Update `.env` file with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=project_management_system
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Run migrations and seeders**
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Start the development server**
   ```bash
   php artisan serve
   ```

7. **Start the queue worker** (for notifications)
   ```bash
   php artisan queue:work
   ```

## Seeded Data

The system comes pre-populated with:
- **3 Admins**: Full system access
- **3 Managers**: Task management capabilities
- **5 Users**: Basic task assignment and commenting
- **5 Projects**: Sample projects with various statuses
- **10 Tasks**: Distributed across projects and users
- **10 Comments**: Sample task discussions

## API Documentation

### Authentication Endpoints

| Method | Endpoint | Description | Access |
|--------|----------|-------------|---------|
| POST | `/api/register` | User registration | Public |
| POST | `/api/login` | User login | Public |
| POST | `/api/logout` | User logout | Authenticated |
| GET | `/api/me` | Get user profile | Authenticated |

### Project Endpoints

| Method | Endpoint | Description | Access |
|--------|----------|-------------|---------|
| GET | `/api/projects` | List all projects | Authenticated |
| GET | `/api/projects/{id}` | Get project details | Authenticated |
| POST | `/api/projects` | Create project | Admin only |
| PUT | `/api/projects/{id}` | Update project | Admin only |
| DELETE | `/api/projects/{id}` | Delete project | Admin only |

### Task Endpoints

| Method | Endpoint | Description | Access |
|--------|----------|-------------|---------|
| GET | `/api/projects/{project_id}/tasks` | List project tasks | Authenticated |
| GET | `/api/tasks/{id}` | Get task details | Authenticated |
| POST | `/api/projects/{project_id}/tasks` | Create task | Manager only |
| PUT | `/api/tasks/{id}` | Update task | Manager/Assigned user |
| DELETE | `/api/tasks/{id}` | Delete task | Manager only |

### Comment Endpoints

| Method | Endpoint | Description | Access |
|--------|----------|-------------|---------|
| GET | `/api/tasks/{task_id}/comments` | List task comments | Authenticated |
| POST | `/api/tasks/{task_id}/comments` | Add comment | Authenticated |

## Authentication

The API uses Laravel Sanctum for authentication. Include the Bearer token in the Authorization header:

```
Authorization: Bearer {your-token-here}
```

## Role-Based Access Control

### Admin
- Full project CRUD operations
- View all projects and tasks
- Cannot be assigned tasks

### Manager
- Create, update, and delete tasks
- Update any task regardless of assignment
- Can be assigned tasks
- View all projects and tasks

### User
- Can only update tasks assigned to them
- Add comments to any task
- View all projects and tasks

## Testing

### Test Database Setup

Before running tests, ensure you have a separate test database configured:

1. **Create test database**
   ```bash
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS project_management_system_test;"
   ```

2. **Create `.env.testing` file** (already included in project)
   ```env
   APP_NAME=Laravel
   APP_ENV=testing
   APP_KEY=base64:JpIp5yziB0uFbJ2yLZikInJvMV1J/CL1jI6dCf6g5r0=
   APP_DEBUG=true
   APP_URL=http://localhost

   LOG_CHANNEL=stack
   LOG_DEPRECATIONS_CHANNEL=null
   LOG_LEVEL=debug

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=project_management_system_test
   DB_USERNAME=root
   DB_PASSWORD=

   BROADCAST_DRIVER=log
   CACHE_DRIVER=array
   FILESYSTEM_DISK=local
   QUEUE_CONNECTION=sync
   SESSION_DRIVER=array

   MAIL_MAILER=array
   ```

### Running Tests

Run the comprehensive test suite:

```bash
# Run all tests
php artisan test

# Run with coverage (requires Xdebug)
php artisan test --coverage

# Run specific test types
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit
```

### Test Database Behavior

**Important**: Tests use a separate database and create fresh data for each test:
- **Main Database**: `project_management_system` (contains seeded data for development)
- **Test Database**: `project_management_system_test` (clean slate for each test)
- Tests use **factories** to create test data, not seeders
- Each test starts with an empty database for isolation and reliability

### Test Coverage
- **Feature Tests**: Authentication, Projects, Tasks, Comments
- **Unit Tests**: TaskAssignmentService business logic
- **Coverage**: 85%+ across controllers and services
- **Total**: 32 tests with 161 assertions

## Architecture

### Models & Relationships
- **User**: hasMany(Project, Task, Comment)
- **Project**: belongsTo(User), hasMany(Task)
- **Task**: belongsTo(Project, User), hasMany(Comment)
- **Comment**: belongsTo(Task, User)

### Services
- **TaskAssignmentService**: Handles task assignment logic with validation

### Traits
- **CommonQueryScopes**: Reusable query scopes for filtering and searching

### Middleware
- **CheckRole**: Role-based authorization
- **LogUserActivity**: User activity logging

### Notifications
- **TaskAssigned**: Queued email notification for task assignments

## Caching Strategy

- Project listings are cached for 1 hour
- Cache is invalidated on project create/update/delete operations
- Uses Laravel's built-in cache facade with file driver

## Queue System

- Uses database queue driver for reliability
- TaskAssigned notifications are queued for performance
- Run `php artisan queue:work` to process jobs

## Error Handling

- Consistent JSON error responses
- Proper HTTP status codes
- Validation error messages
- Exception handling for edge cases

## Security Features

- CSRF protection disabled for API routes
- Rate limiting on API routes
- Input validation and sanitization
- Role-based authorization
- Secure password hashing

## Development Notes

- Follow Laravel best practices and coding standards
- Use factories and seeders for test data
- Implement proper error handling and logging
- Maintain high test coverage
- Use meaningful commit messages

## Postman Collection

Import the included Postman collection (`postman_collection.json`) to test all API endpoints with pre-configured requests and authentication.

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).