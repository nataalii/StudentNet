# StudentNet — Student Social Network

A modern, premium social network built for students, developed as a bachelor project at
**Business and Technology University (BTU)**. Built with a decoupled architecture:
a **Laravel** REST API and a **Vue.js** single-page application.

## ✨ Features

- **Authentication** — register / login / logout with token auth (Laravel Sanctum)
- **Feed** — unified post timeline with pagination and a personal greeting
- **Posts** — create & delete, with **likes** and **comments** (optimistic UI)
- **Explore** — discover students, trending posts, and universities
- **Messages** — private conversations with unread badges (iMessage-style)
- **Profile** — cover, stats (animated), bio, editing
- **Design system** — one accent color, light/dark mode, command palette (⌘K),
  fully responsive (desktop / tablet / mobile), accessibility-minded

## 🧱 Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3, Laravel 13, Laravel Sanctum |
| Database | MySQL 9, Eloquent ORM |
| Frontend | Vue.js 3 (Composition API), Vue Router, Pinia, Axios, Vite |
| Styling | Custom CSS design system (Inter + Plus Jakarta Sans) |

## 📁 Structure

```
student_network/
├── api/     # Laravel backend (REST API)
└── web/     # Vue.js frontend (SPA)
```

## 🚀 Getting started

**Backend**
```bash
cd api
composer install
cp .env.example .env          # then set your DB credentials
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8080
```

**Frontend**
```bash
cd web
npm install
# .env: VITE_API_URL=http://localhost:8080/api
npm run dev -- --port 5180
```

**Demo account:** `demo@student.net` / `password`

## 📄 Documentation

The repository also includes the academic thesis (`StudentNet_ნაშრომი.docx`) and a
presentation (`StudentNet_პრეზენტაცია.pptx`) describing the project in detail.

---

Built with Laravel + Vue.js · BTU 2026
