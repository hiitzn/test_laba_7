import pytest
import uuid
from psycopg2.extras import RealDictCursor

def _graphql(session, query, variables=None):
    """
    Отправляет GraphQL запрос (query или mutation) и возвращает ответ в виде dict.
    При ошибках HTTP (не 200) выбрасывает AssertionError.
    """
    payload = {"query": query}
    if variables:
        payload["variables"] = variables
    response = session.post(session.base_url, json=payload)
    assert response.status_code == 200, f"HTTP error: {response.status_code}, body: {response.text}"
    return response.json()


class TestTaskManagerIntegration:
    def test_create_task_and_verify_in_db(self, api_session, db_connection):
        """Позитивный тест: создание задачи, проверка полей в таблице tasks."""
        mutation = """
        mutation CreateTask($name: String!, $description: String, $assignedUserId: Int) {
            createTask(name: $name, description: $description, assignedUserId: $assignedUserId)
        }
        """
        variables = {
            "name": "Тестовая задача",
            "description": "Описание",
            "assignedUserId": 1
        }
        result = _graphql(api_session, mutation, variables)
        assert "errors" not in result, f"GraphQL errors: {result.get('errors')}"
        task_uuid = result["data"]["createTask"]
        assert task_uuid is not None
        try:
            uuid.UUID(task_uuid)
        except ValueError:
            pytest.fail(f"Возвращённое значение не является UUID: {task_uuid}")

        cursor = db_connection.cursor(cursor_factory=RealDictCursor)
        cursor.execute(
            "SELECT id, name, description, status, assigned_user_id FROM tasks WHERE id = %s",
            (task_uuid,)
        )
        db_task = cursor.fetchone()
        cursor.close()
        assert db_task is not None, "Задача не найдена в БД"
        assert db_task["name"] == "Тестовая задача"
        assert db_task["description"] == "Описание"
        assert db_task["assigned_user_id"] == 1
        assert db_task["status"] == "TODO"

    def test_change_task_status_and_check_event(self, api_session, db_connection):
        """Позитивный тест: изменение статуса задачи, проверка обновления в tasks и появления события в event_store."""
        mutation_create = """
        mutation { createTask(name: "Задача для смены статуса", assignedUserId: 1) }
        """
        result_create = _graphql(api_session, mutation_create)
        assert "errors" not in result_create, f"GraphQL errors: {result_create.get('errors')}"
        task_uuid = result_create["data"]["createTask"]

        mutation_status = """
        mutation ChangeStatus($taskId: String!, $status: String!) {
            changeTaskStatus(taskId: $taskId, status: $status)
        }
        """
        variables = {"taskId": task_uuid, "status": "IN_PROGRESS"}
        result_status = _graphql(api_session, mutation_status, variables)
        assert "errors" not in result_status, f"GraphQL errors: {result_status.get('errors')}"
        assert result_status["data"]["changeTaskStatus"] is True

        cursor = db_connection.cursor(cursor_factory=RealDictCursor)
        cursor.execute("SELECT status FROM tasks WHERE id = %s", (task_uuid,))
        db_task = cursor.fetchone()
        assert db_task is not None
        assert db_task["status"] == "IN_PROGRESS"

        cursor.execute("""
            SELECT event_type, payload FROM event_store
            WHERE aggregate_id = %s AND event_type = 'TaskStatusUpdatedEvent'
            ORDER BY created_at DESC LIMIT 1
        """, (task_uuid,))
        event = cursor.fetchone()
        cursor.close()
        assert event is not None, "Событие TaskStatusUpdatedEvent не найдено"
        assert event["event_type"] == "TaskStatusUpdatedEvent"
        payload = event["payload"]
        assert payload["oldStatus"] == "TODO"
        assert payload["newStatus"] == "IN_PROGRESS"

    def test_filter_tasks_by_assigned_user(self, api_session, db_connection):
        """Позитивный тест: создаём задачи для user_id=1 и user_id=2, затем запрашиваем для user_id=1 и сверяем с БД."""
        result1 = _graphql(api_session, "mutation { createTask(name: \"Для user1\", assignedUserId: 1) }")
        assert "errors" not in result1
        result2 = _graphql(api_session, "mutation { createTask(name: \"Для user2\", assignedUserId: 2) }")
        assert "errors" not in result2

        query = """
        query GetTasksForUser($userId: Int) {
            tasks(assignedUserId: $userId) {
                id
                name
                assignedUserId
            }
        }
        """
        result = _graphql(api_session, query, {"userId": 1})
        assert "errors" not in result, f"GraphQL errors: {result.get('errors')}"
        tasks = result["data"]["tasks"]

        assert all(task["assignedUserId"] == 1 for task in tasks), "Найдена задача не для пользователя 1"

        cursor = db_connection.cursor()
        cursor.execute("SELECT COUNT(*) FROM tasks WHERE assigned_user_id = 1")
        db_count = cursor.fetchone()[0]
        cursor.close()
        assert len(tasks) == db_count, f"API вернул {len(tasks)} задач, в БД {db_count}"

    def test_create_task_empty_name_validation(self, api_session, db_connection):
        """Негативный тест: попытка создать задачу с name='' должна вернуть ошибку и не изменить БД."""
        mutation = "mutation { createTask(name: \"\", assignedUserId: 1) }"
        result = _graphql(api_session, mutation)

        assert "errors" in result, "Ожидалась ошибка GraphQL, но ответ без ошибок"

        cursor = db_connection.cursor()
        cursor.execute("SELECT COUNT(*) FROM tasks")
        count = cursor.fetchone()[0]
        cursor.close()
        assert count == 0, "Задача была создана, несмотря на пустое имя"

        cursor = db_connection.cursor()
        cursor.execute("SELECT COUNT(*) FROM event_store WHERE event_type = 'TaskCreatedEvent'")
        event_count = cursor.fetchone()[0]
        cursor.close()
        assert event_count == 0, "Обнаружено событие TaskCreatedEvent"

    def test_change_status_nonexistent_task(self, api_session, db_connection):
        """Негативный тест: попытка изменить статус задачи с несуществующим UUID."""
        fake_uuid = "00000000-0000-0000-0000-000000000000"
        mutation = """
        mutation ChangeStatus($taskId: String!, $status: String!) {
            changeTaskStatus(taskId: $taskId, status: $status)
        }
        """
        result = _graphql(api_session, mutation, {"taskId": fake_uuid, "status": "DONE"})

        assert "errors" in result, "Ожидалась ошибка GraphQL, но ответ без ошибок"

        cursor = db_connection.cursor()
        cursor.execute("SELECT COUNT(*) FROM event_store WHERE aggregate_id = %s", (fake_uuid,))
        count = cursor.fetchone()[0]
        cursor.close()
        assert count == 0, f"В event_store обнаружены события для несуществующей задачи {fake_uuid}"
