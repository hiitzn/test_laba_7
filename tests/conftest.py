import pytest
import requests
import psycopg2
import os
import subprocess
from psycopg2.extras import RealDictCursor

os.environ['PGCLIENTENCODING'] = 'UTF8'

@pytest.fixture(scope="session")
def api_base_url():
    return "http://localhost:8000"

@pytest.fixture(scope="session")
def login_url():
    return "http://localhost:8000/api/login_check"

@pytest.fixture(scope="session", autouse=True)
def setup_environment():
    """Автоматическая подготовка окружения перед тестами"""
    subprocess.run(
        ["docker", "exec", "task-manager-app-1", "php", "bin/console",
         "doctrine:migrations:migrate", "--no-interaction"],
        check=True
    )
    subprocess.run(
        ["docker", "exec", "task-manager-app-1", "php", "bin/console",
         "lexik:jwt:generate-keypair", "--skip-if-exists"],
        check=True
    )

@pytest.fixture(scope="session")
def db_connection():
    for var in ['PGPASSWORD', 'PGPASSFILE', 'PGUSER', 'PGHOST', 'PGPORT']:
        os.environ.pop(var, None)
    conn = psycopg2.connect(
        host="127.0.0.1",
        port=5434,
        dbname="app",
        user="app",
        password="ChangeMe"
    )
    yield conn
    conn.close()

@pytest.fixture(scope="session", autouse=True)
def setup_users(db_connection, setup_environment):  # ← зависит от setup_environment
    """Создание тестовых пользователей если их нет"""
    cursor = db_connection.cursor()
    cursor.execute("""
        INSERT INTO users (id, external_id, name, email, password, roles)
        VALUES 
            (gen_random_uuid(), 1, 'Leanne Graham', 'Sincere@april.biz', 
             '$2y$13$rHQTfkQ/xeOZ9hN7E2tiNuFhhuWRDx20omKjaPzJC5reDQBgbwCAe', '["ROLE_USER"]'),
            (gen_random_uuid(), 2, 'Ervin Howell', 'Shanna@melissa.tv', 
             '$2y$13$rHQTfkQ/xeOZ9hN7E2tiNuFhhuWRDx20omKjaPzJC5reDQBgbwCAe', '["ROLE_USER"]')
        ON CONFLICT DO NOTHING
    """)
    db_connection.commit()
    cursor.close()

@pytest.fixture
def clear_db(db_connection):
    """Очистка таблиц tasks и event_store для изоляции тестов"""
    cursor = db_connection.cursor()
    cursor.execute("SET session_replication_role = 'replica';")
    cursor.execute("TRUNCATE TABLE tasks, event_store RESTART IDENTITY CASCADE;")
    cursor.execute("SET session_replication_role = 'origin';")
    db_connection.commit()
    cursor.close()
    yield

@pytest.fixture(scope="session")
def auth_token(login_url, setup_users):  # ← зависит от setup_users
    """Получение JWT токена для пользователя-администратора (external_id=1)"""
    response = requests.post(login_url, json={
        "username": "Sincere@april.biz",
        "password": "password123"
    })
    assert response.status_code == 200, f"Failed to get JWT token: {response.text}"
    token = response.json().get("token")
    assert token, "Token not found in response"
    return token

@pytest.fixture
def api_session(api_base_url, auth_token, clear_db):
    session = requests.Session()
    session.headers.update({
        "Authorization": f"Bearer {auth_token}",
        "Content-Type": "application/json"
    })
    session.base_url = api_base_url
    yield session
