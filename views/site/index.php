<?php

/** @var yii\web\View $this */

$this->title = 'REST API - Кондитерская Газизова';
?>
<div class="site-index">
    <div class="jumbotron text-center bg-transparent mt-5 mb-5">
        <h1 class="display-4">🍰 REST API</h1>
        <h2 class="lead mb-4">Кондитерская Газизова</h2>
        <p class="lead text-muted">Это REST API для управления заказами кондитерской</p>
    </div>

    <div class="body-content">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="alert alert-info" role="alert">
                    <h4 class="alert-heading">📚 Документация</h4>
                    <p class="mb-0">
                        Для получения информации о доступных эндпоинтах и использовании API, 
                        пожалуйста, обратитесь к следующей документации:
                    </p>
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">📄 Документация API</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <strong>Техническое задание (ТЗ)</strong> — содержит описание требований и функциональности
                            </li>
                            <li class="mb-2">
                                <strong>Пояснительная записка (ПЗ)</strong> — описание архитектуры и реализации
                            </li>
                            <li class="mb-2">
                                <strong>Руководство администратора</strong> — инструкции по настройке и использованию
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">🔌 Основные эндпоинты</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2"><code>POST /api/register</code> — Регистрация пользователя</li>
                            <li class="mb-2"><code>POST /api/login</code> — Авторизация</li>
                            <li class="mb-2"><code>GET /api/products</code> — Список товаров</li>
                            <li class="mb-2"><code>POST /api/orders</code> — Создание заказа</li>
                            <li class="mb-2"><code>GET /api/profile</code> — Профиль пользователя</li>
                        </ul>
                        <p class="text-muted small mb-0">
                            Полный список эндпоинтов доступен в документации.
                        </p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">💡 Как использовать</h5>
                        <p class="card-text">
                            Для работы с API используйте HTTP-запросы с соответствующими методами (GET, POST, PUT, DELETE). 
                            Большинство эндпоинтов требуют авторизации через Bearer токен, который можно получить после успешной авторизации.
                        </p>
                        <p class="card-text mb-0">
                            <small class="text-muted">
                                Для тестирования API можно использовать Postman коллекцию или любой другой HTTP-клиент.
                            </small>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .site-index {
        min-height: 60vh;
    }
    .jumbotron {
        padding: 2rem 1rem;
    }
    .card {
        border: 1px solid #dee2e6;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    code {
        background-color: #f8f9fa;
        padding: 0.2rem 0.4rem;
        border-radius: 0.25rem;
        font-size: 0.875em;
    }
</style>
