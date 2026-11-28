<?php

namespace app\models;

use app\dto\BookDTO;
use Yii;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\web\BadRequestHttpException;
use yii\web\UploadedFile;

class FormModel extends Model
{
    public function getCategoryAndAuthors() : array
    {
        $allAuthors  = Yii::$app->DatabaseService->getAllAuthors();
        $allCategory = Yii::$app->DatabaseService->getAllCategories();

        return [
            'authors'   => $allAuthors,
            'categories'=> $allCategory
        ];
    }

    public function addCategory() : array
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $category = $request->post('category');

        if($category === false) {
            Yii::error('Invalid request, failed to save the category');
            return [
                'resultAdd' => false,
            ];
        }

        $category = trim($category);
        $category = strtolower($category);

        $resultAdd = Yii::$app->DatabaseService->addCategory($category);

        return [
            'resultAdd' => $resultAdd,
            'type'      => 'genre',
            'value'     => $category,
        ];
    }

    public function  addAuthor() : array
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $author = $request->post('author');

        if($author === false) {
            Yii::error('Invalid request, failed to save the author');
            return [
                'resultAdd' => false,
            ];
        }

        $author = trim($author);

        $resultAdd = Yii::$app->DatabaseService->addAuthor($author);

        return [
            'resultAdd' => $resultAdd,
            'type'      => 'author',
            'value'     => $author,
        ];
    }

    public function deleteBook() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $bookID  = $request->post('id');

        if(!isset($bookID)) {
            throw new InvalidArgumentException('Expected book ID');
        }

        $resultDelete = Yii::$app->DatabaseService->deleteBook($bookID);
        return $resultDelete;
    }

    public function addBook() : array
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $title              = $request->post('bookTitle');
        $bookDescription    = $request->post('bookDescription');
        $idAuthors          = $request->post('authors');
        $idCategories       = $request->post('categories');

        if(!isset($title, $bookDescription, $idAuthors, $idCategories)) {
            throw new InvalidArgumentException('Required data is missing from the request when adding a new book');
        }

        $imgPath = null;
        if( !empty($_FILES['image']) && !empty($_FILES['image']['tmp_name']) ) {
            $imgPath = $this->uploadImageToServer($_FILES['image']);
        }

        $bookDTO = new BookDTO();
        $bookDTO
            ->setTitle($title)
            ->setDescription($bookDescription)
            ->setAuthors($idAuthors)
            ->setCategories($idCategories)
            ->setImg($imgPath);

        $resultAdd = Yii::$app->DatabaseService->addBook($bookDTO);

        return [
            'resultAdd' => $resultAdd,
            'type'      => 'book',
            'value'     => $title,
        ];
    }

    public function getBookInfo() : array
    {
        $request = Yii::$app->request;
        $id      = $request->get('id');

        if(!isset($id)) {
            Yii::error('Book ID was not provided');
            throw new InvalidArgumentException('Book ID was not provided');
        }

        $bookData      = Yii::$app->DatabaseService->getDataBookById($id);

        if($bookData === false) {
            throw new InvalidConfigException('Book with the specified ID was not found.');
        }

        $allCategories = Yii::$app->DatabaseService->getAllCategories();
        $allAuthors    = Yii::$app->DatabaseService->getAllAuthors();

        $authorsBook = Yii::$app->DatabaseService->getAuthorsByBookId($id);
        $authorsNotExistBook = Yii::$app->ArrayHelper->removeDublicateValuesFromArrays($allAuthors, $authorsBook, 'name');
        $categoriesBook = Yii::$app->DatabaseService->getCategoriesByBookId($id);
        $categoriesNotExistBook = Yii::$app->ArrayHelper->removeDublicateValuesFromArrays($allCategories, $categoriesBook, 'name');

        $img        = $bookData['img'] ?? null;

        if(!isset($img)) {
            $bookData['img'] = "img/no-available.jpg";
        }else if(!file_exists($img)) {
            $bookData['img'] = "img/no-available.jpg";
        }

        return [
            'bookData' => $bookData,
            'authorsBook'=> $authorsBook,
            'authorsNotExistBook' => $authorsNotExistBook,
            'categoriesBook' => $categoriesBook,
            'categoriesNotExistBook' => $categoriesNotExistBook
        ];
    }

    public function updateTitle() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id      = $request->post('id');
        $title   = $request->post('title');

        if(!isset($id, $title)) {
            throw new InvalidArgumentException('Required data is missing from the request when updating the book title');
        }

        $title = trim($title);

        $resultUpdate = Yii::$app->DatabaseService->updateTitleBookById($id, $title);
        return $resultUpdate;
    }

    public function updateDescription() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id      = $request->post('id');
        $description   = $request->post('description');

        if(!isset($id, $description)) {
            throw new InvalidArgumentException('Required data is missing from the request when updating the book description');
        }

        $description = trim($description);

        $resultUpdate = Yii::$app->DatabaseService->updateDescriptionBookById($id, $description);
        return $resultUpdate;
    }

    public function updateImage() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id      = $request->post('id');

        if(!isset($id)) {
            throw new InvalidArgumentException('Book ID is missing when updating the book image');
        }

        if( !empty($_FILES['img']) && !empty($_FILES['img']['tmp_name']) ) {
            $imgPath = $this->uploadImageToServer($_FILES['img']);
            if(!isset($imgPath)) {
                Yii::error('Failed to upload the image to the server while updating the book image');
                return false;
            }
            $resultUpdate = Yii::$app->DatabaseService->updateImgBookById($id, $imgPath);
            return $resultUpdate;
        } else {
            throw new InvalidArgumentException('Image file is missing when updating the book image');
        }

        Yii::error('Unexpected code path while updating the book image: return or exception was bypassed');
        return false;
    }

    public function updateCategories() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id      = $request->post('id');
        $categories      = $request->post('addCategories');

        if(!isset($id, $categories)) {
            throw new InvalidArgumentException('Required data is missing when updating book categories');
        }

        $resultUpdate = Yii::$app->DatabaseService->addCategoriesByBookById($id, $categories);
        return $resultUpdate;
    }

    public function deleteCategories() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id         = $request->post('id');
        $categories = $request->post('removeCategories');

        if(!isset($id, $categories)) {
            throw new InvalidArgumentException('Required data is missing when deleting book categories');
        }

        $resultDelete = Yii::$app->DatabaseService->deleteCategoryByBookId($id, $categories);
        return $resultDelete;
    }

    public function updateAuthors() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id      = $request->post('id');
        $authors      = $request->post('addAuthors');

        if(!isset($id, $authors)) {
            throw new InvalidArgumentException('Required data is missing when updating book authors');
        }

        $resultUpdate = Yii::$app->DatabaseService->addAuthorsByBookById($id, $authors);
        return $resultUpdate;
    }

    public function deleteAuthors() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id         = $request->post('id');
        $authors    = $request->post('removeAuthors');

        if(!isset($id, $authors)) {
            throw new InvalidArgumentException('Required data is missing when deleting book authors');
        }

        $resultDelete = Yii::$app->DatabaseService->deleteAuthorsByBookId($id, $authors);
        return $resultDelete;
    }


    public function deleteImage() : bool
    {
        $request = Yii::$app->request;

        if (!$request->isPost) {
            throw new BadRequestHttpException('Invalid request method');
        }

        $id      = $request->post('id');

        if(!isset($id)) {
            throw new InvalidArgumentException('Book ID is missing when deleting the book image');
        }

        $resultDelete = Yii::$app->DatabaseService->updateImgBookById($id, null);
        return $resultDelete;
    }

    private function isValidImgFile(array $file) : bool
    {
        $fileType = $file['type'];
        $photoMimeTypes = array(
            'image/jpeg',
            'image/png',
        );

        if (in_array($fileType, $photoMimeTypes, true)) {
            return true;
        }

        return false;
    }

    private function uploadImageToServer(array $imgFile) : ?string
    {
        if(!$this->isValidImgFile($imgFile)) {
            Yii::error('Image file has an invalid type, upload failed');
            return null;
        }

        $fileSize = $imgFile["size"];

        $maxFileSize = 2 * 1024 * 1024; // 2 MB in bytes
        if ($fileSize > $maxFileSize) {
            Yii::error('Image file exceeds the 2 MB size limit');
            return null;
        }

        $fileName = $imgFile['name'];
        $tmp_name = $imgFile['tmp_name'];

        $resultUpload = Yii::$app->FileService->uploadImg($tmp_name, $fileName);
        return $resultUpload;
    }
}
