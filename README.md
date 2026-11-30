# Mapa Web Inteligente del Campus UTA

Sistema de navegación peatonal para el campus de la Universidad de Tarapacá.
Ingeniería de Software 2 · Aplicación Práctica Final 2026.

## Requisitos
PHP 8.2+, Composer, Node.js y MySQL (XAMPP).

## Instalación
```
composer install
npm install
copy .env.example .env
php artisan key:generate
```
Crear la base de datos en phpMyAdmin, configurar MySQL en `.env` y ejecutar:
```
php artisan migrate
php artisan serve
```

