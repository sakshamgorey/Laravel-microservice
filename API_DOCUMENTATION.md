# Task Management API

A Laravel microservice for managing tasks with API key authentication.

## Authentication

All endpoints require authentication using Laravel Sanctum API tokens. Include the token in the Authorization header:

```
Authorization: Bearer YOUR_API_TOKEN
```

## Endpoints

### 1. Create Task
**POST** `/api/tasks`

Creates a new task.

**Request Body:**
```json
{
    "title": "Task Title",
    "description": "Task description (optional)",
    "status": "pending" // optional, defaults to "pending"
}
```

**Response:**
```json
{
    "data": {
        "id": 1,
        "title": "Task Title",
        "description": "Task description",
        "status": "pending",
        "created_at": "2025-09-12T16:40:14.000000Z",
        "updated_at": "2025-09-12T16:40:14.000000Z"
    }
}
```

### 2. List Tasks
**GET** `/api/tasks`

Retrieves a list of tasks with optional filtering and pagination.

**Query Parameters:**
- `status` (optional): Filter by status (`pending`, `in_progress`, `completed`)
- `per_page` (optional): Number of items per page (default: 15)

**Response:**
```json
{
    "data": [
        {
            "id": 1,
            "title": "Task Title",
            "description": "Task description",
            "status": "pending",
            "created_at": "2025-09-12T16:40:14.000000Z",
            "updated_at": "2025-09-12T16:40:14.000000Z"
        }
    ],
    "links": {
        "first": "http://localhost/api/tasks?page=1",
        "last": "http://localhost/api/tasks?page=1",
        "prev": null,
        "next": null
    },
    "meta": {
        "current_page": 1,
        "from": 1,
        "last_page": 1,
        "per_page": 15,
        "to": 1,
        "total": 1
    }
}
```

### 3. Update Task
**PUT** `/api/tasks/{id}`

Updates an existing task. All fields are optional.

**Request Body:**
```json
{
    "title": "Updated Title",
    "description": "Updated description",
    "status": "in_progress"
}
```

**Response:**
```json
{
    "data": {
        "id": 1,
        "title": "Updated Title",
        "description": "Updated description",
        "status": "in_progress",
        "created_at": "2025-09-12T16:40:14.000000Z",
        "updated_at": "2025-09-12T16:40:14.000000Z"
    }
}
```

### 4. Update Task Status
**PATCH** `/api/tasks/{id}/status`

Updates only the status of a task.

**Request Body:**
```json
{
    "status": "completed"
}
```

**Response:**
```json
{
    "data": {
        "id": 1,
        "title": "Task Title",
        "description": "Task description",
        "status": "completed",
        "created_at": "2025-09-12T16:40:14.000000Z",
        "updated_at": "2025-09-12T16:40:14.000000Z"
    }
}
```

### 5. Delete Task
**DELETE** `/api/tasks/{id}`

Deletes a task.

**Response:**
```json
{
    "message": "Task deleted successfully"
}
```

## Status Values

Tasks can have one of the following statuses:
- `pending` (default)
- `in_progress`
- `completed`

## Error Responses

### 401 Unauthorized
```json
{
    "message": "Unauthenticated."
}
```

### 404 Not Found
```json
{
    "message": "No query results for model [App\\Models\\Task] {id}"
}
```

### 422 Validation Error
```json
{
    "message": "The title field is required.",
    "errors": {
        "title": ["The title field is required."]
    }
}
```

## Getting an API Token

To get an API token, you need to:

1. Create a user in the system
2. Generate a token for that user

Example using Laravel Tinker:
```php
$user = \App\Models\User::create([
    'name' => 'API User',
    'email' => 'api@example.com',
    'password' => bcrypt('password')
]);

$token = $user->createToken('api-token')->plainTextToken;
echo $token;
```

## Testing

Run the test suite:
```bash
php artisan test
```

Run only the Task API tests:
```bash
php artisan test --filter=TaskApiTest
```

