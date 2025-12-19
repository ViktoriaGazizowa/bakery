<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Order;
use app\models\OrderItem;
use app\models\Product;
use app\models\OrderStatusHistory;
use app\models\Promotion;

class OrderController extends ActiveController
{
    public $modelClass = 'app\models\Order';
    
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
        
        $actions['index']['prepareDataProvider'] = function($action) {
            $query = Order::find()->where(['user_id' => Yii::$app->user->id]);
            
            return new \yii\data\ActiveDataProvider([
                'query' => $query,
                'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            ]);
        };
        
        return $actions;
    }
    
    /**
     * Создание заказа
     * POST /orders
     */
    public function actionCreate()
    {
        $transaction = Yii::$app->db->beginTransaction();
        
        try {
            $user = Yii::$app->user->identity;
            $post = Yii::$app->request->post();
            
            // Проверяем наличие обязательных данных пользователя
            if (!$user || !$user->id) {
                throw new \Exception("Пользователь не авторизован");
            }
            
            if (!$user->email) {
                throw new \Exception("Email пользователя не заполнен");
            }
            
            $order = new Order();
            $order->user_id = $user->id;
            
            // Формируем имя клиента
            $customerName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
            if (empty($customerName)) {
                $customerName = $user->email; // Используем email, если имя не заполнено
            }
            $order->customer_name = $customerName;
            $order->customer_email = $user->email;
            $order->status = 'pending';
            $order->confirmation_token = Yii::$app->security->generateRandomString(32);
            
            $totalAmount = 0;
            $items = isset($post['items']) ? $post['items'] : [];
            
            if (empty($items)) {
                throw new \Exception("Список товаров не может быть пустым");
            }
            
            foreach ($items as $item) {
                $product = Product::findOne($item['product_id']);
                if (!$product) {
                    throw new \Exception("Товар {$item['product_id']} не найден");
                }
                
                if ($product->availability === 'in_stock' && $product->stock_quantity < $item['quantity']) {
                    throw new \Exception("Недостаточно товара {$product->name} на складе");
                }
                
                $price = $product->price;
                $promotion = Promotion::find()
                    ->where(['product_id' => $product->id, 'is_active' => 1])
                    ->andWhere(['<=', 'start_date', date('Y-m-d')])
                    ->andWhere(['>=', 'end_date', date('Y-m-d')])
                    ->one();
                
                if ($promotion && $promotion->isActive()) {
                    $price = $promotion->calculateDiscountedPrice($price);
                }
                
                $totalAmount += $price * $item['quantity'];
            }
            
            $order->total_amount = $totalAmount;
            
            // Валидируем перед сохранением
            if (!$order->validate()) {
                $transaction->rollBack();
                Yii::$app->response->setStatusCode(422);
                $errors = [];
                foreach ($order->errors as $field => $messages) {
                    foreach ($messages as $message) {
                        $errors[] = [
                            'field' => $field,
                            'message' => $message
                        ];
                    }
                }
                return [
                    'success' => false,
                    'errors' => $errors
                ];
            }
            
            if (!$order->save(false)) {
                throw new \Exception('Ошибка сохранения заказа');
            }
            
            foreach ($items as $item) {
                $product = Product::findOne($item['product_id']);
                
                $orderItem = new OrderItem();
                $orderItem->order_id = $order->id;
                $orderItem->product_id = $product->id;
                $orderItem->product_name = $product->name;
                $orderItem->product_price = $product->price;
                $orderItem->quantity = $item['quantity'];
                $orderItem->subtotal = $product->price * $item['quantity'];
                
                if (!$orderItem->save()) {
                    throw new \Exception('Ошибка сохранения позиции заказа');
                }
                
                if ($product->availability === 'in_stock') {
                    $product->stock_quantity -= $item['quantity'];
                    $product->save(false);
                }
            }
            
            $history = new OrderStatusHistory();
            $history->order_id = $order->id;
            $history->old_status = null;
            $history->new_status = 'pending';
            $history->changed_by = $user->id;
            $history->comment = 'Заказ создан';
            $history->save(false);
            
            $this->sendConfirmationEmail($order);
            
            $transaction->commit();
            
            Yii::$app->response->setStatusCode(201);
            return [
                'success' => true,
                'message' => 'Заказ создан. Проверьте email для подтверждения.',
                'order_id' => $order->id,
                'confirmation_token' => $order->confirmation_token,
            ];
            
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::$app->response->setStatusCode(400);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Отмена заказа
     * PUT /orders/{id}/cancel
     */
    public function actionCancel($id)
    {
        $order = Order::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        
        if (!$order) {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        if ($order->status !== 'pending') {
            return [
                'success' => false,
                'message' => 'Можно отменять только заказы со статусом "ожидает"'
            ];
        }
        
        $oldStatus = $order->status;
        $order->status = 'cancelled';
        $order->cancelled_at = date('Y-m-d H:i:s');
        $order->save(false);
        
        $history = new OrderStatusHistory();
        $history->order_id = $order->id;
        $history->old_status = $oldStatus;
        $history->new_status = 'cancelled';
        $history->changed_by = Yii::$app->user->id;
        $history->comment = 'Заказ отменен пользователем';
        $history->save(false);
        
        foreach ($order->orderItems as $item) {
            $product = $item->product;
            if ($product && $product->availability === 'in_stock') {
                $product->stock_quantity += $item->quantity;
                $product->save(false);
            }
        }
        
        return [
            'success' => true,
            'message' => 'Заказ отменен'
        ];
    }
    
    /**
     * Все заказы (админ)
     * GET /admin/orders
     */
    public function actionAdminIndex()
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $query = Order::find();
        
        if ($status = Yii::$app->request->get('status')) {
            $query->andWhere(['status' => $status]);
        }
        
        if ($dateFrom = Yii::$app->request->get('date_from')) {
            $query->andWhere(['>=', 'created_at', $dateFrom]);
        }
        
        if ($dateTo = Yii::$app->request->get('date_to')) {
            $query->andWhere(['<=', 'created_at', $dateTo]);
        }
        
        return new \yii\data\ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            'pagination' => ['pageSize' => 50],
        ]);
    }
    
    /**
     * Подтверждение заказа (админ)
     * PUT /admin/orders/{id}/confirm
     */
    public function actionConfirm($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        $oldStatus = $order->status;
        $order->status = 'confirmed';
        $order->confirmed_at = date('Y-m-d H:i:s');
        $order->save(false);
        
        $history = new OrderStatusHistory();
        $history->order_id = $order->id;
        $history->old_status = $oldStatus;
        $history->new_status = 'confirmed';
        $history->changed_by = Yii::$app->user->id;
        $history->comment = 'Заказ подтвержден администратором';
        $history->save(false);
        
        return [
            'success' => true,
            'message' => 'Заказ подтвержден'
        ];
    }
    
    /**
     * История статусов заказа
     * GET /orders/{id}/history
     */
    public function actionHistory($id)
    {
        $order = Order::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        
        if (!$order && Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        if (!$order) {
            $order = Order::findOne($id);
        }
        
        if (!$order) {
            throw new \yii\web\NotFoundHttpException('Заказ не найден');
        }
        
        $history = OrderStatusHistory::find()
            ->where(['order_id' => $id])
            ->orderBy(['created_at' => SORT_ASC])
            ->all();
        
        return $history;
    }
    
    private function sendConfirmationEmail($order)
    {
        // Заглушка для отправки email
        // В реальном проекте:
        // Yii::$app->mailer->compose('order-confirmation', ['order' => $order])
        //     ->setTo($order->customer_email)
        //     ->setSubject('Подтверждение заказа #' . $order->id)
        //     ->send();
        return true;
    }
}