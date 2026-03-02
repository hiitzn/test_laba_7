# Task Manager

A modern, dockerized task management application built with Symfony, PHP, and PostgreSQL. The project demonstrates clean architecture, testability, and separation of concerns.

## Architecture
- **Domain Layer**: Contains the core business logic, domain models (Task, User), domain events, and repository interfaces. Framework-independent.
- **Application Layer**: Implements business use cases using CQRS (Command Query Responsibility Segregation). Commands and queries are dispatched via Symfony Messenger.
- **Infrastructure Layer**: Handles persistence (Doctrine ORM), GraphQL resolvers, external API clients, and event storage.

### Key Patterns
- **Event Sourcing**: Domain events (e.g., TaskCreatedEvent, TaskStatusUpdatedEvent) are recorded and dispatched to an append-only event store.
- **Factory Pattern**: Used for creating and validating Task aggregates.
- **Strategy Pattern**: User synchronization is abstracted via strategies for easy extension.

## Technology Stack
- PHP 8.4 / Symfony 7
- PostgreSQL 16
- GraphQL (OverblogGraphQLBundle)
- Doctrine ORM
- Symfony Messenger
- PHPUnit
- Docker & Docker Compose

## Getting Started
If you see errors or missing dependencies when opening files, run:
```sh
composer install
```
This will install all required PHP packages from composer.json and composer.lock.

1. **Build and start containers:**
   ```sh
   docker compose up -d --build
   ```
2. **Synchronize users from external API:**
   ```sh
   docker compose exec app php bin/console app:sync-users
   ```
   To check if synchronization was successful:
   ```sh
   docker compose exec database psql -U app -d app -c "SELECT external_id, name, email FROM users;"
   ```

   **WARNING** If you get errors about missing tables, first generate migration files:
   ```sh
   docker compose exec app php bin/console make:migrate
   ```
   Then run migrations:
   ```sh
   docker compose exec app php bin/console doctrine:migrations:migrate -n
   ```

- Application: [http://localhost:8000](http://localhost:8000)
- GraphiQL: [http://localhost:8000/graphiql](http://localhost:8000/graphiql)

## GraphQL API Reference

This application provides a comprehensive GraphQL API for task management. Access the GraphQL playground at [http://localhost:8000/graphiql](http://localhost:8000/graphiql).

### Queries

#### 1. Get All Tasks
Retrieve all tasks in the system. Returns tasks with full details.

```graphql
query GetAllTasks {
  tasks {
    id
    name
    description
    status
    assignedUserId
  }
}
```

**Response:**
```json
{
  "data": {
    "tasks": [
      {
        "id": "019cae53-cd16-7476-a116-118159a43ef8",
        "name": "Implement authentication",
        "description": "Add JWT authentication",
        "status": "IN_PROGRESS",
        "assignedUserId": 1
      }
    ]
  }
}
```

#### 2. Get Tasks by Assigned User
Retrieve only tasks assigned to a specific user.

```graphql
query GetTasksByUser {
  tasks(assignedUserId: 1) {
    id
    name
    status
    user {
      name
      email
    }
  }
}
```

**Parameters:**
- `assignedUserId` (Integer): The ID of the user

#### 3. Get Task History (Event Sourcing)
Retrieve all events related to a specific task, showing the complete audit trail of changes.

> **Note:** In place of `taskId: "..."`, paste the UUID of the task you want to inspect. You can get the UUID from the result of the tasks query.

```graphql
query TaskHistory {
  taskHistory(taskId: "019cae53-cd16-7476-a116-118159a43ef8") {
    eventType
    payload
    createdAt
  }
}
```

**Parameters:**
- `taskId` (UUID): The unique identifier of the task

**Example Response:**
```json
{
  "data": {
    "taskHistory": [
      {
        "eventType": "TaskCreatedEvent",
        "payload": {
          "name": "Fix bug #42",
          "description": "NullPointerException",
          "assignedUserId": 2
        },
        "createdAt": "2026-03-02T10:30:00+00:00"
      },
      {
        "eventType": "TaskStatusUpdatedEvent",
        "payload": {
          "status": "IN_PROGRESS"
        },
        "createdAt": "2026-03-02T10:35:00+00:00"
      }
    ]
  }
}
```

### Mutations

#### 1. Create Task
Create a new task with required name and optional description and assignee.

```graphql
mutation CreateTask {
  createTask(
    name: "Implement logging system",
    description: "Add comprehensive logging with different log levels",
    assignedUserId: 1
  )
}
```

**Parameters:**
- `name` (String, required): Task name
- `description` (String, optional): Detailed task description
- `assignedUserId` (Integer, optional): User ID to assign the task

**Minimal Example:**
```graphql
mutation CreateTaskMinimal {
  createTask(name: "Quick task")
}
```

#### 2. Change Task Status
Update the status of an existing task. Available statuses: `TODO`, `IN_PROGRESS`, `DONE`.

```graphql
mutation ChangeTaskStatus {
  changeTaskStatus(
    taskId: "019cae53-cd16-7476-a116-118159a43ef8",
    status: "IN_PROGRESS"
  )
}
```

**Parameters:**
- `taskId` (UUID, required): The unique identifier of the task
- `status` (String, required): New task status - one of: `TODO`, `IN_PROGRESS`, `DONE`

### Complete Workflow Example

```graphql
# Step 1: Create a new task
mutation CreateTask{
  createTask(
    name: "API Documentation",
    description: "Write comprehensive API docs",
    assignedUserId: 1
  )
}

# Step 2: Retrieve all tasks to find the newly created task ID
query GetAllTask{
  tasks(assignedUserId: 1) {
    id
    name
    status
    user {
      name
      email
    }
  }
}

# Step 3: Update task status (use the ID from Step 2)
mutation ChangeTaskStatus{
  changeTaskStatus(
    taskId: "{id}",
    status: "IN_PROGRESS"
  )
}

# Step 4: View complete history of changes for the task
query TaskHistory{
  taskHistory(taskId: "{id}") {
    eventType
    payload
    createdAt
  }
}
```

You can copy and paste the entire block below into the GraphiQL interface:
``` 
query GetAllTask{
  tasks {
    id
    name
    description
    status
    assignedUserId
  }
}

mutation CreateTask {
  createTask(
    name: "First task API",
    description: "Test GraphiQL",
    assignedUserId: 1
  )
}

mutation CreateTaskMinimal {
  createTask(name: "Minimal Task")
}

mutation ChangeStatus {
  changeTaskStatus(
    taskId: "{uuid}",
    status: "IN_PROGRESS"
  )
}

query GetTasksByUser {
  tasks(assignedUserId: 1) {
    id
    name
    status
    user {
      name
      email
    }
  }
}

query TaskHistory {
  taskHistory(taskId: "{uuid}") {
    eventType
    payload
    createdAt
  }
}
```

### Event Sourcing Architecture

Every operation on a task generates domain events that are recorded in the event store:

- **TaskCreatedEvent**: Triggered when a new task is created
- **TaskStatusUpdatedEvent**: Triggered when task status changes

These events maintain a complete audit trail and enable reconstruction of task state at any point in time.

## Running Tests
Run unit tests with:
```sh
docker compose exec app php bin/phpunit
```