# 🛡️ Uptime Sentinel

![PHP](https://img.shields.io/badge/PHP-8.2-777bb4.svg?style=flat-square&logo=php)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-15-336791.svg?style=flat-square&logo=postgresql)
![RabbitMQ](https://img.shields.io/badge/RabbitMQ-3-ff6600.svg?style=flat-square&logo=rabbitmq)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ed.svg?style=flat-square&logo=docker)

A high-performance, **event-driven** website monitoring system with real-time Telegram notifications. Built with a focus on scalability, reliability, and clean architecture.

---
## Telegram Bot

👉 https://t.me/UptimeSentinel_PHP_Bot
Use this bot to monitor website uptime.

## 🚀 Key Features

* **Asynchronous Monitoring:** Leveraging RabbitMQ to decouple website checks from the main application logic.
* **Smart Alerting:** Intelligent status change detection (Online ↔ Offline) to minimize notification noise.
* **High Precision:** Uses monotonic high-resolution timers to measure response times accurately.
* **Containerized:** Fully Dockerized environment for consistent deployment across different platforms.

## 🛠 Tech Stack

* **Language:** PHP 8.2+
* **Core:** [PHP-DI](https://php-di.org/) (Dependency Injection), [Guzzle](https://docs.guzzlephp.org/) (HTTP Client)
* **Message Broker:** RabbitMQ (AMQP Protocol)
* **Database:** PostgreSQL 15
* **Infrastructure:** Docker & Docker Compose

## 🏗 System Architecture

The project follows a **microservices pattern**, splitting responsibilities into specialized independent processes:

1.  **Bot Service:** Manages user registration, command processing, and manual URL management.
2.  **Scheduler:** A heartbeat process that scans the database and dispatches check tasks every 120 seconds.
3.  **Worker Service:** An independent consumer that executes HTTP requests, evaluates results, and sends alerts.
4.  **Message Bus (RabbitMQ):** Facilitates communication between the Scheduler/Bot and the Workers.

## Data Flow & Logic
```mermaid
graph TD
    User((User)) -->|Telegram| Bot[Bot Process]
    Bot -->|Persistence| DB[(PostgreSQL)]
    Bot -->|Immediate Task| RMQ{RabbitMQ}
    
    Scheduler[Scheduler Process] -->|Every 2 min| DB
    Scheduler -->|Batch Job Dispatch| RMQ
    
    RMQ -->|Job Delivery| Worker[Worker Process]
    Worker -->|HTTP Health Check| Target((Target Websites))
    Worker -->|Update Status| DB
    Worker -->|Send Alert| Bot
```
## ⚙️Configuration
1. Create a .env file in the root directory:
```env
TELEGRAM_TOKEN=your_bot_token_here

DB_HOST=db
DB_PORT=5432
DB_DATABASE=uptime_bot
DB_USERNAME=user
DB_PASSWORD=password

RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=user
RABBITMQ_PASS=password

QUEUE_NAME=uptime_checks
```

## 🚦 **Getting Started**
1. Launch Infrastructure
   Build and start all services in detached mode:
```bash
docker-compose up -d --build
```
2. Initialize Database
   Run migrations to set up the schema:
```bash
   docker-compose exec bot php vendor/bin/doctrine-migrations migrate
```

## 🤖 **Bot Interface**

Interact with the system via Telegram using these commands:

* /start — Initialize your profile.

* /add <url> — Register a new website for 24/7 monitoring.

* /list — View your monitoring dashboard and current site statuses.

## 🔧 Maintenance & Debugging

Use these commands to monitor, manage, and scale your monitoring system:

| Task | Command |
| :--- | :--- |
| **View Worker Logs** | `docker-compose logs -f worker` |
| **Check Scheduler Status** | `docker-compose logs -f scheduler` |
| **Restart Services** | `docker-compose restart` |
| **Scale Workers** | `docker-compose up -d --scale worker=3` |
| **Purge Task Queue** | `docker-compose exec rabbitmq rabbitmqctl purge_queue uptime_checks` |
| **View DB Shell** | `docker-compose exec db psql -U user -d uptime_bot` |