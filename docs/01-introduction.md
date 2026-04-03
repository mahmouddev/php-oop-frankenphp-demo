# Step 1: Introduction

## What Is This Project?

This project is a web application built with **pure PHP** — no Laravel, no Symfony, no frameworks at all. Everything is written from scratch using modern PHP practices.

The goal is to understand **how web frameworks work under the hood** by building the core pieces yourself.

## What Is FrankenPHP?

FrankenPHP is a modern PHP application server built on top of **Caddy** (a powerful web server written in Go). It replaces the traditional Apache/Nginx + PHP-FPM setup with a single, high-performance server.

**Why FrankenPHP?**

- Built-in HTTP/2 and HTTP/3 support
- Automatic HTTPS with Let's Encrypt
- Worker mode for persistent PHP processes (no boot-up cost per request)
- Simple configuration via a `Caddyfile`
- Easy Docker integration

## What You'll Build

A complete MVC (Model-View-Controller) web application with:

- A **Router** that maps URLs to controller methods
- A **Request** class that wraps HTTP request data
- A **Response** class that sends HTTP responses
- **Controllers** that handle business logic
- **Models** that manage data
- **Views** that render HTML templates with layout support
- **Middleware** support for cross-cutting concerns

## Key Concepts Covered

| Concept | Why It Matters |
|---------|---------------|
| OOP (Object-Oriented Programming) | Organizes code into reusable, maintainable classes |
| MVC Pattern | Separates concerns: data, logic, and presentation |
| PSR-4 Autoloading | Automatically loads classes without manual `require` statements |
| Singleton Pattern | Ensures only one instance of the Application exists |
| Docker | Packages the app into a portable, reproducible container |

## Prerequisites

- Basic PHP knowledge (variables, functions, arrays, classes)
- Basic HTML/CSS understanding
- Docker installed on your machine

## Next Step

[Step 2: Project Structure & Autoloading](02-project-structure.md)
