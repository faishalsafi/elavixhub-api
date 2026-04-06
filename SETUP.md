# elavixHub — Complete Setup Guide for Team

## Project Overview
elavixHub is a full-stack work management application built with:
- **Frontend:** React + Vite + Tailwind CSS
- **Backend:** Laravel 11 + PostgreSQL
- **AI Chatbot:** FastAPI + Groq Llama3 + ChromaDB
- **Deployment:** Vercel (React) + Render (Laravel + Chatbot) + Neon (PostgreSQL)

---

## GitHub Repositories

| Project | Repository |
|---|---|
| React Frontend | https://github.com/faishalsafi/elavixhub-frontend |
| Laravel API | https://github.com/faishalsafi/elavixhub-api |
| HiElavix Chatbot | https://github.com/faishalsafi/hielavix-chatbot |

---

## Prerequisites — Install these first

| Tool | Version | Download |
|---|---|---|
| PHP | 8.2+ | https://windows.php.net/download |
| Composer | Latest | https://getcomposer.org |
| Node.js | 18+ | https://nodejs.org |
| Python | 3.11 | https://python.org/downloads/release/python-3119 |
| PostgreSQL | 16 | https://postgresql.org/download/windows |
| Git | Latest | https://git-scm.com |

---

## PART 1 — LOCAL SETUP

### Clone all 3 repositories

Open terminal and run:

```bash
git clone https://github.com/faishalsafi/elavixhub-frontend.git
git clone https://github.com/faishalsafi/elavixhub-api.git
git clone https://github.com/faishalsafi/hielavix-chatbot.git
```

---

### Setup 1 — Laravel Backend

```bash
# Navigate to project
cd elavixhub-api

# Install PHP dependencies
composer install

# Copy environment file
copy .env.example .env

# Open .env and update database settings:
# DB_CONNECTION=pgsql
# DB_HOST=127.0.0.1
# DB_PORT=5432
# DB_DATABASE=elavixhub
# DB_USERNAME=postgres
# DB_PASSWORD=your_postgres_password

# Generate app key
php artisan key:generate

# Install Sanctum
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# Run migrations and seed demo data
php artisan migrate:fresh --seed

# Start the server
php artisan serve
```

Laravel runs at: http://127.0.0.1:8000

Demo accounts created:
- Manager: manager@elavixhub.com / password
- Member:  priya@elavixhub.com / password

---

### Setup 2 — React Frontend

Open a new terminal:

```bash
# Navigate to project
cd elavixhub-frontend

# Install dependencies
npm install

# Copy environment file
copy .env.example .env

# Open .env and set:
# VITE_API_URL=http://127.0.0.1:8000/api
# VITE_CHATBOT_API_URL=http://127.0.0.1:8001/chat

# Start development server
npm run dev
```

React runs at: http://localhost:5173

---

### Setup 3 — HiElavix Chatbot

Open a third terminal:

```bash
# Navigate to project
cd hielavix-chatbot

# Create virtual environment with Python 3.11
py -3.11 -m venv venv

# Activate virtual environment
# Windows:
venv\Scripts\activate
# Mac/Linux:
source venv/bin/activate

# Install dependencies
py -3.11 -m pip install -r requirements.txt

# Copy environment file
copy .env.example .env

# Open .env and set:
# GROQ_API_KEY=your_groq_api_key_here
# BOT_NAME=HiElavix
# ALLOWED_ORIGIN=http://localhost:5173

# Get free Groq API key from: https://console.groq.com

# Index the knowledge base
py -3.11 indexer.py

# Start chatbot server on port 8001
py -3.11 -m uvicorn main:app --reload --port 8001
```

Chatbot runs at: http://127.0.0.1:8001

---

### Test local setup

Open browser and go to: http://localhost:5173

Login with:
- Email: manager@elavixhub.com
- Password: password

Test checklist:
- [ ] Dashboard loads with stats and charts
- [ ] Projects page shows 3 demo projects
- [ ] Tasks page shows task list
- [ ] Kanban board loads with drag and drop
- [ ] Team page shows team members
- [ ] HiElavix chatbot responds to questions

---

## PART 2 — LIVE DEPLOYMENT

### Step 1 — Neon.tech (Free PostgreSQL)

1. Go to https://neon.tech → Sign up free
2. Create new project → name it "elavixhub"
3. Copy the connection string:
   postgresql://user:pass@host/elavixhub?sslmode=require
4. Save this — needed for Render deployment

---

### Step 2 — Render.com (Laravel API)

1. Go to https://render.com → Sign up with GitHub
2. Click New + → Web Service
3. Connect repository: faishalsafi/elavixhub-api
4. Configure:
   - Name: elavixhub-api
   - Runtime: PHP
   - Build Command:
     composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan db:seed --force
   - Start Command:
     php artisan serve --host=0.0.0.0 --port=$PORT

5. Add Environment Variables:
   - APP_NAME = elavixHub
   - APP_ENV = production
   - APP_DEBUG = false
   - APP_KEY = (run: php artisan key:generate --show)
   - DB_CONNECTION = pgsql
   - DATABASE_URL = (paste Neon connection string)
   - FRONTEND_URL = https://elavixhub.vercel.app

6. Click Deploy
7. Wait 3-5 minutes
8. Copy your Render URL: https://elavixhub-api.onrender.com

---

### Step 3 — Render.com (HiElavix Chatbot)

1. Render → New + → Web Service
2. Connect repository: faishalsafi/hielavix-chatbot
3. Configure:
   - Name: hielavix-chatbot
   - Runtime: Python
   - Build Command:
     pip install -r requirements.txt && python indexer.py
   - Start Command:
     uvicorn main:app --host=0.0.0.0 --port=$PORT

4. Add Environment Variables:
   - GROQ_API_KEY = your_groq_key
   - BOT_NAME = HiElavix
   - ALLOWED_ORIGIN = https://elavixhub.vercel.app

5. Click Deploy
6. Wait 3-5 minutes
7. Copy your Render URL: https://hielavix-chatbot.onrender.com

---

### Step 4 — Vercel (React Frontend)

1. Go to https://vercel.com → Sign up with GitHub
2. Click Add New Project
3. Import repository: faishalsafi/elavixhub-frontend
4. Framework: Vite
5. Add Environment Variables:
   - VITE_API_URL = https://elavixhub-api.onrender.com/api
   - VITE_CHATBOT_API_URL = https://hielavix-chatbot.onrender.com/chat
6. Click Deploy
7. Wait 1-2 minutes
8. Your live URL: https://elavixhub.vercel.app

---

### Step 5 — Update CORS after deployment

Open elavixhub-api/config/cors.php and add your Vercel URL:

```php
'allowed_origins' => [
    'http://localhost:5173',
    'https://elavixhub.vercel.app',
],
```

Then push to GitHub — Render auto-redeploys.

---

## PART 3 — UPDATING THE APP

### Update React UI
```bash
# Make changes locally → test → push
cd elavixhub-frontend
git add .
git commit -m "update: describe change"
git push
# Vercel auto-deploys in ~1 minute
```

### Update Laravel API
```bash
cd elavixhub-api
git add .
git commit -m "update: describe change"
git push
# Render auto-deploys in ~3 minutes
```

### Update Chatbot Knowledge
```bash
cd hielavix-chatbot
# Edit knowledge.json with new features
py -3.11 indexer.py  # re-index locally
git add .
git commit -m "update: new knowledge added"
git push
# Render auto-redeploys in ~3 minutes
```

---

## Demo Accounts

| Role | Email | Password |
|---|---|---|
| Manager | manager@elavixhub.com | password |
| Member | priya@elavixhub.com | password |
| Member | ravi@elavixhub.com | password |
| Member | arjun@elavixhub.com | password |

---

## Free API Keys Needed

| Service | Purpose | Get it at |
|---|---|---|
| Groq | AI chatbot responses | https://console.groq.com |

---

## Tech Stack Summary

| Layer | Technology |
|---|---|
| Frontend | React 18, Vite, Tailwind CSS, React Router |
| Backend | Laravel 11, PHP 8.2, Sanctum Auth |
| Database | PostgreSQL 16 |
| AI Chatbot | FastAPI, Groq Llama3, ChromaDB, sentence-transformers |
| Deployment | Vercel + Render + Neon (all free) |

---

## Support

For any setup issues contact the project lead or raise a GitHub issue in the respective repository.
