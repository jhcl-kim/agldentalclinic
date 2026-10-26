<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$faqId = Sanitizer::int($_POST['faq_id'] ?? 0);
$question = Sanitizer::text($_POST['question'] ?? '');
$answer = Sanitizer::textarea($_POST['answer'] ?? '');
$sortOrder = Sanitizer::int($_POST['sort_order'] ?? 0);
$isVisible = Sanitizer::int($_POST['is_visible'] ?? 1);

if (!$question) {
    json_error('Question is required.');
}

if (!$answer) {
    json_error('Answer is required.');
}

try {
    if ($faqId) {
        $stmt = db()->prepare('SELECT id FROM faqs WHERE id = ?');
        $stmt->execute([$faqId]);

        if (!$stmt->fetch()) {
            json_error('FAQ not found.');
        }

        db()->prepare(
            'UPDATE faqs
             SET question = ?, answer = ?, sort_order = ?, is_visible = ?
             WHERE id = ?'
        )->execute([$question, $answer, $sortOrder, $isVisible, $faqId]);

        json_success('FAQ updated successfully.');
    }

    db()->prepare(
        'INSERT INTO faqs (question, answer, sort_order, is_visible)
         VALUES (?, ?, ?, ?)'
    )->execute([$question, $answer, $sortOrder, $isVisible]);

    json_success('FAQ added successfully.');
} catch (PDOException $e) {
    if (IS_LOCAL) {
        error_log('Save FAQ error: ' . $e->getMessage());
    }

    json_error('Something went wrong. Please try again.', 500);
}
