<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'name'=>'shop',
    'language'=>'ru-RU',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'modules' => [
            'gridview' =>  [
                    'class' => '\kartik\grid\Module',                    
                ]
    ],
    'components' => [
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
          'cookieValidationKey' => 'Leonid',
          'parsers' => [
          'application/json' => 'yii\web\JsonParser',
          ]
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@app/mail',
            // send all mails to a file by default.
            'useFileTransport' => true,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
  'urlManager' => [
    'enablePrettyUrl' => true,
    'enableStrictParsing' => true,  
    'showScriptName' => false,
    'rules' => [
        // === ГЛАВНАЯ СТРАНИЦА ===
        '' => 'site/index',                    // Главная страница
        
        // === АВТОРИЗАЦИЯ ===
        'POST register' => 'user/create',      
        'POST login' => 'user/login',          // Вход (получение JWT)
        
        // === ПОЛЬЗОВАТЕЛИ ===
        'GET profile' => 'user/profile',       
        'PUT profile' => 'user/update',
        'POST profile/avatar' => 'user/upload-avatar', // Загрузить аватар        
        
        // === ТОВАРЫ ===
        'GET products' => 'product/index',     
        'GET products/available' => 'product/available', // Только в наличии
        'GET products/<id:\d+>' => 'product/view', // Конкретный товар
        'POST products' => 'product/create',   // Создать товар (админ)
        'PUT products/<id:\d+>' => 'product/update', // Обновить товар (админ)
        'DELETE products/<id:\d+>' => 'product/delete', // Удалить товар (админ)
        'POST products/<id:\d+>/image' => 'product/upload-image', // Загрузить изображение товара (админ)
        
        // === КАТЕГОРИИ ===
        'GET categories' => 'category/index',  // Все категории
        'GET categories/<id:\d+>' => 'category/view', // Конкретная категория
        'GET categories/<id:\d+>/products' => 'category/products', // Товары категории
        'POST categories' => 'category/create', // Создать категорию (админ)
        'PUT categories/<id:\d+>' => 'category/update', // Обновить категорию (админ)
        'DELETE categories/<id:\d+>' => 'category/delete', // Удалить категорию (админ)
        
        // === ЗАКАЗЫ ===
        'POST orders' => 'order/create',       // Создать заказ
        'GET orders' => 'order/index',         // Мои заказы
        'GET orders/<id:\d+>' => 'order/view', // Конкретный заказ
        'PUT orders/<id:\d+>/cancel' => 'order/cancel', // Отменить заказ
        'GET orders/<id:\d+>/history' => 'order/history', // История статусов заказа
        'GET admin/orders' => 'order/admin-index', // Все заказы (админ)
        'PUT admin/orders/<id:\d+>/confirm' => 'order/confirm', // Подтвердить (админ)
        
        // === ОТЗЫВЫ ===
        'GET products/<id:\d+>/reviews' => 'review/index', // Отзывы товара
        'POST products/<id:\d+>/reviews' => 'review/create', // Создать отзыв
        'PUT reviews/<id:\d+>/approve' => 'review/approve', // Одобрить отзыв (админ)
        
        // === ИЗБРАННОЕ ===
        'GET favorites' => 'favorite/index', // Получить избранное
        'POST favorites' => 'favorite/create', // Добавить в избранное
        'DELETE favorites/<id:\d+>' => 'favorite/delete', // Удалить из избранного
        
        // === КОРЗИНА ===
        'GET cart' => 'cart/index', // Получить корзину
        'POST cart' => 'cart/create', // Добавить в корзину
        'PUT cart/<id:\d+>' => 'cart/update', // Обновить количество
        'DELETE cart/<id:\d+>' => 'cart/delete', // Удалить из корзины
        
        // === ПЛАТЕЖИ ===
        'GET orders/<id:\d+>/payment' => 'payment/index', // Платежи заказа
        'POST orders/<id:\d+>/payment' => 'payment/create', // Создать платеж
        'PUT payments/<id:\d+>/status' => 'payment/status', // Обновить статус платежа (админ)
        
        // === ДОСТАВКА ===
        'GET orders/<id:\d+>/delivery' => 'delivery/index', // Доставка заказа
        'POST orders/<id:\d+>/delivery' => 'delivery/create', // Создать доставку (админ)
        'PUT delivery/<id:\d+>/status' => 'delivery/status', // Обновить статус доставки (админ)
        
        // === АКЦИИ ===
        'GET promotions' => 'promotion/index', // Все акции
        'GET promotions/active' => 'promotion/active', // Активные акции
        'GET promotions/<id:\d+>' => 'promotion/view', // Конкретная акция
        'POST promotions' => 'promotion/create', // Создать акцию (админ)
        'PUT promotions/<id:\d+>' => 'promotion/update', // Обновить акцию (админ)
        'DELETE promotions/<id:\d+>' => 'promotion/delete', // Удалить акцию (админ)
        
        // === ФАЙЛЫ ===
        'POST upload/image' => 'upload/image', // Загрузка изображений
        
        // === REST API (оставить для удобства) ===
        ['class' => 'yii\rest\UrlRule', 'controller' => 'user', 'except' => ['create']],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'product'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'category'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'order'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'review'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'favorite'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'cart'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'payment'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'delivery'],
        ['class' => 'yii\rest\UrlRule', 'controller' => 'promotion'],
    ],
]
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1', '*'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1','*' ],
    ];
}

return $config;
