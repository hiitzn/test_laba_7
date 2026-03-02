
mutation CreateTask {
  createTask(
    name: "First task API",
    description: "Test GraphiQL",
    assignedUserId: 1
  )
}

query GetAllTask{
  tasks {
    id
    name
    description
    status
    assignedUserId
  }
}

query TaskHistory {
  taskHistory(taskId: "1") {
    eventType
    payload
    createdAt
  }
}

![alt text](image-1.png)