<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\User;

class UserController extends ActiveController
{
    public $modelClass = 'app\models\User';
    
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['*'],
                'Access-Control-Request-Headers' => ['*'],
            ],
        ];
        
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'except' => ['create', 'login'],
        ];
        
        return $behaviors;
    }
    
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['create'], $actions['update'], $actions['delete'], $actions['index'], $actions['view']);
        return $actions;
    }
    
    /**
     * Регистрация пользователя
     * POST /register
     */
    public function actionCreate()
    {
        $user = new User();
        $post = Yii::$app->request->post();
        
        $user->username = $post['email'] ?? ''; // Используем email как username
        $user->email = $post['email'] ?? '';
        $user->first_name = $post['first_name'] ?? '';
        $user->last_name = $post['last_name'] ?? '';
        $user->phone = $post['phone'] ?? null;
        $user->password = Yii::$app->security->generatePasswordHash($post['password'] ?? '');
        $user->role = 'user';
        $user->email_verified = 0; // Требует подтверждения
        
        if ($user->validate() && $user->save()) {
            Yii::$app->response->setStatusCode(204);
            return null;
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $user->errors
            ]
        ];
    }
    
    private function generateJwt($user)
    {
        // Используем поле token вместо access_token
        $token = Yii::$app->security->generateRandomString(32);
        $user->token = $token;
        $user->save(false);
        
        return $token;
    }
    
    /**
     * Авторизация
     * POST /login
     */
    public function actionLogin()
    {
        $email = Yii::$app->request->post('email');
        $password = Yii::$app->request->post('password');
        
        if (!$email || !$password) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => [
                        'email' => ['Email обязателен'],
                        'password' => ['Пароль обязателен']
                    ]
                ]
            ];
        }
        
        $user = User::findOne(['email' => $email]);
        
        if (!$user || !$user->validatePassword($password)) {
            Yii::$app->response->setStatusCode(401);
            return [
                'error' => [
                    'code' => 401,
                    'message' => 'Неверный email или пароль'
                ]
            ];
        }
        
        $token = $this->generateJwt($user);
        
        Yii::$app->response->setStatusCode(201);
        return [
            'token' => $token
        ];
    }
    
    /**
     * Получение профиля
     * GET /profile
     */
    public function actionProfile()
    {
        $user = Yii::$app->user->identity;
        return $user;
    }
    
    /**
     * Обновление профиля
     * PUT /profile
     */
    public function actionUpdate()
    {
        $user = Yii::$app->user->identity;
        $post = Yii::$app->request->post();
        
        if (isset($post['first_name'])) {
            $user->first_name = $post['first_name'];
        }
        if (isset($post['last_name'])) {
            $user->last_name = $post['last_name'];
        }
        if (isset($post['phone'])) {
            $user->phone = $post['phone'];
        }
        if (isset($post['password'])) {
            $user->password = Yii::$app->security->generatePasswordHash($post['password']);
        }
        
        if ($user->save()) {
            return ['message' => 'Профиль обновлен'];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $user->errors
            ]
        ];
    }
    
    /**
     * Загрузка аватарки пользователя
     * POST /profile/avatar
     */
    public function actionUploadAvatar()
    {
        $user = Yii::$app->user->identity;
        
        $file = \yii\web\UploadedFile::getInstanceByName('avatar');
        
        if (!$file) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['avatar' => ['Файл не загружен']]
                ]
            ];
        }
        
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        $maxSize = 5 * 1024 * 1024; // 5 МБ
        
        if (!in_array($file->type, $allowedTypes)) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['avatar' => ['Разрешенные форматы: JPEG, PNG']]
                ]
            ];
        }
        
        if ($file->size > $maxSize) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['avatar' => ['Максимальный размер файла: 5 МБ']]
                ]
            ];
        }
        
        $uploadDir = Yii::getAlias('@webroot/uploads/users');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $extension = $file->extension;
        $fileName = 'user_' . $user->id . '_' . time() . '.' . $extension;
        $filePath = $uploadDir . '/' . $fileName;
        
        if ($file->saveAs($filePath)) {
            // Удаляем старый файл, если он существует
            if ($user->user_pic_path && file_exists(Yii::getAlias('@webroot') . $user->user_pic_path)) {
                @unlink(Yii::getAlias('@webroot') . $user->user_pic_path);
            }
            
            $user->user_pic_path = '/uploads/users/' . $fileName;
            $user->save(false);
            
            return [
                'message' => 'Аватар загружен',
                'avatar_url' => $user->user_pic_path
            ];
        }
        
        Yii::$app->response->setStatusCode(500);
        return [
            'error' => [
                'code' => 500,
                'message' => 'Ошибка при сохранении файла'
            ]
        ];
    }
}