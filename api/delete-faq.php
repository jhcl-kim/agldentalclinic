<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$faqId = Sanitizer::int($_POST['faq_id'] ?? 0);
if (!$faqId) {
    json_error('Invalid FAQ.');
}

$stmt = db()->prepare('SELECT id FROM faqs WHERE id = ?');
$stmt->execute([$faqId]);

if (!$stmt->fetch()) {
    json_error('FAQ not found.');
}

db()->prepare('DELETE FROM faqs WHERE id = ?')->execute([$faqId]);

json_success('FAQ deleted.');
