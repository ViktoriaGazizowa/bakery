<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Delivery;
use app\models\Order;

class DeliveryController extends ActiveController
{
    public $modelClass = 'app\models\Delivery';
    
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
        ];
        
        return $behaviors;
    }
    
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['update']);
        return $actions;
    }
    
    /**
     * Получение доставки заказа
     * GET /orders/{id}/delivery
     */
    public function actionIndex($id)
    {
        $order = Order::findOne($id);
        if (!$order) {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        // Пользователь может видеть только свои заказы, админ - все
        if (Yii::$app->user->identity->role !== 'admin' && $order->user_id != Yii::$app->user->id) {
            throw new \yii\web\ForbiddenHttpException('Доступ запрещен');
        }
        
        $delivery = Delivery::findOne(['order_id' => $id]);
        return $delivery ? $delivery : null;
    }
    
    /**
     * Создание доставки (админ)
     * POST /orders/{id}/delivery
     */
    public function actionCreate($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $order = Order::findOne($id);
        if (!$order) {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        $existing = Delivery::findOne(['order_id' => $id]);
        if ($existing) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Доставка для этого заказа уже создана'
                ]
            ];
        }
        
        $delivery = new Delivery();
        $delivery->order_id = $id;
        $delivery->load(Yii::$app->request->post(), '');
        
        if ($delivery->save()) {
            Yii::$app->response->setStatusCode(201);
            return [
                'id' => $delivery->id,
                'message' => 'Доставка создана'
            ];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $delivery->errors
            ]
        ];
    }
    
    /**
     * Обновление статуса доставки (админ)
     * PUT /delivery/{id}/status
     */
    public function actionStatus($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $delivery = Delivery::findOne($id);
        if (!$delivery) {
            throw new \yii\web\NotFoundHttpException('Доставка не найдена');
        }
        
        $status = Yii::$app->request->post('status');
        if ($status && in_array($status, ['pending', 'preparing', 'in_transit', 'delivered', 'cancelled'])) {
            $delivery->status = $status;
            if ($status === 'delivered') {
                $delivery->delivered_at = date('Y-m-d H:i:s');
            }
            
            if ($delivery->save(false)) {
                return ['message' => 'Статус доставки обновлен'];
            }
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Некорректный статус'
            ]
        ];
    }
}

