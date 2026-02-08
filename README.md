# String Art Generation System

An internal tool to generate circular string art from uploaded photos using Laravel 12 and Python.

## Requirements

- PHP 8.2+
- Composer
- Python 3.x
- Redis
- MySQL

## Setup

1.  **Clone the repository** (if applicable)
2.  **Install PHP dependencies**:
    ```bash
    composer install
    ```
3.  **Install Python dependencies**:
    ```bash
    pip install -r requirements.txt
    ```
4.  **Configure Environment**:
    -   Copy `.env.example` to `.env`.
    -   Set database credentials (`DB_*`).
    -   Set `QUEUE_CONNECTION=redis`.
5.  **Generate Key & Migrate**:
    ```bash
    php artisan key:generate
    php artisan migrate
    php artisan storage:link
    ```

## Running the Application

1.  **Start Redis Server** (Ensure it's running).
2.  **Start Queue Worker** (Important for processing images):
    ```bash
    php artisan queue:work
    ```
3.  **Start Dev Server**:
    ```bash
    php artisan serve
    ```
4.  Visit `http://localhost:8000` to upload an image.

## Architecture

-   **Laravel**: Handles HTTP requests, file uploads, and queue dispatching.
-   **Redis**: Queues the string art processing jobs.
-   **Python**: Executes the greedy algorithm to generate the string path.
    -   Located in `python/art_generator.py`.
    -   Inputs: Image path, Output directory, Nail count.
    -   Outputs: `preview.png`, `result.json`.

## Usage

1.  Upload a square-ish image.
2.  Select the number of nails (e.g., 200).
3.  Wait for processing (the page auto-refreshes).
4.  Download the preview or the JSON data for your string art machine.
