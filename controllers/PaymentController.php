<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Payment;
use app\models\Order;

class PaymentController extends ActiveController
{
    public $modelClass = 'app\models\Payment';
    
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
        unset($actions['index'], $actions['create']);
        return $actions;
    }
    
    /**
     * Получение платежей заказа
     * GET /orders/{id}/payment
     */
    public function actionIndex($id)
    {
        $order = Order::findOne($id);
        if (!$order) {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        if (Yii::$app->user->identity->role !== 'admin' && $order->user_id != Yii::$app->user->id) {
            throw new \yii\web\ForbiddenHttpException('Доступ запрещен');
        }
        
        $payments = Payment::find()
            ->where(['order_id' => $id])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
        
        return ['items' => $payments];
    }
    
    /**
     * Создание платежа
     * POST /orders/{id}/payment
     */
    public function actionCreate($id)
    {
        $order = Order::findOne($id);
        if (!$order) {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        if (Yii::$app->user->identity->role !== 'admin' && $order->user_id != Yii::$app->user->id) {
            throw new \yii\web\ForbiddenHttpException('Доступ запрещен');
        }
        
        $payment = new Payment();
        $payment->order_id = $id;
        $payment->load(Yii::$app->request->post(), '');
        
        if (!$payment->amount) {
            $payment->amount = $order->total_amount;
        }
        
        if ($payment->save()) {
            Yii::$app->response->setStatusCode(201);
            return [
                'id' => $payment->id,
                'message' => 'Платеж создан'
            ];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $payment->errors
            ]
        ];
    }
    
    /**
     * Обновление статуса платежа (админ)
     * PUT /payments/{id}/status
     */
    public function actionStatus($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $payment = Payment::findOne($id);
        if (!$payment) {
            throw new \yii\web\NotFoundHttpException('Платеж не найден');
        }
        
        $status = Yii::$app->request->post('status');
        if ($status && in_array($status, ['pending', 'paid', 'refunded', 'failed'])) {
            $payment->status = $status;
            if ($status === 'paid') {
                $payment->paid_at = date('Y-m-d H:i:s');
            }
            
            if ($payment->save(false)) {
                return ['message' => 'Статус платежа обновлен'];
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

