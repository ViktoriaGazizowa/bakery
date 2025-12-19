<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\CartItem;
use app\models\Product;

class CartController extends ActiveController
{
    public $modelClass = 'app\models\CartItem';
    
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
        unset($actions['index'], $actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }
    
    /**
     * Получение корзины
     * GET /cart
     */
    public function actionIndex()
    {
        $cartItems = CartItem::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->with('product')
            ->all();
        
        $items = [];
        $total = 0;
        
        foreach ($cartItems as $item) {
            if ($item->product && $item->product->is_active) {
                $subtotal = $item->product->price * $item->quantity;
                $items[] = [
                    'id' => $item->id,
                    'product_id' => $item->product->id,
                    'product_name' => $item->product->name,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                    'subtotal' => $subtotal,
                ];
                $total += $subtotal;
            }
        }
        
        return [
            'items' => $items,
            'total' => $total
        ];
    }
    
    /**
     * Добавление в корзину
     * POST /cart
     */
    public function actionCreate()
    {
        $productId = Yii::$app->request->post('product_id');
        $quantity = Yii::$app->request->post('quantity', 1);
        
        if (!$productId) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['product_id' => ['Товар не указан']]
                ]
            ];
        }
        
        $product = Product::findOne($productId);
        if (!$product || !$product->is_active) {
            throw new \yii\web\NotFoundHttpException('Товар не найден');
        }
        
        if ($product->availability === 'in_stock' && $product->stock_quantity < $quantity) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Недостаточно товара на складе'
                ]
            ];
        }
        
        $cartItem = CartItem::findOne([
            'user_id' => Yii::$app->user->id,
            'product_id' => $productId
        ]);
        
        if ($cartItem) {
            $cartItem->quantity += $quantity;
        } else {
            $cartItem = new CartItem();
            $cartItem->user_id = Yii::$app->user->id;
            $cartItem->product_id = $productId;
            $cartItem->quantity = $quantity;
        }
        
        if ($cartItem->save()) {
            Yii::$app->response->setStatusCode(201);
            return ['message' => 'Товар добавлен в корзину'];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $cartItem->errors
            ]
        ];
    }
    
    /**
     * Обновление количества
     * PUT /cart/{id}
     */
    public function actionUpdate($id)
    {
        $cartItem = CartItem::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id
        ]);
        
        if (!$cartItem) {
            throw new \yii\web\NotFoundHttpException('Элемент корзины не найден');
        }
        
        $quantity = Yii::$app->request->post('quantity');
        if ($quantity && $quantity > 0) {
            $cartItem->quantity = $quantity;
            
            if ($cartItem->product && $cartItem->product->availability === 'in_stock') {
                if ($cartItem->product->stock_quantity < $quantity) {
                    Yii::$app->response->setStatusCode(422);
                    return [
                        'error' => [
                            'code' => 422,
                            'message' => 'Недостаточно товара на складе'
                        ]
                    ];
                }
            }
            
            if ($cartItem->save()) {
                return ['message' => 'Корзина обновлена'];
            }
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $cartItem->errors
            ]
        ];
    }
    
    /**
     * Удаление из корзины
     * DELETE /cart/{id}
     */
    public function actionDelete($id)
    {
        $cartItem = CartItem::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id
        ]);
        
        if (!$cartItem) {
            throw new \yii\web\NotFoundHttpException('Элемент корзины не найден');
        }
        
        if ($cartItem->delete()) {
            return ['message' => 'Товар удален из корзины'];
        }
        
        Yii::$app->response->setStatusCode(400);
        return ['error' => 'Ошибка при удалении'];
    }
}

