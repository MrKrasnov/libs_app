<?php

namespace app\models;

use Yii;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\base\Model;

class BookModel extends Model
{
    public function getBookInfo() : array
    {
        $request = Yii::$app->request;
        $id      = $request->get('id');

        if(!isset($id)) {
            Yii::error('Expected GET parameter is missing on the book page');
            throw new InvalidArgumentException('Expected GET parameter is missing on the book page');
        }

        $bookData = Yii::$app->DatabaseService->getDataBookById($id);

        if($bookData === false) {
            throw new InvalidConfigException('Book with the specified ID was not found.');
        }

        $img        = $bookData['img'] ?? null;

        if(!isset($img)) {
            $bookData['img'] = "img/no-available.jpg";
        }else if(!file_exists($img)) {
            $bookData['img'] = "img/no-available.jpg";
        }

        return $bookData;
    }
}
