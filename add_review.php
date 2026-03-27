<?php
session_start();
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $review_text = trim(htmlspecialchars($_POST['review_text'] ?? ''));
    $rating = (int)($_POST['rating'] ?? 0);
    $user_id = $_SESSION['user']['id'] ?? null; // Если есть авторизация
    
    $errors = [];
    
    if (empty($review_text)) {
        $errors[] = 'Текст отзыва не может быть пустым';
    }
    
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Пожалуйста, выберите оценку от 1 до 5';
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        if (!$stmt->fetch()) {
            $errors[] = 'Указанный товар не существует';
        }
    } catch (PDOException $e) {
        $errors[] = 'Ошибка проверки товара';
        error_log("Product check error: " . $e->getMessage());
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO reviews 
                (product_id, user_id, text, rating, created_at, status) 
                VALUES (:product_id, :user_id, :text, :rating, NOW(), 'pending')
            ");
            
            $stmt->execute([
                ':product_id' => $product_id,
                ':user_id' => $user_id,
                ':text' => $review_text,
                ':rating' => $rating
            ]);
            
            $_SESSION['review_success'] = 'Ваш отзыв отправлен на модерацию';
            header("Location: product.php?id=$product_id#reviews");
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Ошибка при сохранении отзыва: ' . $e->getMessage();
            error_log("Review save error: " . $e->getMessage());
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['review_errors'] = $errors;
        $_SESSION['old_review'] = [
            'text' => $review_text,
            'rating' => $rating
        ];
        header("Location: product.php?id=$product_id#reviews");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}